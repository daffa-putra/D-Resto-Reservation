<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class StepThreeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['nullable', 'array'],
            'items.*' => ['integer', 'min:0', 'max:100'],
            'extra_mode' => ['nullable', 'in:same,custom'],
            'extra_items' => ['nullable', 'array'],
            'extra_items.*' => ['integer', 'min:0', 'max:100'],
        ];
    }
}
