<?php

namespace App\Http\Requests\Reservation;

use App\Services\ReservationService;
use Illuminate\Foundation\Http\FormRequest;

class ConfirmRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment_method' => ['required', 'string', 'in:'.implode(',', ReservationService::PAYMENT_METHODS)],
            'idempotency_key' => ['required', 'string', 'max:64'],
        ];
    }
}
