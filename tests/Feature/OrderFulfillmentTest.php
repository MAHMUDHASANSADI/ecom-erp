<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Modules\Auth\Database\Seeders\AuthDatabaseSeeder;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Inventory\Models\StockMovement;
use Modules\POS\Models\Sale;
use Modules\Storefront\Events\OrderPlaced;
use Modules\Storefront\Models\Order;
use Modules\Storefront\Services\OrderFulfillmentService;
use Tests\TestCase;

class OrderFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(AuthDatabaseSeeder::class);
        $this->owner = User::where('email', 'owner@admin.com')->sole();

        $category = Category::create(['name' => 'Test', 'slug' => 'test']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Shirt',
            'sku' => 'TEST-SHIRT',
            'price' => 24,
            'cost_price' => 10,
            'is_active' => true,
        ]);
        $this->addStock(10);
    }

    public function test_cod_checkout_takes_stock_without_recording_a_sale(): void
    {
        $order = $this->checkout(4);

        $this->assertSame('pending', $order->status);
        $this->assertStock(6);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_checkout_requires_a_valid_phone_number(): void
    {
        $this->post(route('storefront.cart.add'), ['product_id' => $this->product->id, 'quantity' => 1]);

        foreach (['', 'call me', '12345'] as $phone) {
            $this->post(route('storefront.checkout.store'), ['phone' => $phone] + $this->customer('cod'))
                ->assertSessionHasErrors('phone');
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_can_see_and_search_by_phone_but_the_public_page_hides_it(): void
    {
        $order = $this->checkout(1);

        $this->get($order->privateUrl('storefront.checkout.confirmation'))->assertOk()->assertDontSee('1712-345678');

        $this->actingAs($this->owner);
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('tel:+8801712345678', false);
        $this->get(route('admin.orders.index', ['search' => '1712-345']))->assertOk()->assertSee('+880 1712-345678');
        $this->get(route('admin.orders.index', ['search' => '9999-999']))->assertOk()->assertDontSee('+880 1712-345678');
    }

    public function test_customer_order_pages_need_their_private_link(): void
    {
        $order = $this->checkout(1);
        $otherOrder = $this->checkout(2);
        $privateUrl = $order->privateUrl('storefront.checkout.confirmation');

        $this->get($privateUrl)->assertOk()->assertSee('1 Test Road');
        $this->get(str_replace("/{$order->id}?", "/{$otherOrder->id}?", $privateUrl))->assertForbidden();

        foreach (['checkout.confirmation', 'payment.initiate', 'payment.failed', 'payment.retry'] as $page) {
            $this->get(route("storefront.{$page}", $order))->assertForbidden();
        }

        $this->post(route('storefront.payment.switch-to-cod', $order))->assertForbidden();
    }

    public function test_checkout_sends_the_customer_to_their_private_link(): void
    {
        $this->post(route('storefront.cart.add'), ['product_id' => $this->product->id, 'quantity' => 1]);

        $this->followingRedirects()
            ->post(route('storefront.checkout.store'), $this->customer('cod'))
            ->assertOk()
            ->assertSee('Thank you, Test Customer.');
    }

    public function test_payment_callbacks_do_not_reveal_private_links_without_the_transaction_id(): void
    {
        $order = $this->unpaidOrder(1);
        $order->update(['payment_status' => 'VALID', 'status' => 'processing']);

        foreach (['success', 'fail'] as $callback) {
            foreach ([[], ['tran_id' => 'wrong']] as $guess) {
                $this->post(route("storefront.payment.{$callback}"), ['value_a' => $order->id] + $guess)
                    ->assertRedirect(route('storefront.products.index'));
            }

            $this->post(route("storefront.payment.{$callback}"), ['value_a' => $order->id, 'tran_id' => 'TX-1'])
                ->assertRedirect($order->privateUrl('storefront.checkout.confirmation'));
        }
    }

    public function test_chat_only_offers_cash_on_delivery(): void
    {
        if (! Route::has('storefront.chat.message')) {
            $this->markTestSkipped('The AI chat is disabled.');
        }

        config(['services.ai_chat.api_key' => null]);
        $order = $this->unpaidOrder(1);

        foreach (['Which payment methods do you accept?', "Track order #{$order->id}"] as $message) {
            $reply = $this->postJson(route('storefront.chat.message'), ['message' => $message])->assertOk()->json('reply');

            $this->assertStringNotContainsStringIgnoringCase('sslcommerz', $reply);
        }
    }

    public function test_checkout_is_refused_when_stock_ran_out_after_adding_to_cart(): void
    {
        $this->post(route('storefront.cart.add'), ['product_id' => $this->product->id, 'quantity' => 4]);
        $this->addStock(-8);

        $this->post(route('storefront.checkout.store'), $this->customer('cod'))
            ->assertSessionHasErrors(['stock' => 'Only 2 of "Test Shirt" left in stock.'])
            ->assertSessionHas('storefront_cart');

        $this->assertDatabaseCount('orders', 0);
        $this->assertStock(2);
    }

    public function test_completing_an_order_records_one_online_sale(): void
    {
        $order = $this->checkout(4);

        $this->setStatus($order, 'completed');
        $this->setStatus($order, 'completed');

        $sale = Sale::with('items')->sole();
        $this->assertSame($sale->id, $order->refresh()->sale_id);
        $this->assertSame(['online', 'completed', '96.00'], [$sale->channel, $sale->status, $sale->total]);
        $this->assertSame('10.00', $sale->items->sole()->unit_cost);
        $this->assertStock(6);
    }

    public function test_refunding_reverses_the_sale_and_returns_stock_once(): void
    {
        $order = $this->checkout(4);
        $this->setStatus($order, 'completed');

        $this->setStatus($order, 'refunded');
        $this->setStatus($order, 'cancelled');

        $this->assertStock(10);
        $this->assertSame('refunded', Sale::sole()->status);

        $this->setStatus($order, 'completed');

        $this->assertStock(6);
        $this->assertSame('completed', Sale::sole()->status);
    }

    public function test_cancelling_an_order_that_never_took_stock_does_not_add_any(): void
    {
        $order = $this->unpaidOrder(3);

        $this->setStatus($order, 'cancelled');

        $this->assertStock(10);
    }

    public function test_reopening_a_cancelled_order_is_refused_without_stock(): void
    {
        $order = $this->checkout(4);
        $this->setStatus($order, 'cancelled');
        $this->addStock(-9);

        $this->actingAs($this->owner)
            ->put(route('admin.orders.update', $order), ['status' => 'processing'])
            ->assertSessionHasErrors('stock');

        $this->assertSame('cancelled', $order->refresh()->status);
        $this->assertStock(1);
    }

    public function test_verified_payment_takes_stock_once_and_is_accepted_despite_a_shortage(): void
    {
        $order = $this->unpaidOrder(3);
        $this->assertStock(10);
        $this->addStock(-8);
        $fulfillment = app(OrderFulfillmentService::class);

        $this->assertTrue($fulfillment->markPaid($order));
        $this->assertFalse($fulfillment->markPaid($order));

        $this->assertSame(['processing', 'VALID'], [$order->refresh()->status, $order->payment_status]);
        $this->assertStock(-1);
    }

    public function test_late_payment_is_recorded_without_reopening_a_cancelled_order(): void
    {
        $order = $this->unpaidOrder(3);
        $this->setStatus($order, 'cancelled');

        $this->assertFalse(app(OrderFulfillmentService::class)->markPaid($order));

        $this->assertSame(['cancelled', 'VALID'], [$order->refresh()->status, $order->payment_status]);
        $this->assertStock(10);
    }

    public function test_cancelling_payment_restores_the_cart(): void
    {
        $order = $this->unpaidOrder(3);

        $this->post(route('storefront.payment.cancel'), ['value_a' => $order->id, 'tran_id' => 'TX-1'])
            ->assertRedirect(route('storefront.cart.index'))
            ->assertSessionHas("storefront_cart.{$this->product->id}.quantity", 3);

        $this->assertSame('payment_failed', $order->refresh()->status);
    }

    public function test_public_payment_routes_cannot_change_a_completed_order(): void
    {
        $order = $this->checkout(4);
        $this->setStatus($order, 'completed');

        $this->post(route('storefront.payment.cancel'), ['value_a' => $order->id]);
        $this->post(route('storefront.payment.fail'), ['value_a' => $order->id]);
        $this->post($order->privateUrl('storefront.payment.switch-to-cod'));
        $this->get($order->privateUrl('storefront.payment.initiate'));

        $this->assertSame('completed', $order->refresh()->status);
        $this->assertSame('completed', Sale::sole()->status);
        $this->assertStock(6);
    }

    public function test_unavailable_gateway_fails_the_order_and_keeps_the_cart(): void
    {
        config(['sslcommerz.store.id' => null]);
        $order = $this->checkout(2, 'sslcommerz');

        $this->get($order->privateUrl('storefront.payment.initiate'))
            ->assertRedirect(route('storefront.checkout.index'))
            ->assertSessionHas("storefront_cart.{$this->product->id}.quantity", 2);

        $this->assertSame('payment_failed', $order->refresh()->status);
        $this->assertStock(10);
    }

    public function test_switching_an_unpaid_order_to_cod_takes_stock(): void
    {
        Event::fake([OrderPlaced::class]);
        $order = $this->unpaidOrder(3);

        $this->post($order->privateUrl('storefront.payment.switch-to-cod'));
        $this->post($order->privateUrl('storefront.payment.switch-to-cod'));

        $this->assertSame(['pending', 'cod'], [$order->refresh()->status, $order->payment_method]);
        $this->assertStock(7);
        Event::assertDispatchedTimes(OrderPlaced::class, 1);
    }

    public function test_pos_sale_takes_stock_and_is_refused_when_short(): void
    {
        $this->sellAtPos(7)->assertSessionHasNoErrors();
        $this->sellAtPos(4)->assertSessionHasErrors('stock');

        $this->assertDatabaseCount('sales', 1);
        $this->assertStock(3);
    }

    public function test_profit_report_uses_the_cost_at_time_of_sale(): void
    {
        $this->useMysqlDateFunctions();
        $this->travelTo(Carbon::parse('2026-02-10'));
        $this->setStatus($this->checkout(4), 'completed');
        $this->product->update(['cost_price' => 20]);
        $this->travelTo(Carbon::parse('2026-03-31'));
        $this->sellAtPos(1);

        $this->actingAs($this->owner)
            ->get(route('admin.finance.profit', ['month' => 2, 'year' => 2026]))
            ->assertOk()
            ->assertViewHas('revenue', 96.0)
            ->assertViewHas('cogs', 40.0)
            ->assertViewHas('netProfit', 56.0)
            ->assertViewHas('yearlyMonthlyCogs', fn (array $cogs): bool => $cogs[2] === 40.0 && $cogs[3] === 20.0);
    }

    private function addStock(int $quantity): void
    {
        StockMovement::create([
            'product_id' => $this->product->id,
            'quantity_change' => $quantity,
            'reason' => 'manual_adjustment',
            'created_by' => $this->owner->id,
        ]);
    }

    private function assertStock(int $expected): void
    {
        $this->assertSame($expected, $this->product->fresh()->current_stock);
    }

    /**
     * @return array<string, string>
     */
    private function customer(string $paymentMethod): array
    {
        return [
            'customer_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '+880 1712-345678',
            'address' => '1 Test Road',
            'payment_method' => $paymentMethod,
        ];
    }

    private function checkout(int $quantity, string $paymentMethod = 'cod'): Order
    {
        $this->post(route('storefront.cart.add'), ['product_id' => $this->product->id, 'quantity' => $quantity]);
        $this->post(route('storefront.checkout.store'), $this->customer($paymentMethod))->assertSessionHasNoErrors();

        return Order::latest('id')->firstOrFail();
    }

    private function unpaidOrder(int $quantity): Order
    {
        $order = $this->checkout($quantity, 'sslcommerz');
        $order->update(['transaction_id' => 'TX-1']);

        return $order;
    }

    private function setStatus(Order $order, string $status): void
    {
        $this->actingAs($this->owner)
            ->put(route('admin.orders.update', $order), ['status' => $status])
            ->assertSessionHasNoErrors();
    }

    private function sellAtPos(int $quantity): TestResponse
    {
        return $this->actingAs($this->owner)->post(route('admin.pos.sales.store'), [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->product->id, 'quantity' => $quantity, 'unit_price' => 24]],
        ]);
    }

    /**
     * The reports group by MySQL's MONTH(), which the in-memory test database lacks.
     */
    private function useMysqlDateFunctions(): void
    {
        DB::connection()->getPdo()->sqliteCreateFunction('MONTH', fn (string $date): int => (int) substr($date, 5, 2));
    }
}
