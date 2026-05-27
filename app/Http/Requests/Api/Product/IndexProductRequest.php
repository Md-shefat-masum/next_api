<?php

namespace App\Http\Requests\Api\Product;

use Illuminate\Foundation\Http\FormRequest;

class IndexProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Public endpoint
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'page' => 'sometimes|integer|min:1',
            'per_page' => 'sometimes|integer|min:1|max:100',
            'limit' => 'sometimes|integer|min:1|max:100',
            'q' => 'sometimes|nullable|string|max:255',
            'search' => 'sometimes|nullable|string|max:255',
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
            'subcategory_id' => 'sometimes|nullable|integer|exists:subcategories,id',
            'childcategory_id' => 'sometimes|nullable|integer|exists:child_categories,id',
            'brand_id' => 'sometimes|nullable|integer|exists:brands,id',
            'brands' => 'sometimes|array',
            'brands.*' => 'integer|exists:brands,id',
            'variants' => 'sometimes|array',
            'variants.*' => 'string',
            'price_min' => 'sometimes|nullable|numeric|min:0',
            'price_max' => 'sometimes|nullable|numeric|min:0',
            'stock_availability' => 'sometimes|nullable|string|in:in_stock,pre_stock,upcoming',
            'sort' => 'sometimes|nullable|string|in:price_low_to_high,price_high_to_low',
            'min_price' => 'sometimes|nullable|numeric|min:0',
            'max_price' => 'sometimes|nullable|numeric|min:0',
            'sort_by' => 'sometimes|nullable|string|in:created_at,price,name,popularity',
            'sort_order' => 'sometimes|nullable|string|in:asc,desc',
            'has_variant' => 'sometimes|nullable|boolean',
            'in_stock' => 'sometimes|nullable|boolean',
            'special_offer' => 'sometimes|nullable|boolean',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $brands = $this->query('brands', []);
        if (!is_array($brands) && $brands !== null && $brands !== '') {
            $brands = explode(',', (string) $brands);
        }

        $variants = $this->query('variants', []);
        if (!is_array($variants) && $variants !== null && $variants !== '') {
            $variants = explode(',', (string) $variants);
        }

        $sort = $this->query('sort');
        $sortBy = $this->query('sort_by');
        $sortOrder = $this->query('sort_order');
        if ($sort === 'price_low_to_high') {
            $sortBy = 'price';
            $sortOrder = 'asc';
        } elseif ($sort === 'price_high_to_low') {
            $sortBy = 'price';
            $sortOrder = 'desc';
        }

        // Convert query string booleans to actual booleans
        $this->merge([
            'per_page' => $this->query('limit', $this->query('per_page')),
            'search' => $this->query('q', $this->query('search')),
            'min_price' => $this->query('price_min', $this->query('min_price')),
            'max_price' => $this->query('price_max', $this->query('max_price')),
            'brands' => array_values(array_filter((array) $brands, fn ($value) => $value !== '')),
            'variants' => array_values(array_filter((array) $variants, fn ($value) => $value !== '')),
            'sort_by' => $sortBy,
            'sort_order' => $sortOrder,
            'has_variant' => $this->has('has_variant') ? filter_var($this->has_variant, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
            'in_stock' => $this->has('in_stock') ? filter_var($this->in_stock, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
            'special_offer' => $this->has('special_offer') ? filter_var($this->special_offer, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
        ]);
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'page.integer' => 'Page must be an integer',
            'page.min' => 'Page must be at least 1',
            'per_page.integer' => 'Per page must be an integer',
            'per_page.min' => 'Per page must be at least 1',
            'per_page.max' => 'Per page cannot exceed 100',
            'max_price.gte' => 'Max price must be greater than or equal to min price',
            'sort_by.in' => 'Sort by must be one of: created_at, price, name, popularity',
            'sort_order.in' => 'Sort order must be either asc or desc',
        ];
    }
}

