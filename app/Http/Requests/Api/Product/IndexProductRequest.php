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
            'search' => 'sometimes|string|max:255',
            'category_id' => 'sometimes|nullable|integer|exists:categories,id',
            'subcategory_id' => 'sometimes|nullable|integer|exists:subcategories,id',
            'childcategory_id' => 'sometimes|nullable|integer|exists:child_categories,id',
            'brand_id' => 'sometimes|nullable|integer|exists:brands,id',
            'min_price' => 'sometimes|nullable|numeric|min:0',
            'max_price' => 'sometimes|nullable|numeric|min:0',
            'sort_by' => 'sometimes|string|in:created_at,price,name,popularity',
            'sort_order' => 'sometimes|string|in:asc,desc',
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
        // Convert query string booleans to actual booleans
        $this->merge([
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

