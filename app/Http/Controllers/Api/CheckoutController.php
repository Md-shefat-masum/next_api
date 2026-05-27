<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Checkout\StoreCheckoutRequest;
use App\Http\Requests\Api\Checkout\ValidateCheckoutRequest;
use App\Http\Requests\Api\Checkout\CalculateShippingRequest;
use App\Http\Requests\Api\Checkout\CalculateTaxRequest;
use App\Services\CheckoutService;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckoutController extends BaseController
{
    protected $checkoutService;

    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    /**
     * Get cart identifier (user_id or cart_token)
     */
    protected function getCartIdentifier(Request $request): array
    {
        $userId = auth()->check() ? auth()->id() : null;
        $cartToken = $request->header('X-Cart-Token') ?? $request->input('cart_token');
        
        return [$userId, $cartToken];
    }

    /**
     * POST /api/v1/checkout
     *
     * Create order from cart (checkout)
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param StoreCheckoutRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "delivery_method": "home_delivery",
     *   "payment_method": 1,
     *   "shipping_name": "John Doe",
     *   "shipping_phone": "01712345678",
     *   "shipping_email": "john@example.com",
     *   "shipping_address": "123 Main St",
     *   "shipping_city": "Dhaka",
     *   "shipping_postal_code": "1200",
     *   "coupon_code": "SAVE20",
     *   "order_note": "Please deliver before 5 PM"
     * }
     */
    public function store(StoreCheckoutRequest $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $order = $this->checkoutService->createOrder($request->validated(), $userId, $cartToken);
            
            return $this->created([
                'order' => [
                    'id' => $order->id,
                    'order_no' => $order->order_no,
                    'slug' => $order->slug,
                    'total' => $order->total,
                    'order_status' => $order->order_status,
                    'payment_status' => $order->payment_status,
                    'estimated_dd' => $order->estimated_dd,
                ],
            ], 'Order placed successfully');
        } catch (\Exception $e) {
            Log::error('Checkout error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 500;
            if ($e->getCode() === 400) {
                return $this->error($e->getMessage(), 'VALIDATION_ERROR', null, 400);
            }
            return $this->error('Failed to process checkout: ' . $e->getMessage(), 'CHECKOUT_ERROR', null, $statusCode);
        }
    }

    /**
     * POST /api/v1/checkout/validate
     *
     * Validate checkout data before processing
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param ValidateCheckoutRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function validate(ValidateCheckoutRequest $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $result = $this->checkoutService->validateCheckout($request->validated(), $userId, $cartToken);
            
            if ($result['valid']) {
                return $this->success(['valid' => true], 'Checkout data is valid');
            } else {
                return $this->validationError($result['errors'], 'Checkout validation failed');
            }
        } catch (\Exception $e) {
            Log::error('Checkout validation error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to validate checkout: ' . $e->getMessage(), 'VALIDATION_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/checkout/shipping-methods
     *
     * Get available shipping methods
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function shippingMethods()
    {
        try {
            $methods = $this->checkoutService->getShippingMethods();
            
            return $this->success($methods, 'Shipping methods retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Shipping methods error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve shipping methods: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/checkout/payment-methods
     *
     * Get available payment methods
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentMethods()
    {
        try {
            $methods = $this->checkoutService->getPaymentMethods();
            
            return $this->success($methods, 'Payment methods retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Payment methods error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve payment methods: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/checkout/calculate-shipping
     *
     * Calculate shipping cost
     *
     * @param CalculateShippingRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "delivery_method": "home_delivery",
     *   "subtotal": 5000,
     *   "shipping_city": "Dhaka"
     * }
     */
    public function calculateShipping(CalculateShippingRequest $request)
    {
        try {
            $result = $this->checkoutService->calculateShipping($request->validated());
            
            return $this->success($result, 'Shipping cost calculated successfully');
        } catch (\Exception $e) {
            Log::error('Calculate shipping error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to calculate shipping: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/checkout/calculate-tax
     *
     * Calculate tax/VAT
     *
     * @param CalculateTaxRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "subtotal": 5000
     * }
     */
    public function calculateTax(CalculateTaxRequest $request)
    {
        try {
            $result = $this->checkoutService->calculateTax($request->validated());
            
            return $this->success($result, 'Tax calculated successfully');
        } catch (\Exception $e) {
            Log::error('Calculate tax error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to calculate tax: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/checkout/validate-coupon
     *
     * Validate a coupon / promo code and return the discount amount.
     * Works without a server-side cart – the subtotal is sent from the client.
     *
     * @requestExample {
     *   "code": "BME10",
     *   "subtotal": 5000
     * }
     */
    public function validateCoupon(Request $request)
    {
        $request->validate([
            'code'     => 'required|string|max:255',
            'subtotal' => 'required|numeric|min:0',
        ]);

        $code     = strtoupper(trim($request->input('code')));
        $subtotal = (float) $request->input('subtotal');

        $promo = PromoCode::where('code', $code)
            ->where('status', 1)
            ->first();

        if (!$promo || !$promo->isValid()) {
            return $this->error('Invalid or expired coupon code.', 'INVALID_COUPON', null, 422);
        }

        if ($promo->min_purchase && $subtotal < (float) $promo->min_purchase) {
            return $this->error(
                'Minimum purchase of ৳' . number_format($promo->min_purchase, 2) . ' required.',
                'MIN_PURCHASE_NOT_MET',
                null,
                422
            );
        }

        if ($promo->usage_limit && $promo->used_count >= $promo->usage_limit) {
            return $this->error('Coupon usage limit reached.', 'USAGE_LIMIT_REACHED', null, 422);
        }

        $discount = 0;
        if ($promo->discount_type === 'percent') {
            $discount = round(($subtotal * $promo->discount) / 100, 2);
            if ($promo->max_discount) {
                $discount = min($discount, (float) $promo->max_discount);
            }
        } else {
            $discount = round((float) $promo->discount, 2);
        }

        $discount = min($discount, $subtotal);

        return $this->success([
            'code'            => $promo->code,
            'discount_type'   => $promo->discount_type,
            'discount_value'  => (float) $promo->discount,
            'discount_amount' => $discount,
            'min_purchase'    => $promo->min_purchase ? (float) $promo->min_purchase : null,
            'max_discount'    => $promo->max_discount ? (float) $promo->max_discount : null,
        ], 'Coupon applied successfully.');
    }
}

