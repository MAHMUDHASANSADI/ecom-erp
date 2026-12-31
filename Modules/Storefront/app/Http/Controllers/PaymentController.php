<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Storefront\Events\OrderPlaced;
use Modules\Storefront\Models\Order;
use Modules\Storefront\Services\OrderFulfillmentService;
use Raziul\Sslcommerz\Facades\Sslcommerz;

class PaymentController extends Controller
{
    public function __construct(
        private readonly OrderFulfillmentService $fulfillment
    ) {}

    // -------------------------------------------------------------------------
    // Initiate SSLCommerz payment — called from CheckoutController
    // -------------------------------------------------------------------------

    public function initiate(Order $order): RedirectResponse
    {
        if (! $this->fulfillment->isAwaitingPayment($order)) {
            return redirect()->route('storefront.checkout.confirmation', $order);
        }

        // Check the gateway package and credentials before making the API call
        if (! class_exists(Sslcommerz::class) || empty(config('sslcommerz.store.id')) || config('sslcommerz.store.id') === 'your_store_id_here') {
            $this->abandonPayment($order);

            return redirect()->route('storefront.checkout.index')
                ->with('error', 'Online payment is not available right now. Please choose Cash on Delivery.');
        }

        $order->load('items.product');

        $transactionId = 'ORD-'.$order->id.'-'.time();

        $response = Sslcommerz::setOrder(
            amount: $order->total,
            invoiceId: $transactionId,
            productName: 'Order #'.$order->id,
            productCategory: 'General'
        )
            ->setCustomer(
                name: $order->customer_name,
                email: $order->email,
                phone: '01700000000',
                address: $order->address
            )
            ->setShippingInfo(
                quantity: $order->items->count(),
                address: $order->address
            )
            ->makePayment(['value_a' => (string) $order->id]);

        if (! $response->success()) {
            // Log the actual error for debugging
            \Log::error('SSLCommerz initiation failed', [
                'order_id' => $order->id,
                'failed_reason' => $response->failedReason(),
                'response' => $response->toArray(),
            ]);

            $this->abandonPayment($order);

            $errorMsg = $response->failedReason() ?? 'Payment gateway unavailable';

            return redirect()->route('storefront.checkout.index')
                ->with('error', 'Payment error: '.$errorMsg.'. Please try Cash on Delivery or contact support.');
        }

        // Store the transaction ID we sent so we can verify it in callbacks
        $order->update(['transaction_id' => $transactionId]);

        return redirect()->away($response->gatewayPageURL());
    }

    // -------------------------------------------------------------------------
    // Success callback — SSLCommerz redirects here after successful payment
    // -------------------------------------------------------------------------

    public function success(Request $request): View|RedirectResponse
    {
        $order = $this->resolveOrder($request->value_a);

        if (! $order) {
            return redirect()->route('storefront.products.index')
                ->with('error', 'Order not found.');
        }

        // Already confirmed (e.g. by the IPN), or no payment was ever started
        if ($order->payment_status === 'VALID' || $order->transaction_id === null) {
            return redirect()->route('storefront.checkout.confirmation', $order);
        }

        // Validate transaction server-side — prevents fraudulent callbacks
        $isValid = Sslcommerz::validatePayment(
            payload: $request->all(),
            transactionId: $order->transaction_id,
            amount: $order->total
        );

        if ($isValid) {
            $this->confirmPayment($order, $request);

            return redirect()->route('storefront.checkout.confirmation', $order);
        }

        // Validation failed — could be a tampered callback
        if (! $this->fulfillment->isAwaitingPayment($order)) {
            return redirect()->route('storefront.checkout.confirmation', $order);
        }

        $this->fulfillment->changeStatus($order, 'payment_failed', ['payment_status' => 'INVALID']);

        return redirect()->route('storefront.payment.failed', $order);
    }

    // -------------------------------------------------------------------------
    // Fail callback — payment declined or gateway error
    // -------------------------------------------------------------------------

    public function fail(Request $request): RedirectResponse
    {
        $order = $this->resolveOrder($request->value_a);

        if ($order && $this->isCurrentPayment($order, $request)) {
            $this->fulfillment->changeStatus($order, 'payment_failed', ['payment_status' => 'FAILED']);
        }

        if (! $order) {
            return redirect()->route('storefront.products.index')
                ->with('error', 'Order not found.');
        }

        return redirect()->route('storefront.payment.failed', $order);
    }

    // -------------------------------------------------------------------------
    // Cancel callback — customer clicked cancel on the gateway page
    // -------------------------------------------------------------------------

    public function cancel(Request $request): RedirectResponse
    {
        $order = $this->resolveOrder($request->value_a);

        if ($order && $this->isCurrentPayment($order, $request)) {
            $this->fulfillment->changeStatus($order, 'payment_failed', ['payment_status' => 'CANCELLED']);
            CartController::restoreFromOrder($order);

            return redirect()->route('storefront.cart.index')
                ->with('info', 'Payment cancelled. Your cart has been restored — you can try again.');
        }

        return redirect()->route('storefront.cart.index')
            ->with('info', 'Payment cancelled.');
    }

    // -------------------------------------------------------------------------
    // IPN — server-to-server background notification from SSLCommerz
    // -------------------------------------------------------------------------

    public function ipn(Request $request): Response
    {
        $order = $this->resolveOrder($request->value_a);

        if (! $order) {
            return response('Order not found', 404);
        }

        if ($request->status === 'VALID') {
            $isValid = Sslcommerz::validatePayment(
                payload: $request->all(),
                transactionId: $order->transaction_id,
                amount: $order->total
            );

            if ($isValid) {
                $this->confirmPayment($order, $request);
            }
        }

        return response('IPN received', 200);
    }

    // -------------------------------------------------------------------------
    // Failed payment page — with retry and switch-to-COD options
    // -------------------------------------------------------------------------

    public function failed(Order $order): View
    {
        return view('storefront::checkout.payment-failed', compact('order'));
    }

    // -------------------------------------------------------------------------
    // Retry — re-initiate SSLCommerz for a failed order
    // -------------------------------------------------------------------------

    public function retry(Order $order): RedirectResponse
    {
        // Only allow retry on payment_failed orders that used sslcommerz
        if ($order->payment_method !== 'sslcommerz' || ! $this->fulfillment->isAwaitingPayment($order)) {
            return redirect()->route('storefront.products.index');
        }

        try {
            $this->fulfillment->ensureInStock($order);
        } catch (ValidationException $exception) {
            return redirect()->route('storefront.payment.failed', $order)
                ->with('error', $exception->getMessage());
        }

        $this->fulfillment->changeStatus($order, 'payment_pending', ['payment_status' => null]);
        $order->refresh();

        return $this->initiate($order);
    }

    // -------------------------------------------------------------------------
    // Switch to COD — convert a failed sslcommerz order to cash on delivery
    // -------------------------------------------------------------------------

    public function switchToCod(Order $order): RedirectResponse
    {
        if (! $this->fulfillment->isAwaitingPayment($order)) {
            return redirect()->route('storefront.checkout.confirmation', $order);
        }

        try {
            $this->fulfillment->changeStatus($order, 'pending', [
                'payment_method' => 'cod',
                'payment_status' => null,
            ]);
        } catch (ValidationException $exception) {
            return redirect()->route('storefront.payment.failed', $order)
                ->with('error', $exception->getMessage());
        }

        CartController::clearCart();

        // Fire order placed email now that it's confirmed as COD
        OrderPlaced::dispatch($order->fresh('items.product'));

        return redirect()->route('storefront.checkout.confirmation', $order)
            ->with('success', 'Order confirmed as Cash on Delivery.');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Save a verified payment, and send the confirmation only the first time.
     */
    private function confirmPayment(Order $order, Request $request): void
    {
        $isNewlyConfirmed = $this->fulfillment->markPaid($order, [
            'transaction_id' => $request->tran_id ?? $order->transaction_id,
            'meta' => array_merge((array) $order->meta, $request->only([
                'val_id', 'bank_tran_id', 'card_type', 'store_amount',
            ])),
        ]);

        if ($isNewlyConfirmed) {
            OrderPlaced::dispatch($order->fresh('items.product'));
        }
    }

    /**
     * The payment never started — mark it failed and give the customer their cart back.
     */
    private function abandonPayment(Order $order): void
    {
        $this->fulfillment->changeStatus($order, 'payment_failed');
        CartController::restoreFromOrder($order);
    }

    /**
     * Fail and cancel callbacks are public, so only accept them for the payment in progress.
     */
    private function isCurrentPayment(Order $order, Request $request): bool
    {
        return $order->status === 'payment_pending'
            && $order->transaction_id !== null
            && $order->transaction_id === $request->tran_id;
    }

    private function resolveOrder(mixed $valueA): ?Order
    {
        $orderId = (int) $valueA;

        return $orderId > 0 ? Order::find($orderId) : null;
    }
}
