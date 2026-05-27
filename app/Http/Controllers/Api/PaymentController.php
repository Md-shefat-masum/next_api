<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class PaymentController extends BaseController
{
    // ─── bKash ────────────────────────────────────────────────────────────────

    private string $bkashBase;

    public function __construct()
    {
        $this->bkashBase = env('BKASH_BASE_URL', 'https://checkout.pay.bka.sh/v1.2.0-beta');
    }

    /**
     * Get a fresh bKash grant token.
     */
    private function bkashGrantToken(): string
    {
        $res = Http::withHeaders([
            'Content-Type' => 'application/json',
            'username'     => env('BKASH_USERNAME'),
            'password'     => env('BKASH_PASSWORD'),
        ])->post($this->bkashBase . '/checkout/token/grant', [
            'app_key'    => env('BKASH_APP_KEY'),
            'app_secret' => env('BKASH_APP_SECRET'),
        ]);

        $token = $res->json('id_token');
        if (!$token) {
            throw new \Exception('bKash grant token failed: ' . $res->body(), 502);
        }
        return $token;
    }

    /**
     * POST /api/v1/payments/bkash/initiate  (private – JWT required)
     *
     * Creates a bKash payment session and returns the redirect URL.
     */
    public function bkashInitiate(Request $request)
    {
        $request->validate(['order_id' => 'required|integer']);

        try {
            $user  = JWTAuth::parseToken()->authenticate();
            $order = Order::where('id', $request->order_id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $token       = $this->bkashGrantToken();
            $callbackUrl = env('APP_URL') . '/api/v1/payments/bkash/callback'
                . '?order_id=' . $order->id;

            $res = Http::withHeaders([
                'Content-Type'  => 'application/json',
                'Authorization' => $token,
                'X-APP-Key'     => env('BKASH_APP_KEY'),
            ])->post($this->bkashBase . '/checkout/payment/create', [
                'mode'                  => '0011',         // URL-redirect mode
                'payerReference'        => $order->customer_phone ?? $user->phone ?? '01700000000',
                'callbackURL'           => $callbackUrl,
                'amount'                => (string) $order->total,
                'currency'              => 'BDT',
                'intent'                => 'sale',
                'merchantInvoiceNumber' => $order->order_code,
            ]);

            $data = $res->json();
            Log::info('bKash create response', $data);

            if (($data['statusCode'] ?? null) !== '0000') {
                return $this->error(
                    $data['statusMessage'] ?? 'bKash payment initiation failed',
                    'BKASH_INIT_FAILED', null, 400
                );
            }

            // Cache token for execute step (valid ~1 hour)
            Cache::put('bkash_token_' . $order->id, $token, now()->addMinutes(55));

            return $this->success([
                'bkash_url'  => $data['bkashURL'],
                'payment_id' => $data['paymentID'],
            ], 'bKash payment initiated');
        } catch (\Exception $e) {
            Log::error('bKash initiate error: ' . $e->getMessage());
            $code = (int) $e->getCode();
            $status = ($code >= 400 && $code < 600) ? $code : 500;
            return $this->error($e->getMessage(), 'BKASH_INIT_ERROR', null, $status);
        }
    }

    /**
     * GET /api/v1/payments/bkash/callback  (public – called by bKash after payment)
     *
     * bKash appends: ?order_id=X&paymentID=TR0012345&status=success&apiVersion=...
     */
    public function bkashCallback(Request $request)
    {
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');
        $paymentId   = $request->get('paymentID');
        $status      = $request->get('status');
        $orderId     = $request->get('order_id');

        if ($status !== 'success' || !$paymentId || !$orderId) {
            $reason = $status === 'cancel' ? 'cancelled' : 'failed';
            return redirect($frontendUrl . '/checkout/payment-failed?reason=' . $reason);
        }

        try {
            $order = Order::findOrFail($orderId);
            $token = Cache::get('bkash_token_' . $orderId)
                ?? $this->bkashGrantToken();

            $res = Http::withHeaders([
                'Content-Type'  => 'application/json',
                'Authorization' => $token,
                'X-APP-Key'     => env('BKASH_APP_KEY'),
            ])->post($this->bkashBase . '/checkout/payment/execute/' . $paymentId);

            $data = $res->json();
            Log::info('bKash execute response', $data ?? []);

            if (($data['transactionStatus'] ?? '') === 'Completed') {
                $order->payment_status = 'paid';
                $order->save();
                Cache::forget('bkash_token_' . $orderId);

                return redirect(
                    $frontendUrl . '/checkout/order-confirmed?status=paid&order=' . $order->order_code
                );
            }

            return redirect(
                $frontendUrl . '/checkout/payment-failed?reason=failed&order=' . $order->order_code
            );
        } catch (\Exception $e) {
            Log::error('bKash callback error: ' . $e->getMessage());
            return redirect($frontendUrl . '/checkout/payment-failed?reason=error');
        }
    }

    // ─── SSLCommerz ───────────────────────────────────────────────────────────

    /**
     * POST /api/v1/payments/sslcommerz/initiate  (private – JWT required)
     *
     * Creates an SSLCommerz payment session and returns the gateway redirect URL.
     */
    public function sslcommerzInitiate(Request $request)
    {
        $request->validate(['order_id' => 'required|integer']);

        try {
            $user  = JWTAuth::parseToken()->authenticate();
            $order = Order::where('id', $request->order_id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $isLive      = (bool) env('SSLCZ_LIVE', true);
            $apiUrl      = $isLive
                ? 'https://securepay.sslcommerz.com/gwprocess/v4/api.php'
                : 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php';

            $callbackBase = env('APP_URL') . '/api/v1/payments/sslcommerz';
            $addressJson  = $order->address_json ?? [];

            $res = Http::asForm()->post($apiUrl, [
                'store_id'         => env('SSLCZ_STORE_ID'),
                'store_passwd'     => env('SSLCZ_STORE_PASSWD'),
                'total_amount'     => $order->total,
                'currency'         => 'BDT',
                'tran_id'          => $order->order_code,
                'success_url'      => $callbackBase . '/success',
                'fail_url'         => $callbackBase . '/fail',
                'cancel_url'       => $callbackBase . '/cancel',
                'ipn_url'          => $callbackBase . '/ipn',
                'cus_name'         => $order->customer_name ?? ($addressJson['name'] ?? 'Customer'),
                'cus_email'        => $addressJson['email'] ?? 'noreply@bme.com.bd',
                'cus_add1'         => $addressJson['address'] ?? 'Dhaka',
                'cus_city'         => $addressJson['city'] ?? 'Dhaka',
                'cus_country'      => 'Bangladesh',
                'cus_phone'        => $order->customer_phone ?? ($addressJson['phone'] ?? '01700000000'),
                'cus_postcode'     => $addressJson['postal_code'] ?? '1000',
                'product_name'     => 'Order ' . $order->order_code,
                'product_category' => 'General',
                'product_profile'  => 'general',
                'value_a'          => $order->id,
                'value_b'          => $order->order_code,
            ]);

            $data = $res->json();
            Log::info('SSLCommerz initiate response', $data ?? []);

            if (!isset($data['GatewayPageURL'])) {
                return $this->error(
                    $data['failedreason'] ?? 'SSLCommerz initiation failed',
                    'SSL_INIT_FAILED', null, 400
                );
            }

            return $this->success([
                'gateway_url' => $data['GatewayPageURL'],
                'session_key' => $data['sessionkey'] ?? null,
            ], 'SSLCommerz payment initiated');
        } catch (\Exception $e) {
            Log::error('SSLCommerz initiate error: ' . $e->getMessage());
            $code   = (int) $e->getCode();
            $status = ($code >= 400 && $code < 600) ? $code : 500;
            return $this->error($e->getMessage(), 'SSL_INIT_ERROR', null, $status);
        }
    }

    /**
     * POST /api/v1/payments/sslcommerz/success  (public – POSTed by SSLCommerz)
     */
    public function sslcommerzSuccess(Request $request)
    {
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');

        try {
            $orderId   = $request->value_a;
            $orderCode = $request->value_b;
            $valId     = $request->val_id;

            // Validate with SSLCommerz
            $isLive   = (bool) env('SSLCZ_LIVE', true);
            $valUrl   = $isLive
                ? 'https://securepay.sslcommerz.com/validator/api/validationserverAPI.php'
                : 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php';

            $validation = Http::get($valUrl, [
                'val_id'      => $valId,
                'store_id'    => env('SSLCZ_STORE_ID'),
                'store_passwd'=> env('SSLCZ_STORE_PASSWD'),
                'format'      => 'json',
            ])->json();

            Log::info('SSLCommerz validation', $validation ?? []);

            if (in_array($validation['status'] ?? '', ['VALID', 'VALIDATED'])) {
                $order = Order::find($orderId);
                if ($order) {
                    $order->payment_status = 'paid';
                    $order->save();
                }
                return redirect($frontendUrl . '/checkout/order-confirmed?status=paid&order=' . $orderCode);
            }

            return redirect($frontendUrl . '/checkout/payment-failed?reason=invalid&order=' . $orderCode);
        } catch (\Exception $e) {
            Log::error('SSL success error: ' . $e->getMessage());
            return redirect($frontendUrl . '/checkout/payment-failed?reason=error');
        }
    }

    /**
     * POST /api/v1/payments/sslcommerz/fail  (public)
     */
    public function sslcommerzFail(Request $request)
    {
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');
        return redirect($frontendUrl . '/checkout/payment-failed?reason=failed&order=' . $request->value_b);
    }

    /**
     * POST /api/v1/payments/sslcommerz/cancel  (public)
     */
    public function sslcommerzCancel(Request $request)
    {
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:3000');
        return redirect($frontendUrl . '/checkout/payment-failed?reason=cancelled&order=' . $request->value_b);
    }

    /**
     * POST /api/v1/payments/sslcommerz/ipn  (public – SSLCommerz IPN)
     */
    public function sslcommerzIpn(Request $request)
    {
        try {
            $orderId = $request->value_a;
            $order   = Order::find($orderId);

            if ($order && $order->payment_status !== 'paid') {
                $order->payment_status = 'paid';
                $order->save();
                Log::info('SSL IPN updated order: ' . $orderId);
            }
        } catch (\Exception $e) {
            Log::error('SSL IPN error: ' . $e->getMessage());
        }

        return response('OK', 200);
    }
}
