<?php

namespace App\Http\Controllers\Api;

use App\Models\GeneralInfo;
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

    /**
     * GET /api/v1/config/general-infos
     *
     * Get general information configuration
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function generalInfos()
    {
        try {
            $generalInfo = GeneralInfo::first();

            return $this->success(
                $generalInfo ?: $this->emptyGeneralInfoData(),
                'General information retrieved successfully'
            );
        } catch (\Exception $e) {
            Log::error('Config generalInfos error: ' . $e->getMessage() . PHP_EOL . $e->getTraceAsString());
            return $this->error('Failed to retrieve general information: ' . $e->getMessage(), 'SERVER_ERROR', null, 500);
        }
    }

    /**
     * Empty general info payload matching the general_infos table fields.
     */
    private function emptyGeneralInfoData(): array
    {
        return [
            'id' => null,
            'product_website_id' => null,
            'logo' => null,
            'logo_dark' => null,
            'fav_icon' => null,
            'logo_square' => null,
            'tab_title' => null,
            'company_name' => null,
            'website' => null,
            'short_description' => null,
            'description' => null,
            'contact' => null,
            'email' => null,
            'address' => null,
            'google_map_link' => null,
            'play_store_link' => null,
            'app_store_link' => null,
            'footer_copyright_text' => null,
            'payment_banner' => null,
            'primary_color' => null,
            'secondary_color' => null,
            'tertiary_color' => null,
            'title_color' => null,
            'paragraph_color' => null,
            'border_color' => null,
            'meta_title' => null,
            'meta_keywords' => null,
            'meta_description' => null,
            'meta_og_title' => null,
            'meta_og_image' => null,
            'meta_og_description' => null,
            'custom_css' => null,
            'custom_js' => null,
            'header_script' => null,
            'footer_script' => null,
            'facebook' => null,
            'instagram' => null,
            'twitter' => null,
            'linkedin' => null,
            'youtube' => null,
            'messenger' => null,
            'whatsapp' => null,
            'telegram' => null,
            'tiktok' => null,
            'pinterest' => null,
            'viber' => null,
            'google_analytic_status' => 0,
            'google_analytic_tracking_id' => null,
            'google_tag_manager_status' => 0,
            'google_tag_manager_id' => null,
            'fb_pixel_status' => 0,
            'fb_pixel_app_id' => null,
            'fb_test_event_code' => null,
            'messenger_chat_status' => 0,
            'fb_page_id' => null,
            'tawk_chat_status' => 0,
            'tawk_chat_link' => null,
            'crisp_chat_status' => 0,
            'crisp_website_id' => null,
            'guest_checkout' => 1,
            'about_us' => null,
            'created_at' => null,
            'updated_at' => null,
            'fb_pixel_api_key' => null,
            'is_global_free_shipping' => 0,
            'is_shipping_charge_by_area' => 0,
            'is_shipping_charge_by_weight' => 1,
            'inside_dhaka_shipping_charge' => '50.00',
            'outside_dhaka_shipping_charge' => '120.00',
            'is_show_zila' => 1,
            'is_show_upozilla' => 0,
            'is_show_thana' => 0,
            'is_show_post_office' => 0,
            'is_show_email' => 0,
            'is_show_store_pickup' => 0,
            'shipping_charge_note' => null,
            'banner_template' => 'v1',
            'product_card_template' => 'v1',
            'product_details_template' => 'v1',
            'featured_category_product' => 'v2',
            'blog_card_template' => 'v1',
            'header_template' => 'v1',
            'footer_template' => 'v1',
            'tiktok_pixel_status' => 0,
            'tiktok_pixel_id' => null,
            'tiktok_pixel_token' => null,
            'tiktok_pixel_secret' => null,
            'sms_provider' => 'bulksmsbd',
            'sms_api_key' => null,
            'sms_send_to_customer_for_pos' => 0,
            'sms_send_to_customer_for_ecommerce' => 0,
            'landing_page_version' => 'v1',
            'invoice_version' => 'v1',
            'support_time' => null,
        ];
    }
}

