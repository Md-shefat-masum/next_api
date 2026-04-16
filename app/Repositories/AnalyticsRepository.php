<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AnalyticsRepository
{
    /**
     * Track general analytics event
     */
    public function track(array $data): bool
    {
        try {
            // Check if analytics table exists
            if (DB::getSchemaBuilder()->hasTable('analytics')) {
                DB::table('analytics')->insert([
                    'user_id' => $data['user_id'] ?? null,
                    'session_id' => $data['session_id'] ?? null,
                    'event_type' => $data['event_type'] ?? 'track',
                    'event_name' => $data['event_name'] ?? null,
                    'event_data' => json_encode($data['event_data'] ?? []),
                    'url' => $data['url'] ?? null,
                    'referrer' => $data['referrer'] ?? null,
                    'user_agent' => $data['user_agent'] ?? null,
                    'ip_address' => $data['ip_address'] ?? null,
                    'created_at' => now(),
                ]);
            } else {
                // Log to file if table doesn't exist
                Log::info('Analytics Track', $data);
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Analytics track error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Track page view
     */
    public function trackPageView(array $data): bool
    {
        try {
            // Check if page_views table exists
            if (DB::getSchemaBuilder()->hasTable('page_views')) {
                DB::table('page_views')->insert([
                    'user_id' => $data['user_id'] ?? null,
                    'session_id' => $data['session_id'] ?? null,
                    'page_type' => $data['page_type'] ?? null,
                    'page_id' => $data['page_id'] ?? null,
                    'page_slug' => $data['page_slug'] ?? null,
                    'page_url' => $data['page_url'] ?? null,
                    'referrer' => $data['referrer'] ?? null,
                    'user_agent' => $data['user_agent'] ?? null,
                    'ip_address' => $data['ip_address'] ?? null,
                    'duration' => $data['duration'] ?? null,
                    'created_at' => now(),
                ]);
            } else {
                // Log to file if table doesn't exist
                Log::info('Analytics Page View', $data);
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Analytics page view error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Track custom event
     */
    public function trackEvent(array $data): bool
    {
        try {
            // Check if events table exists
            if (DB::getSchemaBuilder()->hasTable('analytics_events')) {
                DB::table('analytics_events')->insert([
                    'user_id' => $data['user_id'] ?? null,
                    'session_id' => $data['session_id'] ?? null,
                    'event_category' => $data['event_category'] ?? null,
                    'event_action' => $data['event_action'] ?? null,
                    'event_label' => $data['event_label'] ?? null,
                    'event_value' => $data['event_value'] ?? null,
                    'event_data' => json_encode($data['event_data'] ?? []),
                    'page_url' => $data['page_url'] ?? null,
                    'user_agent' => $data['user_agent'] ?? null,
                    'ip_address' => $data['ip_address'] ?? null,
                    'created_at' => now(),
                ]);
            } else {
                // Log to file if table doesn't exist
                Log::info('Analytics Event', $data);
            }
            
            return true;
        } catch (\Exception $e) {
            Log::error('Analytics event error: ' . $e->getMessage());
            return false;
        }
    }
}

