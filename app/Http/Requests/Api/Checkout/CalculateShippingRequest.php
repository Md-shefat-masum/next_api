<?php

namespace App\Http\Requests\Api\Checkout;

use Illuminate\Foundation\Http\FormRequest;

class CalculateShippingRequest extends FormRequest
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
            'delivery_method' => 'required|string|in:home_delivery,store_pickup',
            'subtotal' => 'required|numeric|min:0',
            'shipping_city' => 'nullable|string|max:100',
        ];
    }
}

