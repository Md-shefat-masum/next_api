<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Wishlist\StoreWishlistRequest;
use App\Services\WishlistService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class WishlistController extends BaseController
{
    protected $wishlistService;

    public function __construct(WishlistService $wishlistService)
    {
        $this->wishlistService = $wishlistService;
    }

    /**
     * GET /api/v1/wishlist
     *
     * Get all wishlist items for authenticated user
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

            $wishlist = $this->wishlistService->getAll($user->id);
            
            return $this->success($wishlist, 'Wishlist retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Wishlist index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve wishlist: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/wishlist
     *
     * Add item to wishlist
     *
     * @requestExample {
     *   "product_id": 1,
     *   "variant_id": 5
     * }
     *
     * @param StoreWishlistRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreWishlistRequest $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = $request->validated();
            $item = $this->wishlistService->add($data, $user->id);
            
            return $this->created($item, 'Item added to wishlist successfully');
        } catch (\Exception $e) {
            Log::error('Wishlist store error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'WISHLIST_ADD_FAILED', null, $statusCode);
        }
    }

    /**
     * POST /api/v1/wishlist/{productId}
     *
     * Add product to wishlist (simplified route)
     *
     * @param int $productId Product ID
     * @param Request $request Optional request for variant_id
     * @return \Illuminate\Http\JsonResponse
     */
    public function add(int $productId, Request $request = null)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $data = [
                'product_id' => $productId,
                'variant_id' => $request?->input('variant_id'),
            ];

            // Validate variant_id if provided
            if ($data['variant_id']) {
                $validator = \Validator::make($data, [
                    'variant_id' => 'integer|exists:product_variants,id',
                ]);

                if ($validator->fails()) {
                    return $this->error($validator->errors()->first(), 'VALIDATION_ERROR', $validator->errors(), 422);
                }
            }

            $item = $this->wishlistService->add($data, $user->id);
            
            return $this->created($item, 'Item added to wishlist successfully');
        } catch (\Exception $e) {
            Log::error('Wishlist add error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'WISHLIST_ADD_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/wishlist/{productId}
     *
     * Remove item from wishlist
     *
     * Query Parameters:
     * - variant_id: Optional variant ID if removing a specific variant
     *
     * @param int $productId Product ID
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function remove(int $productId, Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $variantId = $request->input('variant_id') ? (int) $request->input('variant_id') : null;

            $this->wishlistService->remove($user->id, $productId, $variantId);
            
            return $this->success(null, 'Item removed from wishlist successfully');
        } catch (\Exception $e) {
            Log::error('Wishlist remove error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            
            $statusCode = $e->getCode() && $e->getCode() >= 400 && $e->getCode() < 600 
                ? $e->getCode() 
                : 500;
            
            return $this->error($e->getMessage(), 'WISHLIST_REMOVE_FAILED', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/wishlist
     *
     * Clear all wishlist items
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function clear()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $this->wishlistService->clear($user->id);
            
            return $this->success(null, 'Wishlist cleared successfully');
        } catch (\Exception $e) {
            Log::error('Wishlist clear error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to clear wishlist: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

