<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Cart\StoreCartRequest;
use App\Http\Requests\Api\Cart\UpdateCartRequest;
use App\Http\Requests\Api\Cart\ApplyCouponRequest;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CartController extends BaseController
{
    protected $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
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
     * GET /api/v1/cart
     *
     * Get cart items
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $cart = $this->cartService->getCartItems($userId, $cartToken);
            
            return $this->success($cart, 'Cart retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Cart index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve cart: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/cart
     *
     * Add item to cart
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional, will be generated if not provided)
     *
     * @param StoreCartRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "product_id": 1,
     *   "variant_combination_id": 5,
     *   "quantity": 2
     * }
     */
    public function store(StoreCartRequest $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $result = $this->cartService->addItem($request->validated(), $userId, $cartToken);
            
            return $this->created($result, 'Item added to cart successfully');
        } catch (\Exception $e) {
            Log::error('Cart store error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 500;
            if ($e->getCode() === 404) {
                return $this->notFound($e->getMessage());
            }
            return $this->error('Failed to add item to cart: ' . $e->getMessage(), 'CART_ERROR', null, $statusCode);
        }
    }

    /**
     * PUT /api/v1/cart/{itemId}
     *
     * Update cart item quantity
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param int $itemId Cart item ID
     * @param UpdateCartRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "quantity": 3
     * }
     */
    public function update(int $itemId, UpdateCartRequest $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $result = $this->cartService->updateItem($itemId, $request->validated(), $userId, $cartToken);
            
            return $this->success($result, 'Cart item updated successfully');
        } catch (\Exception $e) {
            Log::error('Cart update error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 500;
            if ($e->getCode() === 404) {
                return $this->notFound($e->getMessage());
            }
            return $this->error('Failed to update cart item: ' . $e->getMessage(), 'CART_ERROR', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/cart/{itemId}
     *
     * Remove item from cart
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param int $itemId Cart item ID
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(int $itemId, Request $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $this->cartService->removeItem($itemId, $userId, $cartToken);
            
            return $this->success(null, 'Item removed from cart successfully');
        } catch (\Exception $e) {
            Log::error('Cart destroy error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 500;
            if ($e->getCode() === 404) {
                return $this->notFound($e->getMessage());
            }
            return $this->error('Failed to remove cart item: ' . $e->getMessage(), 'CART_ERROR', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/cart
     *
     * Clear entire cart
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clear(Request $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $this->cartService->clearCart($userId, $cartToken);
            
            return $this->success(null, 'Cart cleared successfully');
        } catch (\Exception $e) {
            Log::error('Cart clear error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to clear cart: ' . $e->getMessage(), 'CART_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/cart/apply-coupon
     *
     * Apply coupon/promo code to cart
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param ApplyCouponRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "coupon_code": "SAVE20"
     * }
     */
    public function applyCoupon(ApplyCouponRequest $request)
    {
        try {
            [$userId, $cartToken] = $this->getCartIdentifier($request);
            
            $result = $this->cartService->applyCoupon($request->coupon_code, $userId, $cartToken);
            
            return $this->success($result, 'Coupon applied successfully');
        } catch (\Exception $e) {
            Log::error('Apply coupon error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 400;
            return $this->error('Failed to apply coupon: ' . $e->getMessage(), 'COUPON_ERROR', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/cart/remove-coupon
     *
     * Remove coupon from cart
     *
     * Headers:
     * - X-Cart-Token: Cart token for guest users (optional)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeCoupon(Request $request)
    {
        try {
            // For now, just return success as coupon is calculated on-the-fly
            // In a real implementation, you might store coupon_code in cart session/table
            return $this->success(null, 'Coupon removed successfully');
        } catch (\Exception $e) {
            Log::error('Remove coupon error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to remove coupon: ' . $e->getMessage(), 'COUPON_ERROR', null, 500);
        }
    }
}

