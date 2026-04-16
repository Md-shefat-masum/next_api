<?php

namespace App\Services;

use App\Repositories\AnalyticsRepository;
use Illuminate\Http\Request;

class AnalyticsService
{
    protected $analyticsRepository;

    public function __construct(AnalyticsRepository $analyticsRepository)
    {
        $this->analyticsRepository = $analyticsRepository;
    }

    /**
     * Track general analytics event
     */
    public function track(array $data, ?Request $request = null): bool
    {
        // Enrich data with request information
        if ($request) {
            $data['ip_address'] = $data['ip_address'] ?? $request->ip();
            $data['user_agent'] = $data['user_agent'] ?? $request->userAgent();
            $data['referrer'] = $data['referrer'] ?? $request->header('referer');
            $data['url'] = $data['url'] ?? $request->fullUrl();
        }

        // Add user ID if authenticated
        if (auth()->check()) {
            $data['user_id'] = auth()->id();
        }

        // Generate session ID if not provided
        if (empty($data['session_id'])) {
            $data['session_id'] = session()->getId() ?? uniqid('session_', true);
        }

        return $this->analyticsRepository->track($data);
    }

    /**
     * Track page view
     */
    public function trackPageView(array $data, ?Request $request = null): bool
    {
        // Enrich data with request information
        if ($request) {
            $data['ip_address'] = $data['ip_address'] ?? $request->ip();
            $data['user_agent'] = $data['user_agent'] ?? $request->userAgent();
            $data['referrer'] = $data['referrer'] ?? $request->header('referer');
            $data['page_url'] = $data['page_url'] ?? $request->fullUrl();
        }

        // Add user ID if authenticated
        if (auth()->check()) {
            $data['user_id'] = auth()->id();
        }

        // Generate session ID if not provided
        if (empty($data['session_id'])) {
            $data['session_id'] = session()->getId() ?? uniqid('session_', true);
        }

        return $this->analyticsRepository->trackPageView($data);
    }

    /**
     * Track custom event
     */
    public function trackEvent(array $data, ?Request $request = null): bool
    {
        // Enrich data with request information
        if ($request) {
            $data['ip_address'] = $data['ip_address'] ?? $request->ip();
            $data['user_agent'] = $data['user_agent'] ?? $request->userAgent();
            $data['page_url'] = $data['page_url'] ?? $request->fullUrl();
        }

        // Add user ID if authenticated
        if (auth()->check()) {
            $data['user_id'] = auth()->id();
        }

        // Generate session ID if not provided
        if (empty($data['session_id'])) {
            $data['session_id'] = session()->getId() ?? uniqid('session_', true);
        }

        return $this->analyticsRepository->trackEvent($data);
    }
}

