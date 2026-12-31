<?php

namespace Modules\Storefront\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\ActivityLog;
use Modules\Catalog\Models\Product;
use Modules\Inventory\Events\StockLevelChanged;
use Modules\Inventory\Models\StockMovement;
use Modules\Inventory\Repositories\Contracts\StockRepositoryInterface;
use Modules\POS\Models\Sale;
use Modules\POS\Repositories\Contracts\SaleRepositoryInterface;
use Modules\Storefront\Models\Order;
use Modules\Storefront\Repositories\Contracts\OrderRepositoryInterface;

/**
 * Keeps an order's status, stock and linked sale in step.
 *
 * Stock already taken by an order is read from the stock ledger, so repeating
 * a status change never deducts or returns the same units twice.
 */
class OrderFulfillmentService
{
    /** Statuses in which the order's items are taken out of stock. */
    private const STOCK_HOLDING_STATUSES = ['pending', 'processing', 'completed'];

    private const AWAITING_PAYMENT_STATUSES = ['payment_pending', 'payment_failed'];

    public function __construct(
        private readonly OrderRepositoryInterface $orders,
        private readonly StockRepositoryInterface $stock,
        private readonly SaleRepositoryInterface $sales
    ) {}

    /**
     * Create an order. Stock is always checked, and deducted unless the order still awaits payment.
     *
     * @param  array{customer_name: string, email: string, phone?: string|null, address: string, status: string, payment_method: string}  $orderData
     * @param  array<int, array{product_id: int, quantity: int, unit_price: float}>  $items
     *
     * @throws ValidationException
     */
    public function place(array $orderData, array $items): Order
    {
        return DB::transaction(function () use ($orderData, $items): Order {
            $order = $this->orders->createWithItems($orderData, $items);

            $this->stock->ensureAvailable($this->orderedQuantities($order));

            if (in_array($order->status, self::STOCK_HOLDING_STATUSES, true)) {
                $this->syncStock($order);
            }

            return $order;
        }, attempts: 3);
    }

    /**
     * Move an order to a new status, updating stock and finance to match.
     *
     * @param  array<string, mixed>  $attributes  Extra order columns to save with the status
     *
     * @throws ValidationException
     */
    public function changeStatus(Order $order, string $status, array $attributes = [], bool $allowShortage = false): Order
    {
        return DB::transaction(function () use ($order, $status, $attributes, $allowShortage): Order {
            $order = Order::with('items.product')->lockForUpdate()->findOrFail($order->id);
            $previousStatus = $order->status;

            $order->update($attributes);
            $order = $this->orders->updateStatus($order, $status);

            $this->syncStock($order, $allowShortage);
            $order = $this->syncSale($order);

            if ($previousStatus !== $status) {
                ActivityLog::record($order, 'order_status_changed', properties: [
                    'from' => $previousStatus,
                    'to' => $status,
                ]);
            }

            return $order;
        }, attempts: 3);
    }

    /**
     * Record a gateway-verified payment. Safe to call from both the success redirect and the IPN.
     *
     * A paid order is accepted even if stock ran out meanwhile, because the customer's money is already taken.
     *
     * @param  array<string, mixed>  $attributes
     * @return bool Whether this call is the one that confirmed the order
     */
    public function markPaid(Order $order, array $attributes = []): bool
    {
        return DB::transaction(function () use ($order, $attributes): bool {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->payment_status === 'VALID') {
                return false;
            }

            $attributes['payment_status'] = 'VALID';
            $isAwaitingPayment = $this->isAwaitingPayment($order);

            if ($isAwaitingPayment) {
                $this->changeStatus($order, 'processing', $attributes, allowShortage: true);
            } else {
                $order->update($attributes);
            }

            ActivityLog::record($order, 'payment_received', properties: [
                'transaction_id' => $order->transaction_id,
                'amount' => $order->total,
            ]);

            return $isAwaitingPayment;
        }, attempts: 3);
    }

    public function isAwaitingPayment(Order $order): bool
    {
        return in_array($order->status, self::AWAITING_PAYMENT_STATUSES, true);
    }

    /**
     * @throws ValidationException
     */
    public function ensureInStock(Order $order): void
    {
        DB::transaction(fn () => $this->stock->ensureAvailable($this->orderedQuantities($order)));
    }

    private function syncStock(Order $order, bool $allowShortage = false): void
    {
        $holdsStock = in_array($order->status, self::STOCK_HOLDING_STATUSES, true);
        $taken = $this->takenQuantities($order);
        $toTake = [];

        foreach ($this->orderedQuantities($order) as $productId => $quantity) {
            $toTake[$productId] = ($holdsStock ? $quantity : 0) - ($taken[$productId] ?? 0);
        }

        $shortages = array_filter($toTake, fn (int $quantity): bool => $quantity > 0);

        if ($shortages !== [] && ! $allowShortage) {
            $this->stock->ensureAvailable($shortages);
        }

        foreach (array_filter($toTake) as $productId => $quantity) {
            $movement = $this->stock->recordMovement([
                'product_id' => $productId,
                'quantity_change' => -$quantity,
                'reason' => $quantity > 0 ? 'sale' : 'return',
                'reference_type' => 'Order',
                'reference_id' => $order->id,
                'notes' => "Order #{$order->id} ".str_replace('_', ' ', $order->status),
                'created_by' => auth()->id(),
            ]);

            StockLevelChanged::dispatch(
                Product::findOrFail($productId),
                $movement,
                $this->stock->currentStock($productId)
            );
        }
    }

    private function syncSale(Order $order): Order
    {
        if ($order->status !== 'completed') {
            if ($order->sale?->status === 'completed') {
                $order->sale->update(['status' => $order->status === 'refunded' ? 'refunded' : 'voided']);
            }

            return $order;
        }

        if ($order->sale) {
            $order->sale->update(['status' => 'completed']);

            return $order;
        }

        $sale = $this->sales->createWithItems([
            'sale_number' => $this->sales->nextSaleNumber(),
            'channel' => 'online',
            'total' => $order->total,
            'payment_method' => $order->payment_method === 'cod' ? 'cash_on_delivery' : 'card',
            'status' => 'completed',
            'created_by' => auth()->id(),
        ], $order->items->map(fn ($item): array => $item->only(['product_id', 'quantity', 'unit_price']))->all());

        $this->recordSaleActivity($sale);

        return $this->orders->updateStatus($order, $order->status, $sale->id);
    }

    private function recordSaleActivity(Sale $sale): void
    {
        ActivityLog::record($sale, 'sale_completed', properties: [
            'sale_number' => $sale->sale_number,
            'channel' => $sale->channel,
            'total' => (float) $sale->total,
            'payment_method' => $sale->payment_method,
            'items_count' => $sale->items->count(),
        ]);
    }

    /**
     * @return array<int, int> Ordered quantity by product ID
     */
    private function orderedQuantities(Order $order): array
    {
        return $order->items->groupBy('product_id')
            ->map(fn ($items): int => (int) $items->sum('quantity'))
            ->all();
    }

    /**
     * Units this order currently has out of stock, by product ID.
     * Movements may be recorded against the order or, for older data, its linked sale.
     *
     * @return array<int, int>
     */
    private function takenQuantities(Order $order): array
    {
        return StockMovement::query()
            ->where(function ($query) use ($order): void {
                $query->where(fn ($q) => $q->where('reference_type', 'Order')->where('reference_id', $order->id));

                if ($order->sale_id) {
                    $query->orWhere(fn ($q) => $q->where('reference_type', 'Sale')->where('reference_id', $order->sale_id));
                }
            })
            ->groupBy('product_id')
            ->selectRaw('product_id, -SUM(quantity_change) as taken')
            ->pluck('taken', 'product_id')
            ->map(fn ($taken): int => (int) $taken)
            ->all();
    }
}
