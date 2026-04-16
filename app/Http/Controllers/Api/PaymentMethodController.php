<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\PaymentMethod\StorePaymentMethodRequest;
use App\Http\Requests\Api\PaymentMethod\UpdatePaymentMethodRequest;
use App\Services\PaymentMethodService;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class PaymentMethodController extends BaseController
{
    protected $paymentMethodService;

    public function __construct(PaymentMethodService $paymentMethodService)
    {
        $this->paymentMethodService = $paymentMethodService;
    }

    /**
     * GET /api/v1/account/payment-methods
     *
     * Get all payment methods for authenticated user
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $paymentMethods = $this->paymentMethodService->getAll($user->id);
            
            return $this->success(['payment_methods' => $paymentMethods], 'Payment methods retrieved successfully');
        } catch (\Exception $e) {
            Log::error('PaymentMethod index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve payment methods: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/account/payment-methods
     *
     * Create a new payment method
     *
     * @requestExample {
     *   "card_type": "visa",
     *   "card_number": "4111111111111111",
     *   "card_holder_name": "John Doe",
     *   "expiry_month": 12,
     *   "expiry_year": 2025,
     *   "cvv": "123",
     *   "is_default": true,
     *   "billing_address_id": 1
     * }
     *
     * @param StorePaymentMethodRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StorePaymentMethodRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $paymentMethod = $this->paymentMethodService->create($data, $user->id);
            
            return $this->created($paymentMethod, 'Payment method added successfully');
        } catch (\Exception $e) {
            Log::error('PaymentMethod store error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'PAYMENT_METHOD_CREATE_FAILED', null, $statusCode);
        }
    }

    /**
     * GET /api/v1/account/payment-methods/{paymentId}
     *
     * Get payment method details
     *
     * @param int $paymentId Payment method ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $paymentId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $paymentMethod = $this->paymentMethodService->getById($paymentId, $user->id);
            
            if (!$paymentMethod) {
                return $this->notFound('Payment method not found');
            }
            
            return $this->success($paymentMethod, 'Payment method retrieved successfully');
        } catch (\Exception $e) {
            Log::error('PaymentMethod show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve payment method: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * PUT /api/v1/account/payment-methods/{paymentId}
     *
     * Update payment method
     *
     * @requestExample {
     *   "card_holder_name": "John Doe Updated",
     *   "expiry_month": 11,
     *   "expiry_year": 2026,
     *   "is_default": true
     * }
     *
     * @param int $paymentId Payment method ID
     * @param UpdatePaymentMethodRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(int $paymentId, UpdatePaymentMethodRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $paymentMethod = $this->paymentMethodService->update($paymentId, $data, $user->id);
            
            return $this->success($paymentMethod, 'Payment method updated successfully');
        } catch (\Exception $e) {
            Log::error('PaymentMethod update error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'PAYMENT_METHOD_UPDATE_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/account/payment-methods/{paymentId}
     *
     * Delete payment method
     *
     * @param int $paymentId Payment method ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $paymentId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->paymentMethodService->delete($paymentId, $user->id);
            
            return $this->success(null, 'Payment method deleted successfully');
        } catch (\Exception $e) {
            Log::error('PaymentMethod destroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'PAYMENT_METHOD_DELETE_FAILED', null, $statusCode);
        }
    }

    /**
     * PUT /api/v1/account/payment-methods/{paymentId}/set-default
     *
     * Set payment method as default
     *
     * @param int $paymentId Payment method ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function setDefault(int $paymentId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $paymentMethod = $this->paymentMethodService->setDefault($paymentId, $user->id);
            
            return $this->success($paymentMethod, 'Payment method set as default successfully');
        } catch (\Exception $e) {
            Log::error('PaymentMethod setDefault error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'PAYMENT_METHOD_SET_DEFAULT_FAILED', null, $statusCode);
        }
    }
}

