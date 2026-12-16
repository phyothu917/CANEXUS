<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Notifications\FarmerActivityNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FarmerNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_can_view_notifications_and_mark_them_read(): void
    {
        $farmer = $this->createFarmer();
        $farmer->notify(new FarmerActivityNotification(
            'delivery',
            'Trip arrived',
            'Your trip has arrived at the factory.',
            route('my-deliveries.index')
        ));
        $notification = $farmer->notifications()->firstOrFail();

        $this->actingAs($farmer)
            ->get(route('farmer.notifications.index'))
            ->assertOk()
            ->assertSee('My Notifications')
            ->assertSee('Trip arrived')
            ->assertSee('Your trip has arrived at the factory.');

        $this->actingAs($farmer)
            ->patch(route('farmer.notifications.read', ['notification' => $notification->id]))
            ->assertRedirect(route('farmer.notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_farmer_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = $this->createFarmer();
        $otherFarmer = $this->createFarmer();
        $owner->notify(new FarmerActivityNotification(
            'payment',
            'Payment recorded',
            'A payment was recorded.',
            route('my-payments.index')
        ));
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($otherFarmer)
            ->patch(route('farmer.notifications.read', ['notification' => $notification->id]))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_non_farmer_cannot_access_the_farmer_notifications_page(): void
    {
        $role = Role::create(['name' => 'factory_account', 'guard_name' => 'web']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)
            ->get(route('farmer.notifications.index'))
            ->assertForbidden();
    }

    private function createFarmer(): User
    {
        $role = Role::firstOrCreate(
            ['name' => 'user'],
            ['guard_name' => 'web']
        );

        return User::factory()->create(['role_id' => $role->id]);
    }
}
