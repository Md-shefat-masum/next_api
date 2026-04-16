<?php

namespace App\Repositories;

use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariantCombination;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CartRepository
{
    protected $model;

    public function __construct(Cart $model)
    {
        $this->model = $model;
    }

    /**
     * Get cart identifier (user_id or cart_token)
     */
    protected function getCartIdentifier(?int $userId = null, ?string $cartToken = null): array
    {
        if ($userId) {
            return ['user_id' => $userId, 'cart_token' => null];
        }
        
        if ($cartToken) {
            return ['user_id' => null, 'cart_token' => $cartToken];
        }
        
        // Generate new cart token for guest
        $cartToken = Str::random(32);
        return ['user_id' => null, 'cart_token' => $cartToken];
    }

    /**
     * Get all cart items
     */
    public function getCartItems(?int $userId = null, ?string $cartToken = null): array
    {
        $identifier = $this->getCartIdentifier($userId, $cartToken);
        
        $query = $this->model->newQuery();
        
        if ($identifier['user_id']) {
            $query->where('user_id', $identifier['user_id']);
        } else {
            $query->where('cart_token', $identifier['cart_token']);
        }
        
        $items = $query->with([
            'product:id,name,slug,image,has_variant',
            'variantCombination:id,product_id,combination_key,variant_values'
        ])->get();
        
        return [
            'items' => $items,
            'cart_token' => $identifier['cart_token'],
        ];
    }

    /**
     * Find existing cart item
     */
    public function findCartItem(int $productId, ?int $variantCombinationId, ?int $userId = null, ?string $cartToken = null): ?Cart
    {
        $query = $this->model->newQuery()
            ->where('product_id', $productId);
        
        if ($variantCombinationId) {
            $query->where('variant_combination_id', $variantCombinationId);
        } else {
            $query->whereNull('variant_combination_id');
        }
        
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($cartToken) {
            $query->where('cart_token', $cartToken);
        } else {
            return null;
        }
        
        return $query->first();
    }

    /**
     * Add item to cart
     */
    public function addItem(array $data, ?int $userId = null, ?string $cartToken = null): Cart
    {
        $identifier = $this->getCartIdentifier($userId, $cartToken);
        
        // Check if item already exists
        $existingItem = $this->findCartItem(
            $data['product_id'],
            $data['variant_combination_id'] ?? null,
            $identifier['user_id'],
            $identifier['cart_token']
        );
        
        if ($existingItem) {
            // Update quantity
            $existingItem->quantity += $data['quantity'];
            $existingItem->total_price = $existingItem->quantity * $existingItem->unit_price;
            $existingItem->save();
            return $existingItem;
        }
        
        // Create new cart item
        $cartData = array_merge($data, $identifier);
        return $this->model->create($cartData);
    }

    /**
     * Update cart item
     */
    public function updateItem(int $itemId, array $data, ?int $userId = null, ?string $cartToken = null): ?Cart
    {
        $query = $this->model->newQuery()->where('id', $itemId);
        
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($cartToken) {
            $query->where('cart_token', $cartToken);
        } else {
            return null;
        }
        
        $item = $query->first();
        
        if (!$item) {
            return null;
        }
        
        $item->update($data);
        return $item->fresh();
    }

    /**
     * Remove cart item
     */
    public function removeItem(int $itemId, ?int $userId = null, ?string $cartToken = null): bool
    {
        $query = $this->model->newQuery()->where('id', $itemId);
        
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($cartToken) {
            $query->where('cart_token', $cartToken);
        } else {
            return false;
        }
        
        return $query->delete() > 0;
    }

    /**
     * Clear cart
     */
    public function clearCart(?int $userId = null, ?string $cartToken = null): bool
    {
        $query = $this->model->newQuery();
        
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($cartToken) {
            $query->where('cart_token', $cartToken);
        } else {
            return false;
        }
        
        return $query->delete() > 0;
    }

    /**
     * Calculate cart totals
     */
    public function calculateTotals(?int $userId = null, ?string $cartToken = null): array
    {
        $query = $this->model->newQuery();
        
        if ($userId) {
            $query->where('user_id', $userId);
        } elseif ($cartToken) {
            $query->where('cart_token', $cartToken);
        } else {
            return [
                'subtotal' => 0,
                'discount' => 0,
                'total' => 0,
                'item_count' => 0,
            ];
        }
        
        $items = $query->get();
        
        $subtotal = $items->sum('total_price');
        $discount = 0; // Will be calculated with coupon
        $total = $subtotal - $discount;
        
        return [
            'subtotal' => (float) $subtotal,
            'discount' => (float) $discount,
            'total' => (float) $total,
            'item_count' => $items->count(),
        ];
    }
}

