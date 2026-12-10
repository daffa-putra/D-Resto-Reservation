<?php

namespace App\Http\Requests\Admin;

use App\Services\ReservationService;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_status' => ['required', 'string', 'in:'.implode(',', ReservationService::PAYMENT_STATUSES)],
            'payment_method' => ['nullable', 'string', 'in:'.implode(',', ReservationService::PAYMENT_METHODS)],
            'payment_reference' => ['nullable', 'string', 'max:100'],
        ];
    }
}
