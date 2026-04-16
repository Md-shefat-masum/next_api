<?php

namespace App\Http\Requests\Api\Upload;

use Illuminate\Foundation\Http\FormRequest;

class UploadImageRequest extends FormRequest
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
            'image' => 'required|image|mimes:jpeg,png,jpg,gif,webp,svg|max:10240', // 10MB max
            'max_width' => 'nullable|integer|min:1|max:5000',
            'max_height' => 'nullable|integer|min:1|max:5000',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'image.required' => 'Image file is required',
            'image.image' => 'File must be an image',
            'image.mimes' => 'Image must be one of: JPEG, PNG, JPG, GIF, WebP, SVG',
            'image.max' => 'Image size cannot exceed 10MB',
            'max_width.integer' => 'Max width must be a number',
            'max_width.min' => 'Max width must be at least 1',
            'max_width.max' => 'Max width cannot exceed 5000',
            'max_height.integer' => 'Max height must be a number',
            'max_height.min' => 'Max height must be at least 1',
            'max_height.max' => 'Max height cannot exceed 5000',
        ];
    }
}

