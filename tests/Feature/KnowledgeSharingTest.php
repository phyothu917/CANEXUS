<?php

namespace Tests\Feature;

use App\Models\KnowledgePost;
use App\Models\KnowledgeTag;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KnowledgeSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_system_administrator_can_create_and_update_an_article_with_tags(): void
    {
        [$user, $role] = $this->systemAdministrator();
        $roleSlug = AdminDashboardAccess::slugFor($role);
        $tag = KnowledgeTag::create([
            'name' => 'Operations',
            'description' => 'Operations guidance.',
        ]);

        $this->actingAs($user)
            ->get(route('role.knowledge-posts.create', ['roleSlug' => $roleSlug]))
            ->assertOk()
            ->assertSee('Create knowledge article')
            ->assertSee('Operations');

        $this->post(route('role.knowledge-posts.store', ['roleSlug' => $roleSlug]), [
            'title' => 'Operations guide',
            'slug' => 'operations-guide',
            'excerpt' => 'A short guide.',
            'content' => 'Detailed guidance.',
            'status' => KnowledgePost::STATUS_DRAFT,
            'tags' => [$tag->id],
        ])->assertRedirect(route('role.knowledge-posts.index', ['roleSlug' => $roleSlug]));

        $post = KnowledgePost::query()->where('slug', 'operations-guide')->firstOrFail();
        $this->assertSame([$tag->id], $post->tags()->pluck('knowledge_tags.id')->all());

        $this->put(route('role.knowledge-posts.update', [
            'roleSlug' => $roleSlug,
            'id' => $post->id,
        ]), [
            'title' => 'Updated operations guide',
            'slug' => 'operations-guide',
            'content' => 'Updated guidance.',
            'status' => KnowledgePost::STATUS_PUBLISHED,
        ])->assertRedirect(route('role.knowledge-posts.index', ['roleSlug' => $roleSlug]));

        $this->assertSame(KnowledgePost::STATUS_PUBLISHED, $post->fresh()->status);
        $this->assertSame([], $post->fresh()->tags()->pluck('knowledge_tags.id')->all());
    }

    public function test_users_without_knowledge_sharing_permission_cannot_open_management(): void
    {
        $role = Role::create(['name' => 'regular-user', 'guard_name' => 'web']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('role.knowledge-posts.index', [
                'roleSlug' => AdminDashboardAccess::slugFor($role),
            ]))
            ->assertForbidden();
    }

    public function test_only_published_articles_are_available_on_public_pages(): void
    {
        $published = KnowledgePost::create([
            'title' => 'Public farming guide',
            'slug' => 'public-farming-guide',
            'content' => 'Published content.',
            'status' => KnowledgePost::STATUS_PUBLISHED,
        ]);
        KnowledgePost::create([
            'title' => 'Private draft',
            'slug' => 'private-draft',
            'content' => 'Draft content.',
            'status' => KnowledgePost::STATUS_DRAFT,
        ]);
        KnowledgePost::create([
            'title' => 'Scheduled guide',
            'slug' => 'scheduled-guide',
            'content' => 'Not available yet.',
            'status' => KnowledgePost::STATUS_PUBLISHED,
            'published_at' => now()->addDay(),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Private draft')
            ->assertDontSee('Scheduled guide');

        $this->get(route('knowledge.index'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee('Private draft');

        $this->get(route('knowledge.show', $published->slug))
            ->assertOk()
            ->assertSee('Published content.');
        $this->get(route('knowledge.show', 'private-draft'))->assertNotFound();
        $this->get(route('knowledge.show', 'scheduled-guide'))->assertNotFound();
    }

    public function test_home_shows_latest_four_articles_and_knowledge_center_shows_eight_per_page(): void
    {
        foreach (range(1, 9) as $number) {
            KnowledgePost::create([
                'title' => 'Public guide ' . $number,
                'slug' => 'public-guide-' . $number,
                'content' => 'Guide content.',
                'status' => KnowledgePost::STATUS_PUBLISHED,
                'published_at' => now()->subDays(10 - $number),
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Public guide 9')
            ->assertSee('Public guide 8')
            ->assertSee('Public guide 7')
            ->assertSee('Public guide 6')
            ->assertDontSee('Public guide 5');

        $this->get(route('knowledge.index'))
            ->assertOk()
            ->assertSee('Public guide 9')
            ->assertSee('Public guide 2')
            ->assertDontSee('Public guide 1');

        $this->get(route('knowledge.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Public guide 1')
            ->assertDontSee('Public guide 2');
    }

    public function test_legacy_full_url_slug_redirects_to_the_normalized_article_url(): void
    {
        $legacySlug = 'https://canexus.com/knowledge-sharing/%20a-beginners-guide-to-sugarcane-cultivation';
        $canonicalSlug = 'a-beginners-guide-to-sugarcane-cultivation';
        $post = KnowledgePost::create([
            'title' => 'A beginners guide to sugarcane cultivation',
            'slug' => $legacySlug,
            'content' => 'Cultivation guidance.',
            'status' => KnowledgePost::STATUS_PUBLISHED,
        ]);

        $this->assertSame($canonicalSlug, $post->canonicalSlug());
        $this->assertSame($canonicalSlug, KnowledgePost::normalizeSlug($legacySlug));

        $this->get(route('knowledge.show', ['slug' => $legacySlug]))
            ->assertRedirect(route('knowledge.show', ['slug' => $canonicalSlug]));

        $this->get(route('knowledge.show', ['slug' => $canonicalSlug]))
            ->assertOk()
            ->assertSee($post->title);
    }

    public function test_published_article_image_is_stored_and_served_publicly(): void
    {
        Storage::fake('private');
        [$user, $role] = $this->systemAdministrator();
        $roleSlug = AdminDashboardAccess::slugFor($role);

        $this->actingAs($user)
            ->post(route('role.knowledge-posts.store', ['roleSlug' => $roleSlug]), [
                'title' => 'Article with a cover',
                'slug' => 'article-with-a-cover',
                'content' => 'Article content.',
                'status' => KnowledgePost::STATUS_PUBLISHED,
                'image' => UploadedFile::fake()->image('cover.png'),
            ])
            ->assertRedirect(route('role.knowledge-posts.index', ['roleSlug' => $roleSlug]));

        $post = KnowledgePost::query()
            ->where('slug', 'article-with-a-cover')
            ->firstOrFail();
        $media = $post->media()->firstOrFail();

        Storage::disk('private')->assertExists($media->url);
        $this->get(route('knowledge.image', ['id' => $post->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    /**
     * @return array{0: User, 1: Role}
     */
    private function systemAdministrator(): array
    {
        $permission = Permission::query()->firstOrCreate([
            'name' => 'manage knowledge sharing',
            'guard_name' => 'web',
        ]);
        $role = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        return [
            User::factory()->create(['role_id' => $role->id]),
            $role,
        ];
    }
}
