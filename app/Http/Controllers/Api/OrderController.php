<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Order\StoreOrderRequest;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class OrderController extends BaseController
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * GET /api/v1/orders
     *
     * Get paginated orders for authenticated user
     *
     * Query Parameters:
     * - page: Page number (default: 1)
     * - per_page: Items per page (default: 20, max: 100)
     * - order_status: Filter by order status (0-5)
     * - payment_status: Filter by payment status (0-1)
     * - search: Search by order number or invoice number
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => min($request->get('per_page', 20), 100),
                'order_status' => $request->get('order_status'),
                'payment_status' => $request->get('payment_status'),
                'search' => $request->get('search'),
            ];

            $orders = $this->orderService->getAll($user->id, $filters);
            
            return api_paginated($orders, 'Orders retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Order index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve orders: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/orders/{orderId}
     *
     * Get order details
     *
     * @param int $orderId Order ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $orderId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $order = $this->orderService->getById($orderId, $user->id);
            
            if (!$order) {
                return $this->notFound('Order not found');
            }
            
            return $this->success($order, 'Order retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Order show error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve order: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/orders
     *
     * Create a new order
     *
     * @requestExample {
     *   "items": [
     *     {
     *       "product_id": 1,
     *       "variant_combination_id": null,
     *       "quantity": 2,
     *       "unit_price": 1000,
     *       "discount_price": 0,
     *       "total_price": 2000
     *     }
     *   ],
     *   "delivery_method": "home_delivery",
     *   "payment_method": "cod",
     *   "shipping_name": "John Doe",
     *   "shipping_phone": "01712345678",
     *   "shipping_address": "123 Main St",
     *   "shipping_city": "Dhaka",
     *   "sub_total": 2000,
     *   "delivery_fee": 100,
     *   "total": 2100
     * }
     *
     * @param StoreOrderRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreOrderRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $order = $this->orderService->create($data, $user->id);
            
            return $this->created($order, 'Order created successfully');
        } catch (\Exception $e) {
            Log::error('Order store error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'ORDER_CREATE_FAILED', null, $statusCode);
        }
    }

    /**
     * PUT /api/v1/orders/{orderId}/cancel
     *
     * Cancel an order
     *
     * @param int $orderId Order ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function cancel(int $orderId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $order = $this->orderService->cancel($orderId, $user->id);
            
            return $this->success($order, 'Order cancelled successfully');
        } catch (\Exception $e) {
            Log::error('Order cancel error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'ORDER_CANCEL_FAILED', null, $statusCode);
        }
    }

    /**
     * GET /api/v1/orders/{orderId}/tracking
     *
     * Get order tracking information
     *
     * @param int $orderId Order ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function tracking(int $orderId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $tracking = $this->orderService->getTracking($orderId, $user->id);
            
            if (!$tracking) {
                return $this->notFound('Order not found');
            }
            
            return $this->success($tracking, 'Tracking information retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Order tracking error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve tracking information: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/orders/{orderId}/invoice
     *
     * Get order invoice
     *
     * @param int $orderId Order ID
     * @return \Illuminate\Http\JsonResponse
     */
    public function invoice(int $orderId)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $invoice = $this->orderService->getInvoice($orderId, $user->id);
            
            if (!$invoice) {
                return $this->notFound('Order not found');
            }
            
            return $this->success($invoice, 'Invoice retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Order invoice error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve invoice: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

