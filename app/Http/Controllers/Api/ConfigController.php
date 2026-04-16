<?php

namespace App\Http\Controllers\Api;

use App\Services\ConfigService;
use Illuminate\Support\Facades\Log;

class ConfigController extends BaseController
{
    protected $configService;

    public function __construct(ConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * GET /api/v1/config
     *
     * Get all configuration
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $config = $this->configService->getAll();
            
            return $this->success($config, 'Configuration retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Config index error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve configuration: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/config/currency
     *
     * Get currency configuration
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function currency()
    {
        try {
            $currency = $this->configService->getCurrency();
            
            return $this->success($currency, 'Currency configuration retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Config currency error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve currency configuration: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/config/shipping-zones
     *
     * Get shipping zones (divisions and districts)
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function shippingZones()
    {
        try {
            $zones = $this->configService->getShippingZones();
            
            return $this->success($zones, 'Shipping zones retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Config shippingZones error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve shipping zones: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/config/payment-methods
     *
     * Get available payment methods
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function paymentMethods()
    {
        try {
            $methods = $this->configService->getPaymentMethods();
            
            return $this->success($methods, 'Payment methods retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Config paymentMethods error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve payment methods: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * GET /api/v1/config/features
     *
     * Get feature flags
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function features()
    {
        try {
            $features = $this->configService->getFeatures();
            
            return $this->success($features, 'Feature flags retrieved successfully');
        } catch (\Exception $e) {
            Log::error('Config features error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve feature flags: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

