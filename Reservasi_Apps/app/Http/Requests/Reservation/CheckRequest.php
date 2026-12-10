<?php

namespace App\Http\Requests\Reservation;

use Illuminate\Foundation\Http\FormRequest;

class CheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'size:8'],
            'phone' => ['required', 'string', 'max:25'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.size' => 'Reservation codes are 8 characters.',
        ];
    }
}
