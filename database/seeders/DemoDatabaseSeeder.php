<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Auth\Models\ActivityLog;
use Modules\Catalog\Models\Product;
use Modules\Inventory\Models\StockMovement;
use Modules\POS\Models\Sale;
use Modules\POS\Repositories\Contracts\SaleRepositoryInterface;
use Modules\Storefront\Models\Order;
use Modules\Storefront\Repositories\Contracts\OrderRepositoryInterface;

class DemoDatabaseSeeder extends Seeder
{
    public function run(OrderRepositoryInterface $orders): void
    {
        DB::transaction(function () use ($orders): void {
            $this->call(DatabaseSeeder::class);

            foreach (['Manager', 'Cashier'] as $role) {
                $staff = User::firstOrCreate(['email' => strtolower($role).'@demo.example'], [
                    'name' => "Demo {$role}",
                    'password' => 'password',
                    'is_active' => true,
                ]);

                if ($staff->wasRecentlyCreated) {
                    $staff->assignRole($role);
                }
            }

            $cashier = User::where('email', 'cashier@demo.example')->firstOrFail();
            $now = now();

            foreach (range(5, 0) as $monthsAgo) {
                $saleDate = $now->copy()->subMonthsNoOverflow($monthsAgo);
                $this->seedSale('DEMO-POS-'.(6 - $monthsAgo), 'pos', $monthsAgo % 2 ? 'card' : 'cash', $cashier, $saleDate, $this->items([
                    'MEN-TEE-COTTON' => 1,
                    'OFF-A5-NOTEBOOK' => $monthsAgo + 1,
                ]));
            }

            $examples = [
                'pending' => ['Amina Rahman', 'cod', null, ['WMN-CARDIGAN' => 1, 'OFF-A5-NOTEBOOK' => 2]],
                'processing' => ['Tanvir Hasan', 'sslcommerz', 'VALID', ['ACC-USBC-1M' => 2]],
                'completed' => ['Nadia Akter', 'cod', null, ['WMN-CANVAS-TOTE' => 2, 'OFF-A5-NOTEBOOK' => 1]],
                'cancelled' => ['Sami Chowdhury', 'cod', null, ['SNK-NUTS-200' => 1]],
                'payment_pending' => ['Meera Das', 'sslcommerz', null, ['OFF-PEN-10' => 1]],
                'payment_failed' => ['Hasan Ali', 'sslcommerz', 'FAILED', ['BEV-WATER-500' => 3]],
            ];

            foreach ($examples as $status => [$name, $method, $paymentStatus, $quantities]) {
                $email = "order-{$status}@demo.example";

                if (Order::where('email', $email)->exists()) {
                    continue;
                }

                $items = $this->items($quantities);
                $sale = $status === 'completed'
                    ? $this->seedSale('DEMO-ONLINE-1', 'online', 'cash_on_delivery', $cashier, $now, $items)
                    : null;

                if ($status === 'completed' && $sale === null) {
                    continue;
                }

                $order = $orders->createWithItems([
                    'sale_id' => $sale?->id,
                    'customer_name' => $name,
                    'email' => $email,
                    'phone' => '01700 000000',
                    'address' => '12 Sample Road, Dhanmondi, Dhaka 1209',
                    'status' => $status,
                    'payment_method' => $method,
                    'payment_status' => $paymentStatus,
                    'transaction_id' => $method === 'sslcommerz' ? "DEMO-{$status}" : null,
                ], $items);

                if ($paymentStatus === 'VALID') {
                    ActivityLog::record($order, 'payment_received', properties: ['transaction_id' => $order->transaction_id]);
                }
            }
        });
    }

    /**
     * @param  array<string, int>  $quantities
     * @return list<array{product_id: int, quantity: int, unit_price: string}>
     */
    private function items(array $quantities): array
    {
        $items = [];

        foreach ($quantities as $sku => $quantity) {
            $product = Product::where('sku', $sku)->firstOrFail();
            $items[] = ['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => $product->price];
        }

        return $items;
    }

    /**
     * @param  list<array{product_id: int, quantity: int, unit_price: string}>  $items
     */
    private function seedSale(string $number, string $channel, string $paymentMethod, User $cashier, Carbon $date, array $items): ?Sale
    {
        $existing = Sale::where('sale_number', $number)->first();

        if ($existing) {
            return $existing;
        }

        foreach ($items as $item) {
            if (StockMovement::where('product_id', $item['product_id'])->sum('quantity_change') < $item['quantity']) {
                return null;
            }
        }

        $sale = app(SaleRepositoryInterface::class)->createWithItems([
            'sale_number' => $number,
            'channel' => $channel,
            'payment_method' => $paymentMethod,
            'created_by' => $cashier->id,
            'status' => 'completed',
            'total' => round(array_sum(array_map(fn (array $item): float => $item['quantity'] * $item['unit_price'], $items)), 2),
            'created_at' => $date,
            'updated_at' => $date,
        ], $items);

        foreach ($sale->items as $item) {
            $item->update(['created_at' => $date, 'updated_at' => $date]);
            StockMovement::create([
                'product_id' => $item->product_id,
                'quantity_change' => -$item->quantity,
                'reason' => 'sale',
                'reference_type' => 'Sale',
                'reference_id' => $sale->id,
                'notes' => "Sale {$number}",
                'created_by' => $cashier->id,
                'created_at' => $date,
            ]);
        }

        return $sale;
    }
}
