<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ConfigService
{
    /**
     * Get all configuration
     */
    public function getAll(): array
    {
        $cacheKey = 'config_all';

        return Cache::remember($cacheKey, 3600, function () {
            return [
                'currency' => $this->getCurrency(),
                'shipping_zones' => $this->getShippingZones(),
                'payment_methods' => $this->getPaymentMethods(),
                'features' => $this->getFeatures(),
                'app' => [
                    'name' => config('app.name', 'BME Commerce'),
                    'version' => '1.0.0',
                    'timezone' => config('app.timezone', 'Asia/Dhaka'),
                ],
            ];
        });
    }

    /**
     * Get currency configuration
     */
    public function getCurrency(): array
    {
        $cacheKey = 'config_currency';

        return Cache::remember($cacheKey, 3600, function () {
            // Default currency settings
            // Can be extended to read from database or config file
            return [
                'code' => 'BDT',
                'symbol' => '৳',
                'name' => 'Bangladeshi Taka',
                'position' => 'before', // before or after
                'decimal_places' => 2,
                'thousand_separator' => ',',
                'decimal_separator' => '.',
            ];
        });
    }

    /**
     * Get shipping zones
     */
    public function getShippingZones(): array
    {
        $cacheKey = 'config_shipping_zones';

        return Cache::remember($cacheKey, 3600, function () {
            $zones = [];

            try {
                // Get divisions (if table exists)
                if (DB::getSchemaBuilder()->hasTable('divisions')) {
                    $divisions = DB::table('divisions')
                        ->select('id', 'name', 'bn_name', 'url')
                        ->get();

                    foreach ($divisions as $division) {
                        // Get districts for this division
                        $districts = [];
                        if (DB::getSchemaBuilder()->hasTable('districts')) {
                            $districts = DB::table('districts')
                                ->where('division_id', $division->id)
                                ->select('id', 'name', 'bn_name', 'delivery_charge', 'lat', 'lon')
                                ->get()
                                ->map(function ($district) {
                                    return [
                                        'id' => $district->id,
                                        'name' => $district->name,
                                        'bn_name' => $district->bn_name,
                                        'delivery_charge' => (float) ($district->delivery_charge ?? 100),
                                        'coordinates' => [
                                            'lat' => $district->lat,
                                            'lon' => $district->lon,
                                        ],
                                    ];
                                })
                                ->toArray();
                        }

                        $zones[] = [
                            'id' => $division->id,
                            'name' => $division->name,
                            'bn_name' => $division->bn_name,
                            'type' => 'division',
                            'districts' => $districts,
                        ];
                    }
                } else {
                    // Default zones if table doesn't exist
                    $zones = [
                        [
                            'id' => 1,
                            'name' => 'Dhaka',
                            'bn_name' => 'ঢাকা',
                            'type' => 'division',
                            'delivery_charge' => 100,
                            'districts' => [],
                        ],
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('Shipping zones error: ' . $e->getMessage());
                // Return default
                $zones = [
                    [
                        'id' => 1,
                        'name' => 'Dhaka',
                        'bn_name' => 'ঢাকা',
                        'type' => 'division',
                        'delivery_charge' => 100,
                        'districts' => [],
                    ],
                ];
            }

            return $zones;
        });
    }

    /**
     * Get payment methods
     */
    public function getPaymentMethods(): array
    {
        $cacheKey = 'config_payment_methods';

        return Cache::remember($cacheKey, 3600, function () {
            $methods = [];

            try {
                // Get payment gateways from database (if table exists)
                if (DB::getSchemaBuilder()->hasTable('payment_gateways')) {
                    $gateways = DB::table('payment_gateways')
                        ->where('status', 1)
                        ->select('id', 'provider_name', 'live')
                        ->get();

                    foreach ($gateways as $gateway) {
                        $providerName = strtolower($gateway->provider_name);
                        
                        // Map provider names to payment method codes
                        $methodCode = $this->mapProviderToMethodCode($providerName);
                        
                        if ($methodCode) {
                            $methods[] = [
                                'id' => $gateway->id,
                                'code' => $methodCode,
                                'name' => $this->getMethodName($methodCode),
                                'provider' => $gateway->provider_name,
                                'live' => (bool) $gateway->live,
                            ];
                        }
                    }
                }

                // If no gateways found, return default methods
                if (empty($methods)) {
                    $methods = [
                        [
                            'id' => 1,
                            'code' => 'cod',
                            'name' => 'Cash on Delivery',
                            'provider' => null,
                            'live' => true,
                        ],
                        [
                            'id' => 2,
                            'code' => 'bkash',
                            'name' => 'bKash',
                            'provider' => null,
                            'live' => true,
                        ],
                        [
                            'id' => 3,
                            'code' => 'nagad',
                            'name' => 'Nagad',
                            'provider' => null,
                            'live' => true,
                        ],
                        [
                            'id' => 4,
                            'code' => 'card',
                            'name' => 'Card Payment',
                            'provider' => null,
                            'live' => true,
                        ],
                    ];
                }
            } catch (\Exception $e) {
                \Log::warning('Payment methods error: ' . $e->getMessage());
                // Return default methods
                $methods = [
                    [
                        'id' => 1,
                        'code' => 'cod',
                        'name' => 'Cash on Delivery',
                        'provider' => null,
                        'live' => true,
                    ],
                ];
            }

            return $methods;
        });
    }

    /**
     * Get feature flags
     */
    public function getFeatures(): array
    {
        $cacheKey = 'config_features';

        return Cache::remember($cacheKey, 3600, function () {
            // Default feature flags
            // Can be extended to read from database or config file
            return [
                'wishlist' => true,
                'compare' => true,
                'reviews' => true,
                'notifications' => true,
                'coupons' => true,
                'reward_points' => false,
                'multi_vendor' => false,
                'subscription' => false,
                'live_chat' => false,
                'guest_checkout' => true,
                'social_login' => false,
            ];
        });
    }

    /**
     * Map provider name to method code
     */
    protected function mapProviderToMethodCode(string $providerName): ?string
    {
        $mapping = [
            'ssl_commerz' => 'card',
            'stripe' => 'card',
            'bkash' => 'bkash',
            'nagad' => 'nagad',
            'amar_pay' => 'card',
        ];

        return $mapping[$providerName] ?? null;
    }

    /**
     * Get method display name
     */
    protected function getMethodName(string $code): string
    {
        $names = [
            'cod' => 'Cash on Delivery',
            'bkash' => 'bKash',
            'nagad' => 'Nagad',
            'card' => 'Card Payment',
        ];

        return $names[$code] ?? ucfirst($code);
    }
}

