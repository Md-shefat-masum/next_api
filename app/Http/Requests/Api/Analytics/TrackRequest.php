<?php

namespace App\Http\Requests\Api\Analytics;

use Illuminate\Foundation\Http\FormRequest;

class TrackRequest extends FormRequest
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
            'event_type' => 'nullable|string|max:50',
            'event_name' => 'nullable|string|max:255',
            'event_data' => 'nullable|array',
            'url' => 'nullable|url|max:500',
            'referrer' => 'nullable|url|max:500',
            'session_id' => 'nullable|string|max:255',
        ];
    }
}

