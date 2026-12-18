<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicAboutPageTest extends TestCase
{
    public function test_about_page_displays_company_information_and_image(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSeeText(__('About Us'))
            ->assertSeeText(__('OUR STORY'))
            ->assertSeeText(__('Connecting the Sugarcane Supply Chain'))
            ->assertSeeText(__('Who We Connect'))
            ->assertSee('href="' . route('factories.index') . '"', false)
            ->assertSee('href="' . route('market-prices.index') . '"', false)
            ->assertSee('href="' . route('knowledge.index') . '"', false)
            ->assertSee('images/canexus-company.jpeg', false)
            ->assertSee(route('about'), false);
    }
}
