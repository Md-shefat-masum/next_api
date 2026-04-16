<?php

namespace App\Services;

use App\Repositories\CartRepository;
use App\Models\Order;
use App\Models\OrderDetails;
use App\Models\OrderProgress;
use App\Models\Product;
use App\Models\PromoCode;
use App\Services\CartService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CheckoutService
{
    protected $cartService;
    protected $cartRepository;

    public function __construct(CartService $cartService, CartRepository $cartRepository)
    {
        $this->cartService = $cartService;
        $this->cartRepository = $cartRepository;
    }

    /**
     * Validate checkout data
     */
    public function validateCheckout(array $data, ?int $userId = null, ?string $cartToken = null): array
    {
        $errors = [];
        
        // Get cart items
        $cart = $this->cartService->getCartItems($userId, $cartToken);
        
        if (empty($cart['items'])) {
            $errors[] = 'Cart is empty';
        }
        
        // Validate shipping address if home delivery
        if (isset($data['delivery_method']) && $data['delivery_method'] == 'home_delivery') {
            $requiredFields = ['shipping_name', 'shipping_phone', 'shipping_address'];
            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required for home delivery';
                }
            }
        }
        
        // Validate payment method
        if (empty($data['payment_method'])) {
            $errors[] = 'Payment method is required';
        }
        
        // Validate stock availability
        foreach ($cart['items'] as $item) {
            $product = Product::find($item['product']['id']);
            if (!$product) {
                $errors[] = "Product {$item['product']['name']} not found";
                continue;
            }
            
            $availableStock = $product->stock ?? 0;
            if ($availableStock < $item['quantity']) {
                $errors[] = "Insufficient stock for {$item['product']['name']}";
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Create order from cart
     */
    public function createOrder(array $data, ?int $userId = null, ?string $cartToken = null): Order
    {
        DB::beginTransaction();
        
        try {
            // Get cart items
            $cart = $this->cartService->getCartItems($userId, $cartToken);
            
            if (empty($cart['items'])) {
                throw new \Exception('Cart is empty', 400);
            }
            
            // Calculate totals
            $subtotal = $cart['totals']['subtotal'];
            $discount = 0;
            $deliveryFee = $data['delivery_fee'] ?? 0;
            $vat = $data['vat'] ?? 0;
            $tax = $data['tax'] ?? 0;
            
            // Apply coupon if provided
            if (!empty($data['coupon_code'])) {
                try {
                    $couponResult = $this->cartService->applyCoupon($data['coupon_code'], $userId, $cartToken);
                    $discount = $couponResult['discount'];
                } catch (\Exception $e) {
                    Log::warning('Coupon application failed during checkout: ' . $e->getMessage());
                }
            }
            
            // Calculate total
            $total = ($subtotal + $deliveryFee + $vat + $tax) - $discount;
            
            // Generate order number
            $orderNo = 'ORD' . time() . rand(100, 999);
            
            // Create order
            $orderData = [
                'order_no' => $orderNo,
                'user_id' => $userId,
                'order_date' => now(),
                'estimated_dd' => isset($data['estimated_dd']) ? $data['estimated_dd'] : now()->addDays(7)->toDateString(),
                'delivery_method' => $data['delivery_method'] ?? 'home_delivery',
                'payment_method' => $data['payment_method'] ?? null,
                'payment_status' => 0, // Unpaid
                'trx_id' => isset($data['trx_id']) ? $data['trx_id'] : Str::random(10),
                'order_status' => 0, // Pending
                'sub_total' => $subtotal,
                'coupon_code' => $data['coupon_code'] ?? null,
                'discount' => $discount,
                'delivery_fee' => $deliveryFee,
                'vat' => $vat,
                'tax' => $tax,
                'total' => $total,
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
            
            $order = Order::create($orderData);
            
            // Create order progress
            OrderProgress::create([
                'order_id' => $order->id,
                'status' => 0,
            ]);
            
            // Create order details and update stock
            foreach ($cart['items'] as $item) {
                $product = Product::find($item['product']['id']);
                
                if (!$product) {
                    throw new \Exception("Product {$item['product']['id']} not found", 404);
                }
                
                // Update stock
                $product->decrement('stock', $item['quantity']);
                
                // Create order detail
                OrderDetails::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product']['id'],
                    'variant_combination_id' => $item['variant']['id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount_price' => $item['discount_price'],
                    'total_price' => $item['total_price'],
                ]);
            }
            
            // Clear cart
            $this->cartService->clearCart($userId, $cartToken);
            
            DB::commit();
            
            return $order->load(['orderDetails.product', 'orderDetails.variantCombination']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Order creation error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            throw $e;
        }
    }

    /**
     * Get shipping methods
     */
    public function getShippingMethods(): array
    {
        return [
            [
                'id' => 'home_delivery',
                'name' => 'Home Delivery',
                'code' => 'home_delivery',
                'description' => 'Delivered to your address',
                'estimated_days' => 3,
            ],
            [
                'id' => 'store_pickup',
                'name' => 'Store Pickup',
                'code' => 'store_pickup',
                'description' => 'Pick up from our store',
                'estimated_days' => 1,
            ],
        ];
    }

    /**
     * Get payment methods
     */
    public function getPaymentMethods(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Cash on Delivery',
                'code' => 'cod',
                'description' => 'Pay when you receive',
            ],
            [
                'id' => 2,
                'name' => 'bKash',
                'code' => 'bkash',
                'description' => 'Pay via bKash',
            ],
            [
                'id' => 3,
                'name' => 'Nagad',
                'code' => 'nagad',
                'description' => 'Pay via Nagad',
            ],
            [
                'id' => 4,
                'name' => 'Card Payment',
                'code' => 'card',
                'description' => 'Pay via Credit/Debit Card',
            ],
        ];
    }

    /**
     * Calculate shipping cost
     */
    public function calculateShipping(array $data): array
    {
        $deliveryMethod = $data['delivery_method'] ?? 'home_delivery';
        $subtotal = $data['subtotal'] ?? 0;
        
        $shippingFee = 0;
        
        if ($deliveryMethod === 'home_delivery') {
            // Base shipping fee
            $shippingFee = 100; // Default 100 BDT
            
            // Free shipping for orders above certain amount (e.g., 5000)
            if ($subtotal >= 5000) {
                $shippingFee = 0;
            }
            
            // Additional fee based on distance/area if provided
            if (isset($data['shipping_city'])) {
                // Could add city-based pricing logic here
            }
        } elseif ($deliveryMethod === 'store_pickup') {
            $shippingFee = 0; // Free for store pickup
        }
        
        return [
            'delivery_method' => $deliveryMethod,
            'shipping_fee' => (float) $shippingFee,
            'estimated_days' => $deliveryMethod === 'home_delivery' ? 3 : 1,
        ];
    }

    /**
     * Calculate tax/VAT
     */
    public function calculateTax(array $data): array
    {
        $subtotal = $data['subtotal'] ?? 0;
        $vatRate = 0.15; // 15% VAT (can be configurable)
        $taxRate = 0; // Additional tax if any
        
        $vat = $subtotal * $vatRate;
        $tax = $subtotal * $taxRate;
        
        return [
            'vat_rate' => $vatRate * 100, // Percentage
            'vat_amount' => (float) $vat,
            'tax_rate' => $taxRate * 100, // Percentage
            'tax_amount' => (float) $tax,
            'subtotal' => (float) $subtotal,
            'total_with_tax' => (float) ($subtotal + $vat + $tax),
        ];
    }
}

