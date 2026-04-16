<?php

namespace App\Http\Requests\Api\Analytics;

use Illuminate\Foundation\Http\FormRequest;

class EventRequest extends FormRequest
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
            'event_category' => 'required|string|max:100',
            'event_action' => 'required|string|max:100',
            'event_label' => 'nullable|string|max:255',
            'event_value' => 'nullable|numeric',
            'event_data' => 'nullable|array',
            'page_url' => 'nullable|url|max:500',
            'session_id' => 'nullable|string|max:255',
        ];
    }
}

