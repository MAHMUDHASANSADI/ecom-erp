<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Modules\Auth\Models\NavigationItem;
use Modules\Catalog\Models\Product;
use Modules\POS\Models\Sale;
use Modules\Storefront\Models\Order;
use Tests\TestCase;

class DemoDatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeds_stocked_products_and_links_online_sales_to_order_items(): void
    {
        $this->freezeTime();

        $this->seed(DemoDatabaseSeeder::class);

        $order = Order::with('sale.items', 'sale.cashier', 'items')->where('status', 'completed')->sole();
        $tote = Product::where('sku', 'WMN-CANVAS-TOTE')->sole();

        $this->assertSame(48.0, $order->total);
        $this->assertSame('48.00', $order->sale->total);
        $this->assertTrue($order->sale->cashier->hasRole('Cashier'));
        $this->assertSame($order->items->pluck('quantity', 'product_id')->all(), $order->sale->items->pluck('quantity', 'product_id')->all());
        $this->assertSame(33, $tote->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $tote->id,
            'reference_type' => 'Sale',
            'reference_id' => $order->sale_id,
            'quantity_change' => -2,
        ]);
        $this->assertNull(Order::pending()->sole()->sale_id);
        $this->assertSame(2, Sale::completed()->today()->count());
        $this->assertSame(7, Sale::completed()->count());
    }

    public function test_rerunning_preserves_edits_and_does_not_duplicate_demo_data(): void
    {
        $this->seed(DemoDatabaseSeeder::class);
        $owner = User::where('email', 'owner@admin.com')->sole();
        $owner->roles()->firstOrFail()->revokePermissionTo('manage_users');
        $navigation = NavigationItem::where('route_name', 'admin.products.index')->sole();
        $navigation->update(['label' => 'My Products']);
        $pendingOrder = Order::pending()->sole();
        $pendingOrder->update(['status' => 'cancelled']);

        $this->seed(DemoDatabaseSeeder::class);

        $this->assertDatabaseCount('sales', 7);
        $this->assertDatabaseCount('orders', 6);
        $this->assertDatabaseCount('stock_movements', 26);
        $this->assertDatabaseCount('expenses', 5);
        $this->assertSame('My Products', $navigation->refresh()->label);
        $this->assertSame('cancelled', $pendingOrder->refresh()->status);
        $this->assertFalse($owner->fresh()->hasPermissionTo('manage_users'));
    }

    public function test_seeded_data_is_visible_in_the_storefront_and_admin_orders(): void
    {
        $this->withoutVite();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->seed(DemoDatabaseSeeder::class);
        $owner = User::where('email', 'owner@admin.com')->sole();

        $this->get(route('storefront.products.index'))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('rel="next"', false);

        $this->get(route('storefront.products.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('class="pagination"', false)
            ->assertSee('rel="prev"', false);

        $this->get(route('storefront.products.index', ['search' => 'Linen Overshirt']))
            ->assertOk()
            ->assertSee('Linen Overshirt')
            ->assertSee('Out of stock');

        $this->actingAs($owner)->get(route('admin.orders.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('Amina Rahman');
    }
}
