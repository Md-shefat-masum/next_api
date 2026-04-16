<?php

namespace App\Http\Requests\Api\PaymentMethod;

use Illuminate\Foundation\Http\FormRequest;

class StorePaymentMethodRequest extends FormRequest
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
        $currentYear = date('Y');
        $currentMonth = date('m');

        return [
            'card_type' => 'required|string|in:visa,mastercard,amex,discover,other',
            'card_number' => 'required|string|min:13|max:19',
            'card_holder_name' => 'required|string|max:255',
            'expiry_month' => 'required|integer|min:1|max:12',
            'expiry_year' => 'required|integer|min:' . $currentYear,
            'cvv' => 'required|string|min:3|max:4',
            'is_default' => 'sometimes|boolean',
            'billing_address_id' => 'nullable|integer|exists:billing_addresses,id',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'card_type.required' => 'Card type is required',
            'card_type.in' => 'Invalid card type',
            'card_number.required' => 'Card number is required',
            'card_number.min' => 'Card number must be at least 13 digits',
            'card_number.max' => 'Card number cannot exceed 19 digits',
            'card_holder_name.required' => 'Card holder name is required',
            'expiry_month.required' => 'Expiry month is required',
            'expiry_month.min' => 'Expiry month must be between 1 and 12',
            'expiry_month.max' => 'Expiry month must be between 1 and 12',
            'expiry_year.required' => 'Expiry year is required',
            'expiry_year.min' => 'Expiry year cannot be in the past',
            'cvv.required' => 'CVV is required',
            'cvv.min' => 'CVV must be at least 3 digits',
            'cvv.max' => 'CVV cannot exceed 4 digits',
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $expiryMonth = $this->input('expiry_month');
            $expiryYear = $this->input('expiry_year');
            $currentYear = (int) date('Y');
            $currentMonth = (int) date('m');

            // Check if expiry date is in the past
            if ($expiryYear == $currentYear && $expiryMonth < $currentMonth) {
                $validator->errors()->add('expiry_month', 'Card expiry date cannot be in the past');
            }
        });
    }
}

