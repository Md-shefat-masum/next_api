<?php

namespace App\Http\Requests\Api\Order;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // User must be authenticated (handled by middleware)
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Line items
            'items'                           => 'required|array|min:1',
            'items.*.product_id'              => 'required|integer|exists:products,id',
            'items.*.variant_combination_id'  => 'nullable|integer',
            'items.*.quantity'                => 'required|integer|min:1',
            'items.*.unit_price'              => 'required|numeric|min:0',
            'items.*.discount_price'          => 'nullable|numeric|min:0',
            'items.*.total_price'             => 'required|numeric|min:0',

            // Delivery
            'delivery_method' => 'required|string',
            'outlet_id'       => 'nullable|integer|exists:outlets,id',

            // Payment
            'payment_method'  => 'required|string',

            // Shipping address
            'shipping_name'        => 'nullable|string|max:255',
            'shipping_phone'       => 'nullable|string|max:20',
            'shipping_email'       => 'nullable|email|max:255',
            'shipping_address'     => 'nullable|string|max:500',
            'shipping_city'        => 'nullable|string|max:100',
            'shipping_postal_code' => 'nullable|string|max:20',

            // Financials
            'sub_total'    => 'required|numeric|min:0',
            'discount'     => 'nullable|numeric|min:0',
            'delivery_fee' => 'nullable|numeric|min:0',
            'total'        => 'required|numeric|min:0',
            'coupon_code'  => 'nullable|string|max:50',

            // Extras
            'order_note'  => 'nullable|string|max:1000',
            'order_from'  => 'nullable|string|max:30',
            'address_id'  => 'nullable|integer',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'items.required' => 'At least one item is required',
            'items.*.product_id.required' => 'Product ID is required for each item',
            'items.*.product_id.exists' => 'Product does not exist',
            'items.*.quantity.required' => 'Quantity is required for each item',
            'items.*.quantity.min' => 'Quantity must be at least 1',
            'delivery_method.required' => 'Delivery method is required',
            'payment_method.required' => 'Payment method is required',
            'shipping_name.required_if' => 'Shipping name is required for home delivery',
            'shipping_address.required_if' => 'Shipping address is required for home delivery',
        ];
    }
}

