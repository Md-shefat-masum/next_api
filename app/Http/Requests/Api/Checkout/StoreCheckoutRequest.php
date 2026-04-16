<?php

namespace App\Http\Requests\Api\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class StoreCheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Public endpoint (guest checkout allowed)
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $rules = [
            'delivery_method' => 'required|string|in:home_delivery,store_pickup',
            'payment_method' => 'required|integer|in:1,2,3,4',
            'coupon_code' => 'nullable|string|max:255',
            'order_note' => 'nullable|string|max:1000',
            'delivery_fee' => 'nullable|numeric|min:0',
            'vat' => 'nullable|numeric|min:0',
            'tax' => 'nullable|numeric|min:0',
            'trx_id' => 'nullable|string|max:255',
            'estimated_dd' => 'nullable|date',
        ];

        // If home delivery, require shipping address
        if ($this->input('delivery_method') === 'home_delivery') {
            $rules['shipping_name'] = 'required|string|max:255';
            $rules['shipping_phone'] = 'required|string|max:20';
            $rules['shipping_email'] = 'nullable|email|max:255';
            $rules['shipping_address'] = 'required|string|max:500';
            $rules['shipping_city'] = 'nullable|string|max:100';
            $rules['shipping_postal_code'] = 'nullable|string|max:20';
        }

        return $rules;
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'delivery_method.required' => 'Delivery method is required',
            'delivery_method.in' => 'Delivery method must be home_delivery or store_pickup',
            'payment_method.required' => 'Payment method is required',
            'payment_method.in' => 'Invalid payment method',
            'shipping_name.required' => 'Shipping name is required for home delivery',
            'shipping_phone.required' => 'Shipping phone is required for home delivery',
            'shipping_address.required' => 'Shipping address is required for home delivery',
        ];
    }
}

