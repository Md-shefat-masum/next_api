<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\OrderProgress;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderRepository
{
    protected $model;

    public function __construct(Order $model)
    {
        $this->model = $model;
    }

    /**
     * Get paginated orders for a user
     */
    public function getByUserId(int $userId, array $filters = []): LengthAwarePaginator
    {
        $cacheKey = 'user_orders_' . $userId . '_' . md5(json_encode($filters));

        return Cache::remember($cacheKey, 300, function () use ($userId, $filters) {
            $query = $this->model->where('user_id', $userId)
                ->with([
                    'orderDetails.product:id,name,slug,image',
                    'orderDetails.variantCombination:id,variant_values,image',
                    'progress' => function ($q) {
                        $q->latest()->limit(5);
                    }
                ])
                ->latest('order_date');

            // Filter by order status
            if (isset($filters['order_status']) && $filters['order_status'] !== '') {
                $query->where('order_status', $filters['order_status']);
            }

            // Filter by payment status
            if (isset($filters['payment_status']) && $filters['payment_status'] !== '') {
                $query->where('payment_status', $filters['payment_status']);
            }

            // Search by order number
            if (isset($filters['search']) && $filters['search']) {
                $query->where(function ($q) use ($filters) {
                    $q->where('order_no', 'like', '%' . $filters['search'] . '%')
                        ->orWhere('invoice_no', 'like', '%' . $filters['search'] . '%');
                });
            }

            return $query->paginate($filters['per_page'] ?? 20);
        });
    }

    /**
     * Find order by ID and user ID (for ownership check)
     */
    public function findByIdAndUserId(int $orderId, int $userId): ?Order
    {
        $cacheKey = 'order_' . $orderId . '_user_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($orderId, $userId) {
            return $this->model->where('id', $orderId)
                ->where('user_id', $userId)
                ->with([
                    'orderDetails.product:id,name,slug,image',
                    'orderDetails.variantCombination:id,variant_values,image,additional_price',
                    'progress' => function ($q) {
                        $q->orderBy('created_at', 'desc');
                    },
                    'user:id,name,email,phone',
                ])
                ->first();
        });
    }

    /**
     * Create a new order
     */
    public function create(array $data): Order
    {
        DB::beginTransaction();
        
        try {
            // Generate order number
            $orderNo = 'ORD' . time() . rand(100, 999);
            
            $orderData = [
                'order_no' => $orderNo,
                'user_id' => $data['user_id'],
                'order_date' => now(),
                'estimated_dd' => $data['estimated_dd'] ?? now()->addDays(7)->toDateString(),
                'delivery_method' => $data['delivery_method'] ?? 'home_delivery',
                'payment_method' => $data['payment_method'] ?? null,
                'payment_status' => $data['payment_status'] ?? 0,
                'trx_id' => $data['trx_id'] ?? Str::random(10),
                'order_status' => 0, // Pending
                'sub_total' => $data['sub_total'] ?? 0,
                'coupon_code' => $data['coupon_code'] ?? null,
                'coupon_price' => $data['coupon_price'] ?? 0,
                'discount' => $data['discount'] ?? 0,
                'delivery_fee' => $data['delivery_fee'] ?? 0,
                'vat' => $data['vat'] ?? 0,
                'tax' => $data['tax'] ?? 0,
                'total' => $data['total'] ?? 0,
                'order_note' => $data['order_note'] ?? null,
                'slug' => Str::random(10) . time(),
            ];

            // Add shipping info if provided
            if (isset($data['shipping_name'])) {
                $orderData['shipping_name'] = $data['shipping_name'];
                $orderData['shipping_phone'] = $data['shipping_phone'] ?? null;
                $orderData['shipping_email'] = $data['shipping_email'] ?? null;
                $orderData['shipping_address'] = $data['shipping_address'] ?? null;
                $orderData['shipping_city'] = $data['shipping_city'] ?? null;
                $orderData['shipping_postal_code'] = $data['shipping_postal_code'] ?? null;
            }

            $order = $this->model->create($orderData);

            // Create order progress
            OrderProgress::create([
                'order_id' => $order->id,
                'status' => 0,
            ]);

            // Create order details and update stock
            if (isset($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $product = Product::find($item['product_id']);
                    
                    if (!$product) {
                        throw new \Exception("Product {$item['product_id']} not found", 404);
                    }

                    // Check stock
                    $availableStock = $product->stock ?? 0;
                    if ($availableStock < $item['quantity']) {
                        throw new \Exception("Insufficient stock for {$product->name}", 400);
                    }

                    // Update stock
                    $product->decrement('stock', $item['quantity']);

                    // Create order detail
                    OrderDetails::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'variant_combination_id' => $item['variant_combination_id'] ?? null,
                        'product_name' => $product->name,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'discount_price' => $item['discount_price'] ?? 0,
                        'total_price' => $item['total_price'],
                    ]);
                }
            }

            DB::commit();

            // Clear cache
            $this->clearUserOrderCache($data['user_id']);

            return $order->load(['orderDetails.product', 'orderDetails.variantCombination', 'progress']);
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel order
     */
    public function cancel(Order $order): bool
    {
        // Only allow cancellation if order is pending or processing
        if (!in_array($order->order_status, [0, 1])) {
            throw new \Exception('Order cannot be cancelled at this stage', 400);
        }

        DB::beginTransaction();
        
        try {
            // Restore stock
            foreach ($order->orderDetails as $detail) {
                $product = Product::find($detail->product_id);
                if ($product) {
                    $product->increment('stock', $detail->quantity);
                }
            }

            // Update order status
            $order->order_status = 5; // Cancelled
            $order->save();

            // Add progress entry
            OrderProgress::create([
                'order_id' => $order->id,
                'status' => 5,
            ]);

            DB::commit();

            // Clear cache
            $this->clearUserOrderCache($order->user_id);
            Cache::forget('order_' . $order->id . '_user_' . $order->user_id);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Clear user order cache
     */
    protected function clearUserOrderCache(int $userId): void
    {
        // Note: Laravel Cache doesn't support wildcard deletion
        // Cache will expire naturally (300 seconds / 5 minutes)
    }
}

