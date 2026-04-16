<?php

namespace App\Http\Controllers\Api;

use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class DashboardController extends BaseController
{
    protected $dashboardService;

    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     * GET /api/v1/dashboard
     *
     * Get dashboard overview (stats, recent orders, recommendations)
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

            $dashboard = $this->dashboardService->getDashboard($user->id);
            
            return $this->success($dashboard, 'Dashboard data retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Dashboard index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve dashboard data: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/dashboard/stats
     *
     * Get user statistics
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function stats()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $stats = $this->dashboardService->getStats($user->id);
            
            return $this->success($stats, 'Statistics retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Dashboard stats error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve statistics: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/dashboard/recent-orders
     *
     * Get recent orders
     *
     * Query Parameters:
     * - limit: Number of orders to return (default: 5, max: 20)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function recentOrders(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $limit = min($request->get('limit', 5), 20);
            $orders = $this->dashboardService->getRecentOrders($user->id, $limit);
            
            return $this->success(['orders' => $orders], 'Recent orders retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Dashboard recentOrders error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve recent orders: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/dashboard/recommendations
     *
     * Get product recommendations based on order history
     *
     * Query Parameters:
     * - limit: Number of recommendations to return (default: 10, max: 50)
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function recommendations(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
            
            if (!$user) {
                return $this->unauthorized('User not authenticated');
            }

            $limit = min($request->get('limit', 10), 50);
            $recommendations = $this->dashboardService->getRecommendations($user->id, $limit);
            
            return $this->success(['products' => $recommendations], 'Recommendations retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Dashboard recommendations error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve recommendations: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

