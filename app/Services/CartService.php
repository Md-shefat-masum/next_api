<?php

namespace App\Services;

use App\Repositories\CartRepository;
use App\Models\Product;
use App\Models\ProductVariantCombination;
use App\Models\PromoCode;
use App\Helpers\ProductPricingHelper;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CartService
{
    protected $cartRepository;

    public function __construct(CartRepository $cartRepository)
    {
        $this->cartRepository = $cartRepository;
    }

    /**
     * Get cart items
     */
    public function getCartItems(?int $userId = null, ?string $cartToken = null): array
    {
        $result = $this->cartRepository->getCartItems($userId, $cartToken);
        
        $items = $result['items']->map(function ($item) {
            return $this->formatCartItem($item);
        })->values()->toArray();
        
        $totals = $this->cartRepository->calculateTotals($userId, $result['cart_token']);
        
        return [
            'items' => $items,
            'totals' => $totals,
            'cart_token' => $result['cart_token'],
        ];
    }

    /**
     * Add item to cart
     */
    public function addItem(array $data, ?int $userId = null, ?string $cartToken = null): array
    {
        // Validate product exists
        $product = Product::where('id', $data['product_id'])
            ->where('status', 1)
            ->first();
        
        if (!$product) {
            throw new \Exception('Product not found or inactive', 404);
        }
        
        // Validate variant if provided
        $variant = null;
        if (isset($data['variant_combination_id']) && $data['variant_combination_id']) {
            $variant = ProductVariantCombination::where('id', $data['variant_combination_id'])
                ->where('product_id', $product->id)
                ->where('status', 1)
                ->first();
            
            if (!$variant) {
                throw new \Exception('Variant not found or inactive', 404);
            }
        }
        
        // Get effective price
        $pricing = ProductPricingHelper::getEffectivePrice($product, $variant);
        
        // Validate quantity
        $quantity = $data['quantity'] ?? 1;
        if ($quantity < 1) {
            throw new \Exception('Quantity must be at least 1', 400);
        }
        
        // Check stock
        $availableStock = $variant ? ($variant->stock ?? 0) : ($product->stock ?? 0);
        if ($availableStock < $quantity) {
            throw new \Exception('Insufficient stock', 400);
        }
        
        // Prepare cart data
        $cartData = [
            'product_id' => $product->id,
            'variant_combination_id' => $variant ? $variant->id : null,
            'quantity' => $quantity,
            'unit_price' => $pricing['final_price'],
            'discount_price' => $pricing['discount_price'],
            'total_price' => $quantity * $pricing['final_price'],
        ];
        
        $cartItem = $this->cartRepository->addItem($cartData, $userId, $cartToken);
        
        return [
            'item' => $this->formatCartItem($cartItem->toArray()),
            'cart_token' => $cartItem->cart_token,
        ];
    }

    /**
     * Update cart item
     */
    public function updateItem(int $itemId, array $data, ?int $userId = null, ?string $cartToken = null): array
    {
        $cartItem = $this->cartRepository->updateItem($itemId, $data, $userId, $cartToken);
        
        if (!$cartItem) {
            throw new \Exception('Cart item not found', 404);
        }
        
        // Recalculate total_price if quantity changed
        if (isset($data['quantity'])) {
            $cartItem->total_price = $cartItem->quantity * $cartItem->unit_price;
            $cartItem->save();
        }
        
        return [
            'item' => $this->formatCartItem($cartItem),
        ];
    }

    /**
     * Remove cart item
     */
    public function removeItem(int $itemId, ?int $userId = null, ?string $cartToken = null): bool
    {
        $removed = $this->cartRepository->removeItem($itemId, $userId, $cartToken);
        
        if (!$removed) {
            throw new \Exception('Cart item not found', 404);
        }
        
        return true;
    }

    /**
     * Clear cart
     */
    public function clearCart(?int $userId = null, ?string $cartToken = null): bool
    {
        return $this->cartRepository->clearCart($userId, $cartToken);
    }

    /**
     * Apply coupon/promo code
     */
    public function applyCoupon(string $couponCode, ?int $userId = null, ?string $cartToken = null): array
    {
        $promoCode = PromoCode::where('code', $couponCode)
            ->where('status', 1)
            ->first();
        
        if (!$promoCode) {
            throw new \Exception('Invalid coupon code', 400);
        }
        
        if (!$promoCode->isValid()) {
            throw new \Exception('Coupon code is expired or invalid', 400);
        }
        
        // Check if user already used this coupon
        if ($userId) {
            $usedCount = \DB::table('orders')
                ->where('user_id', $userId)
                ->where('coupon_code', $couponCode)
                ->count();
            
            if ($usedCount > 0 && $promoCode->usage_limit > 0) {
                throw new \Exception('Coupon code already used', 400);
            }
        }
        
        // Calculate discount
        $totals = $this->cartRepository->calculateTotals($userId, $cartToken);
        
        if ($promoCode->min_purchase && $totals['subtotal'] < $promoCode->min_purchase) {
            throw new \Exception('Minimum purchase amount not met', 400);
        }
        
        $discount = 0;
        if ($promoCode->type == 1) { // Fixed amount
            $discount = min($promoCode->discount, $totals['subtotal']);
        } else { // Percentage
            $discount = ($totals['subtotal'] * $promoCode->discount) / 100;
            if ($promoCode->max_discount) {
                $discount = min($discount, $promoCode->max_discount);
            }
        }
        
        return [
            'coupon_code' => $couponCode,
            'discount' => (float) $discount,
            'subtotal' => $totals['subtotal'],
            'total' => $totals['subtotal'] - $discount,
        ];
    }

    /**
     * Format cart item for API response
     */
    protected function formatCartItem($item): array
    {
        // Handle both array and model instances
        if (is_object($item) && method_exists($item, 'toArray')) {
            $item = $item->toArray();
        }
        
        $product = $item['product'] ?? null;
        $variant = $item['variant_combination'] ?? null;
        
        // Handle relationship loading
        if (is_object($item) && isset($item->product)) {
            $product = $item->product;
        }
        if (is_object($item) && isset($item->variantCombination)) {
            $variant = $item->variantCombination;
        }
        
        return [
            'id' => is_object($item) ? $item->id : $item['id'],
            'product' => $product ? [
                'id' => is_object($product) ? $product->id : $product['id'],
                'name' => is_object($product) ? $product->name : $product['name'],
                'slug' => is_object($product) ? $product->slug : ($product['slug'] ?? null),
                'image' => is_object($product) ? $product->image : ($product['image'] ?? null),
            ] : null,
            'variant' => $variant ? [
                'id' => is_object($variant) ? $variant->id : $variant['id'],
                'combination_key' => is_object($variant) ? $variant->combination_key : ($variant['combination_key'] ?? null),
                'variant_values' => is_object($variant) ? ($variant->variant_values ?? []) : ($variant['variant_values'] ?? []),
            ] : null,
            'quantity' => (int) (is_object($item) ? $item->quantity : $item['quantity']),
            'unit_price' => (float) (is_object($item) ? $item->unit_price : $item['unit_price']),
            'discount_price' => isset($item['discount_price']) ? (float) (is_object($item) ? $item->discount_price : $item['discount_price']) : null,
            'total_price' => (float) (is_object($item) ? $item->total_price : $item['total_price']),
        ];
    }
}

