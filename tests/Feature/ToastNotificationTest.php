<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ToastNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_shows_flash_messages_as_toasts(): void
    {
        $this->withSession(['success' => 'Item added.'])
            ->get(route('storefront.cart.index'))
            ->assertOk()
            ->assertSee('data-shop-toast', false)
            ->assertSee('Item added.');
    }

    public function test_admin_layout_shows_flash_messages_as_toasts(): void
    {
        $this->actingAs(User::factory()->create());
        session(['success' => 'Order updated.', 'error' => 'Something went wrong.']);

        $this->view('auth::layouts.admin', ['errors' => new ViewErrorBag])
            ->assertSee('shop-toast-error', false)
            ->assertSee('Order updated.')
            ->assertSee('Something went wrong.')
            ->assertDontSee('alert-success', false);
    }
}
