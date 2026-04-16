<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\Analytics\TrackRequest;
use App\Http\Requests\Api\Analytics\PageViewRequest;
use App\Http\Requests\Api\Analytics\EventRequest;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AnalyticsController extends BaseController
{
    protected $analyticsService;

    public function __construct(AnalyticsService $analyticsService)
    {
        $this->analyticsService = $analyticsService;
    }

    /**
     * POST /api/v1/analytics/track
     *
     * Track general analytics event
     *
     * @param TrackRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "event_type": "click",
     *   "event_name": "button_click",
     *   "event_data": {
     *     "button_id": "add-to-cart",
     *     "product_id": 1
     *   },
     *   "url": "https://example.com/products/laptop",
     *   "referrer": "https://example.com"
     * }
     */
    public function track(TrackRequest $request)
    {
        try {
            $success = $this->analyticsService->track($request->validated(), $request);
            
            if ($success) {
                return $this->success(null, 'Event tracked successfully');
            } else {
                return $this->error('Failed to track event', 'TRACKING_ERROR', null, 500);
            }
        } catch (\Exception $e) {
            Log::error('Analytics track error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to track event: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/analytics/page-view
     *
     * Track page view
     *
     * @param PageViewRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "page_type": "product",
     *   "page_id": 1,
     *   "page_slug": "laptop-pro-15",
     *   "page_url": "https://example.com/products/laptop-pro-15",
     *   "referrer": "https://example.com",
     *   "duration": 45
     * }
     */
    public function pageView(PageViewRequest $request)
    {
        try {
            $success = $this->analyticsService->trackPageView($request->validated(), $request);
            
            if ($success) {
                return $this->success(null, 'Page view tracked successfully');
            } else {
                return $this->error('Failed to track page view', 'TRACKING_ERROR', null, 500);
            }
        } catch (\Exception $e) {
            Log::error('Analytics pageView error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to track page view: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * POST /api/v1/analytics/event
     *
     * Track custom analytics event
     *
     * @param EventRequest $request
     * @return \Illuminate\Http\JsonResponse
     *
     * @requestExample {
     *   "event_category": "engagement",
     *   "event_action": "add_to_cart",
     *   "event_label": "Product ID: 1",
     *   "event_value": 1,
     *   "event_data": {
     *     "product_id": 1,
     *     "product_name": "Laptop",
     *     "price": 50000
     *   },
     *   "page_url": "https://example.com/products/laptop"
     * }
     */
    public function event(EventRequest $request)
    {
        try {
            $success = $this->analyticsService->trackEvent($request->validated(), $request);
            
            if ($success) {
                return $this->success(null, 'Event tracked successfully');
            } else {
                return $this->error('Failed to track event', 'TRACKING_ERROR', null, 500);
            }
        } catch (\Exception $e) {
            Log::error('Analytics event error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to track event: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }
}

