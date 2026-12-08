<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleTest extends TestCase
{
    public function test_locale_selection_persists_across_system_pages(): void
    {
        $this->get(route('login', ['locale' => 'my']))
            ->assertOk()
            ->assertSee('<html lang="my">', false)
            ->assertSessionHas('locale', 'my');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<html lang="my">', false)
            ->assertSessionHas('locale', 'my');
    }

    public function test_unsupported_locale_does_not_replace_the_saved_locale(): void
    {
        $this->get(route('login', ['locale' => 'my']));

        $this->get(route('login', ['locale' => 'unsupported']))
            ->assertOk()
            ->assertSee('<html lang="my">', false)
            ->assertSessionHas('locale', 'my');
    }

    public function test_myanmar_ui_translations_are_available_to_the_system(): void
    {
        $this->assertSame(
            'စက်ရုံမန်နေဂျာ ဒက်ရှ်ဘုတ်',
            __('Factory Manager Dashboard', [], 'my')
        );
    }

    public function test_login_form_posts_to_the_current_host(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('action="/login"', false);
    }
}
