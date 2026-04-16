<?php

namespace App\Http\Requests\Api\Analytics;

use Illuminate\Foundation\Http\FormRequest;

class PageViewRequest extends FormRequest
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
            'page_type' => 'nullable|string|max:50',
            'page_id' => 'nullable|integer',
            'page_slug' => 'nullable|string|max:255',
            'page_url' => 'nullable|url|max:500',
            'referrer' => 'nullable|url|max:500',
            'duration' => 'nullable|integer|min:0',
            'session_id' => 'nullable|string|max:255',
        ];
    }
}

