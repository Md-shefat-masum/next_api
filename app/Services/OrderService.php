<?php

namespace App\Services;

use App\Repositories\OrderRepository;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderService
{
    protected $orderRepository;

    public function __construct(OrderRepository $orderRepository)
    {
        $this->orderRepository = $orderRepository;
    }

    /**
     * Get paginated orders for a user
     */
    public function getAll(int $userId, array $filters = []): LengthAwarePaginator
    {
        $orders = $this->orderRepository->getByUserId($userId, $filters);

        // Format orders for API response
        $orders->getCollection()->transform(function ($order) {
            return $this->formatOrder($order);
        });

        return $orders;
    }

    /**
     * Get order by ID
     */
    public function getById(int $orderId, int $userId): ?array
    {
        $order = $this->orderRepository->findByIdAndUserId($orderId, $userId);
        
        if (!$order) {
            return null;
        }

        return $this->formatOrderDetail($order);
    }

    /**
     * Create a new order
     */
    public function create(array $data, int $userId): array
    {
        $data['user_id'] = $userId;
        $order = $this->orderRepository->create($data);

        return $this->formatOrderDetail($order);
    }

    /**
     * Cancel order
     */
    public function cancel(int $orderId, int $userId): array
    {
        $order = $this->orderRepository->findByIdAndUserId($orderId, $userId);
        
        if (!$order) {
            throw new \Exception('Order not found or you do not have permission to cancel it', 404);
        }

        $this->orderRepository->cancel($order);

        return $this->formatOrderDetail($order->fresh(['orderDetails.product', 'orderDetails.variantCombination', 'progress']));
    }

    /**
     * Get order tracking information
     */
    public function getTracking(int $orderId, int $userId): ?array
    {
        $order = $this->orderRepository->findByIdAndUserId($orderId, $userId);
        
        if (!$order) {
            return null;
        }

        $statusMap = [
            0 => ['label' => 'Pending', 'description' => 'Your order is being processed'],
            1 => ['label' => 'Confirmed', 'description' => 'Your order has been confirmed'],
            2 => ['label' => 'Processing', 'description' => 'Your order is being prepared'],
            3 => ['label' => 'Shipped', 'description' => 'Your order has been shipped'],
            4 => ['label' => 'Delivered', 'description' => 'Your order has been delivered'],
            5 => ['label' => 'Cancelled', 'description' => 'Your order has been cancelled'],
        ];

        $currentStatus = $statusMap[$order->order_status] ?? $statusMap[0];

        return [
            'order_id' => $order->id,
            'order_no' => $order->order_no,
            'current_status' => [
                'code' => $order->order_status,
                'label' => $currentStatus['label'],
                'description' => $currentStatus['description'],
            ],
            'estimated_delivery_date' => $order->estimated_dd?->format('Y-m-d'),
            'delivery_method' => $order->delivery_method,
            'shipping_address' => [
                'name' => $order->shipping_name,
                'phone' => $order->shipping_phone,
                'email' => $order->shipping_email,
                'address' => $order->shipping_address,
                'city' => $order->shipping_city,
                'postal_code' => $order->shipping_postal_code,
            ],
            'progress_history' => $order->progress->map(function ($progress) use ($statusMap) {
                $statusCode = $progress->status ?? 0;
                $status = $statusMap[$statusCode] ?? $statusMap[0];
                return [
                    'status' => [
                        'code' => $statusCode,
                        'label' => $status['label'],
                        'description' => $status['description'],
                    ],
                    'note' => $progress->note,
                    'updated_at' => $progress->created_at?->toISOString(),
                ];
            })->toArray(),
        ];
    }

    /**
     * Get order invoice
     */
    public function getInvoice(int $orderId, int $userId): ?array
    {
        $order = $this->orderRepository->findByIdAndUserId($orderId, $userId);
        
        if (!$order) {
            return null;
        }

        return [
            'invoice_no' => $order->invoice_no ?? $order->order_no,
            'invoice_date' => $order->invoice_date?->format('Y-m-d') ?? $order->order_date->format('Y-m-d'),
            'order_no' => $order->order_no,
            'order_date' => $order->order_date->format('Y-m-d H:i:s'),
            'customer' => [
                'name' => $order->user->name ?? null,
                'email' => $order->user->email ?? null,
                'phone' => $order->user->phone ?? null,
            ],
            'shipping_address' => [
                'name' => $order->shipping_name,
                'phone' => $order->shipping_phone,
                'email' => $order->shipping_email,
                'address' => $order->shipping_address,
                'city' => $order->shipping_city,
                'postal_code' => $order->shipping_postal_code,
            ],
            'items' => $order->orderDetails->map(function ($detail) {
                return [
                    'product_name' => $detail->product_name ?? $detail->product->name ?? 'N/A',
                    'variant' => $detail->variantCombination ? $detail->variantCombination->variant_values : null,
                    'quantity' => $detail->quantity,
                    'unit_price' => (float) $detail->unit_price,
                    'discount_price' => (float) ($detail->discount_price ?? 0),
                    'total_price' => (float) $detail->total_price,
                ];
            })->toArray(),
            'summary' => [
                'sub_total' => (float) $order->sub_total,
                'discount' => (float) $order->discount,
                'coupon_discount' => (float) ($order->coupon_price ?? 0),
                'delivery_fee' => (float) $order->delivery_fee,
                'vat' => (float) $order->vat,
                'tax' => (float) $order->tax,
                'total' => (float) $order->total,
            ],
            'payment_info' => [
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status == 1 ? 'Paid' : 'Unpaid',
                'trx_id' => $order->trx_id,
            ],
        ];
    }

    /**
     * Format order for list view
     */
    protected function formatOrder(Order $order): array
    {
        $statusMap = [
            0 => 'Pending',
            1 => 'Confirmed',
            2 => 'Processing',
            3 => 'Shipped',
            4 => 'Delivered',
            5 => 'Cancelled',
        ];

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'order_date' => $order->order_date?->toISOString(),
            'order_status' => [
                'code' => $order->order_status,
                'label' => $statusMap[$order->order_status] ?? 'Unknown',
            ],
            'payment_status' => [
                'code' => $order->payment_status,
                'label' => $order->payment_status == 1 ? 'Paid' : 'Unpaid',
            ],
            'total' => (float) $order->total,
            'item_count' => $order->orderDetails->count(),
            'items' => $order->orderDetails->take(3)->map(function ($detail) {
                return [
                    'product_name' => $detail->product_name ?? $detail->product->name ?? 'N/A',
                    'quantity' => $detail->quantity,
                    'image' => $detail->product->image ?? $detail->variantCombination->image ?? null,
                ];
            })->toArray(),
        ];
    }

    /**
     * Format order for detail view
     */
    protected function formatOrderDetail(Order $order): array
    {
        $statusMap = [
            0 => 'Pending',
            1 => 'Confirmed',
            2 => 'Processing',
            3 => 'Shipped',
            4 => 'Delivered',
            5 => 'Cancelled',
        ];

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'invoice_no' => $order->invoice_no,
            'order_date' => $order->order_date?->toISOString(),
            'estimated_delivery_date' => $order->estimated_dd?->format('Y-m-d'),
            'delivery_date' => $order->delivery_date?->toISOString(),
            'order_status' => [
                'code' => $order->order_status,
                'label' => $statusMap[$order->order_status] ?? 'Unknown',
            ],
            'payment_status' => [
                'code' => $order->payment_status,
                'label' => $order->payment_status == 1 ? 'Paid' : 'Unpaid',
            ],
            'delivery_method' => $order->delivery_method,
            'payment_method' => $order->payment_method,
            'trx_id' => $order->trx_id,
            'shipping_address' => [
                'name' => $order->shipping_name,
                'phone' => $order->shipping_phone,
                'email' => $order->shipping_email,
                'address' => $order->shipping_address,
                'city' => $order->shipping_city,
                'postal_code' => $order->shipping_postal_code,
            ],
            'items' => $order->orderDetails->map(function ($detail) {
                return [
                    'id' => $detail->id,
                    'product' => [
                        'id' => $detail->product->id ?? null,
                        'name' => $detail->product_name ?? $detail->product->name ?? 'N/A',
                        'slug' => $detail->product->slug ?? null,
                        'image' => $detail->product->image ?? $detail->variantCombination->image ?? null,
                    ],
                    'variant' => $detail->variantCombination ? [
                        'id' => $detail->variantCombination->id,
                        'values' => $detail->variantCombination->variant_values,
                        'image' => $detail->variantCombination->image,
                    ] : null,
                    'quantity' => $detail->quantity,
                    'unit_price' => (float) $detail->unit_price,
                    'discount_price' => (float) ($detail->discount_price ?? 0),
                    'total_price' => (float) $detail->total_price,
                ];
            })->toArray(),
            'summary' => [
                'sub_total' => (float) $order->sub_total,
                'discount' => (float) $order->discount,
                'coupon_code' => $order->coupon_code,
                'coupon_discount' => (float) ($order->coupon_price ?? 0),
                'delivery_fee' => (float) $order->delivery_fee,
                'vat' => (float) $order->vat,
                'tax' => (float) $order->tax,
                'total' => (float) $order->total,
            ],
            'order_note' => $order->order_note,
            'created_at' => $order->created_at?->toISOString(),
            'updated_at' => $order->updated_at?->toISOString(),
        ];
    }
}

