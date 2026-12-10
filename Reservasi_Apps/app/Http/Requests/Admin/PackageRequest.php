<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $package = $this->route('package');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('packages', 'name')->ignore($package?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'min_guests' => ['required', 'integer', 'min:1', 'max:100'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:100', 'gte:min_guests'],
            'pricing_policy' => ['sometimes', 'string', Rule::in(\App\Models\Package::PRICING_POLICIES)],
            'extra_guest_price' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'setup_fee' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'inclusions' => ['nullable', 'string', 'max:1000'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'remove_cover' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
