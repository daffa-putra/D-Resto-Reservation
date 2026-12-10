<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class StepTwoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'skip_package' => ['nullable', 'boolean'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['integer', 'min:1'],
            'extra_confirm' => ['nullable', 'boolean'],
        ];
    }
}
