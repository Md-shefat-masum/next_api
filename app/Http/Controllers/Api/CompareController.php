<?php

namespace App\Http\Controllers\Api;

use App\Services\CompareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompareController extends BaseController
{
    protected $compareService;

    public function __construct(CompareService $compareService)
    {
        $this->compareService = $compareService;
    }

    /**
     * Get user identifier (user_id or null for guest)
     */
    protected function getUserId(): ?int
    {
        return auth()->check() ? auth()->id() : null;
    }

    /**
     * GET /api/v1/compare
     *
     * Get compare list
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $userId = $this->getUserId();
            $compare = $this->compareService->getCompareList($userId);
            
            return $this->success($compare, 'Compare list retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Compare index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve compare list: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/compare/{productId}
     *
     * Add product to compare
     *
     * @param int $productId Product ID
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function add(int $productId, Request $request)
    {
        try {
            $userId = $this->getUserId();
            $result = $this->compareService->addProduct($productId, $userId);
            
            return $this->success($result, 'Product added to compare successfully');
        } catch (\Exception $e) {
            Log::error('Compare add error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 500;
            if ($e->getCode() === 404) {
                return $this->notFound($e->getMessage());
            }
            return $this->error('Failed to add product to compare: ' . $e->getMessage(), 'COMPARE_ERROR', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/compare/{productId}
     *
     * Remove product from compare
     *
     * @param int $productId Product ID
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function remove(int $productId, Request $request)
    {
        try {
            $userId = $this->getUserId();
            $result = $this->compareService->removeProduct($productId, $userId);
            
            return $this->success($result, 'Product removed from compare successfully');
        } catch (\Exception $e) {
            Log::error('Compare remove error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            $statusCode = $e->getCode() ?: 500;
            if ($e->getCode() === 404) {
                return $this->notFound($e->getMessage());
            }
            return $this->error('Failed to remove product from compare: ' . $e->getMessage(), 'COMPARE_ERROR', null, $statusCode);
        }
    }

    /**
     * DELETE /api/v1/compare
     *
     * Clear compare list
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function clear(Request $request)
    {
        try {
            $userId = $this->getUserId();
            $this->compareService->clearCompare($userId);
            
            return $this->success(null, 'Compare list cleared successfully');
        } catch (\Exception $e) {
            Log::error('Compare clear error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to clear compare list: ' . $e->getMessage(), 'COMPARE_ERROR', null, 500);
        }
    }
}

