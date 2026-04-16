<?php

namespace App\Helpers;

use App\Models\Product;
use App\Models\ProductVariantCombination;

class ProductPricingHelper
{
    /**
     * Get effective price for a product (considering variants)
     * 
     * @param Product $product
     * @param ProductVariantCombination|null $variant
     * @return array ['price' => float, 'discount_price' => float|null, 'final_price' => float]
     */
    public static function getEffectivePrice(Product $product, ?ProductVariantCombination $variant = null): array
    {
        // If variant is provided and has specific price
        if ($variant && $variant->price !== null) {
            $discountPrice = $variant->discount_price ?? null;
            return [
                'price' => (float) $variant->price,
                'discount_price' => $discountPrice ? (float) $discountPrice : null,
                'final_price' => $discountPrice ? (float) $discountPrice : (float) $variant->price,
            ];
        }
        
        // If variant has additional_price (added to base)
        if ($variant && isset($variant->additional_price) && $variant->additional_price > 0) {
            $basePrice = ($product->price ?? 0) + $variant->additional_price;
            $discountPrice = $product->discount_price 
                ? ($product->discount_price + $variant->additional_price) 
                : null;
            
            return [
                'price' => (float) $basePrice,
                'discount_price' => $discountPrice ? (float) $discountPrice : null,
                'final_price' => $discountPrice ? (float) $discountPrice : (float) $basePrice,
            ];
        }
        
        // Single pricing (no variant or variant uses base price)
        return [
            'price' => (float) ($product->price ?? 0),
            'discount_price' => $product->discount_price ? (float) $product->discount_price : null,
            'final_price' => $product->discount_price ? (float) $product->discount_price : (float) ($product->price ?? 0),
        ];
    }
    
    /**
     * Get price range for product (min/max from variants)
     */
    public static function getPriceRange(Product $product): array
    {
        if (!$product->has_variant) {
            $finalPrice = $product->discount_price ?? $product->price ?? 0;
            return [
                'min' => (float) $finalPrice,
                'max' => (float) $finalPrice,
            ];
        }
        
        $variants = $product->variantCombinations()
            ->where('status', 1)
            ->get();
        
        $prices = [];
        
        // Add base price
        $basePrice = $product->discount_price ?? $product->price ?? 0;
        $prices[] = (float) $basePrice;
        
        // Add variant prices
        foreach ($variants as $variant) {
            $effectivePrice = self::getEffectivePrice($product, $variant);
            $prices[] = $effectivePrice['final_price'];
        }
        
        return [
            'min' => !empty($prices) ? min($prices) : (float) $basePrice,
            'max' => !empty($prices) ? max($prices) : (float) $basePrice,
        ];
    }
    
    /**
     * Format product pricing for API response
     */
    public static function formatPricing(Product $product, ?ProductVariantCombination $variant = null): array
    {
        $effectivePrice = self::getEffectivePrice($product, $variant);
        $priceRange = self::getPriceRange($product);
        
        return [
            'price' => $effectivePrice['price'],
            'discount_price' => $effectivePrice['discount_price'],
            'final_price' => $effectivePrice['final_price'],
            'has_discount' => $effectivePrice['discount_price'] !== null,
            'price_range' => $priceRange,
            'has_variant' => $product->has_variant == 1,
        ];
    }
}

