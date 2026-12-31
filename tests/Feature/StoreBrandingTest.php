<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Auth\Models\Setting;
use Tests\TestCase;

class StoreBrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_configured_store_name_is_shown_on_the_shop_and_login_pages(): void
    {
        Setting::setValue('app_name', 'Corner Market');

        $this->get(route('login'))->assertOk()->assertSee('Corner Market');
        $this->get(route('storefront.cart.index'))->assertOk()->assertSee('Corner Market');
    }

    public function test_store_name_falls_back_when_only_the_framework_default_is_set(): void
    {
        Setting::setValue('app_name', 'Laravel');

        $this->assertSame('Khidmah Foods', Setting::storeName());
    }

    public function test_contact_page_shows_the_configured_store_email(): void
    {
        Setting::setValue('store_email', 'help@corner.example');

        $this->get(route('storefront.contact'))->assertOk()->assertSee('help@corner.example');
    }
}
