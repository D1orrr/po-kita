<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentProofRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proof.required' => __('Choose a photo, screenshot, or PDF of your transfer.'),
            'proof.mimes' => __('Upload a JPG, PNG, or WebP image, or a PDF.'),
            'proof.max' => __('The file is larger than 2 MB.'),
            // PHP itself drops a file over its own limit, often 2 MB, before the size rule sees it.
            'proof.uploaded' => __('The file did not arrive. Check that it is smaller than 2 MB, then try again.'),
        ];
    }
}
