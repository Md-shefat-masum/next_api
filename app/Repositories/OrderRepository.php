<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\OrderDetails;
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
            $query = $this->model
                ->where('user_id', $userId)
                ->with(['orderDetails.product:id,name,slug,image'])
                ->latest('sale_date');

            if (isset($filters['order_status']) && $filters['order_status'] !== '') {
                $query->where('order_status', $filters['order_status']);
            }

            if (isset($filters['payment_status']) && $filters['payment_status'] !== '') {
                $query->where('payment_status', $filters['payment_status']);
            }

            if (isset($filters['search']) && $filters['search']) {
                $query->where('order_code', 'like', '%' . $filters['search'] . '%');
            }

            return $query->paginate($filters['per_page'] ?? 20);
        });
    }

    /**
     * Find order by ID and user ID (ownership check)
     */
    public function findByIdAndUserId(int $orderId, int $userId): ?Order
    {
        $cacheKey = 'order_' . $orderId . '_user_' . $userId;

        return Cache::remember($cacheKey, 300, function () use ($orderId, $userId) {
            return $this->model
                ->where('id', $orderId)
                ->where('user_id', $userId)
                ->with([
                    'orderDetails.product:id,name,slug,image',
                    'orderDetails.variantCombination:id,variant_values,image,additional_price',
                    'user:id,name,email,phone',
                ])
                ->first();
        });
    }

    /**
     * Create a new order in product_orders + product_order_products
     */
    public function create(array $data): Order
    {
        DB::beginTransaction();

        try {
            $userId   = $data['user_id'];
            $subTotal = (float) ($data['sub_total'] ?? 0);
            $discount = (float) ($data['discount'] ?? 0);
            $deliveryFee = (float) ($data['delivery_fee'] ?? 0);
            $couponDiscount = (float) ($data['coupon_price'] ?? $data['coupon_discount_amount'] ?? 0);
            $total    = (float) ($data['total'] ?? max(0, $subTotal + $deliveryFee - $discount - $couponDiscount));

            // Build full address string + JSON
            $addressParts = array_filter([
                $data['shipping_address'] ?? null,
                $data['shipping_city'] ?? null,
                $data['shipping_postal_code'] ?? null,
                'Bangladesh',
            ]);
            $addressText = implode(', ', $addressParts);

            $addressJson = [
                'name'        => $data['shipping_name'] ?? null,
                'phone'       => $data['shipping_phone'] ?? null,
                'email'       => $data['shipping_email'] ?? null,
                'address'     => $data['shipping_address'] ?? null,
                'city'        => $data['shipping_city'] ?? null,
                'postal_code' => $data['shipping_postal_code'] ?? null,
                'country'     => 'Bangladesh',
            ];

            $deliveryMethod = $data['delivery_method'] ?? 'home_delivery';

            $order = $this->model->create([
                'order_code'             => $this->generateOrderCode(),
                'order_source'           => 'ecommerce',
                'user_id'                => $userId,
                'customer_name'          => $data['shipping_name'] ?? null,
                'customer_phone'         => $data['shipping_phone'] ?? null,
                'sale_date'              => now()->toDateString(),
                'subtotal'               => $subTotal,
                'discount_amount'        => (int) round($discount),
                'calculated_discount_amount' => round($discount, 2),
                'coupon'                 => $data['coupon_code'] ?? null,
                'coupon_discount_amount' => $couponDiscount,
                'delivery_fee'           => $deliveryFee,
                'total'                  => $total,
                'paid_amount'            => 0,
                'due_amount'             => $total,
                'order_status'           => 'pending',
                'payment_method'         => $data['payment_method'] ?? null,
                'payment_status'         => 'unpaid',
                'buying_from'            => $deliveryMethod,
                'address'                => $addressText,
                'address_json'           => json_encode($addressJson),
                'order_note'             => $data['order_note'] ?? null,
                'other_charges'          => json_encode([
                    'extra_charge'    => 0,
                    'delivery_charge' => $deliveryFee,
                ]),
                'payments'               => json_encode([
                    'cash'          => 0,
                    'bkash'         => 0,
                    'nogod'         => 0,
                    'rocket'        => 0,
                    'bank'          => 0,
                    'advance_used'  => 0,
                    'total_paid'    => 0,
                    'total_due'     => $total,
                ]),
                'delivery_info'          => json_encode([
                    'delivery_method' => $deliveryMethod,
                    'outlet_id'       => $data['outlet_id'] ?? null,
                ]),
                'is_completed'           => 1,
                'creator'                => $userId,
                'slug'                   => Str::uuid()->toString(),
                'status'                 => 'active',
            ]);

            // Create line items in product_order_products
            if (!empty($data['items']) && is_array($data['items'])) {
                foreach ($data['items'] as $item) {
                    $product = Product::find($item['product_id']);

                    if (!$product) {
                        throw new \Exception("Product {$item['product_id']} not found", 404);
                    }

                    $qty           = (int) ($item['quantity'] ?? 1);
                    $productPrice  = (float) ($item['unit_price'] ?? 0);
                    $discountAmt   = (float) ($item['discount_price'] ?? 0);
                    $salePrice     = max(0, $productPrice - $discountAmt);
                    $totalPrice    = round($salePrice * $qty, 2);

                    OrderDetails::create([
                        'product_order_id' => $order->id,
                        'product_id'       => $item['product_id'],
                        'variant_id'       => $item['variant_combination_id'] ?? null,
                        'product_name'     => $product->name,
                        'qty'              => $qty,
                        'product_price'    => $productPrice,
                        'discount_price'   => $discountAmt,
                        'sale_price'       => $salePrice,
                        'total_price'      => $totalPrice,
                        'product_image'    => $product->image ?? null,
                        'creator'          => $userId,
                        'slug'             => Str::uuid()->toString(),
                        'status'           => 'active',
                    ]);
                }
            }

            DB::commit();
            $this->clearUserOrderCache($userId);

            return $order->load('orderDetails.product');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel an order
     */
    public function cancel(Order $order): bool
    {
        if (!in_array($order->order_status, ['pending', 'accepted'])) {
            throw new \Exception('Order cannot be cancelled at this stage', 400);
        }

        DB::beginTransaction();

        try {
            $order->order_status = 'cancelled';
            $order->save();

            DB::commit();
            $this->clearUserOrderCache($order->user_id);
            Cache::forget('order_' . $order->id . '_user_' . $order->user_id);

            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate a unique order code (e.g. EC-260527-4821)
     */
    protected function generateOrderCode(): string
    {
        $date = now()->format('ymd');
        $rand = rand(1000, 9999);
        $code = 'EC-' . $date . '-' . $rand;

        // Ensure uniqueness
        while ($this->model->where('order_code', $code)->exists()) {
            $code = 'EC-' . $date . '-' . rand(1000, 9999);
        }

        return $code;
    }

    protected function clearUserOrderCache(int $userId): void
    {
        // Cache expires naturally (300s). No wildcard deletion needed.
    }
}
