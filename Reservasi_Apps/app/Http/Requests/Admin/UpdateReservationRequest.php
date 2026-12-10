<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class UpdateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $cfg = config('dresto.reservation');

        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'in:'.implode(',', $cfg['durations'])],
            'guests' => ['required', 'integer', 'min:'.$cfg['min_guests'], 'max:'.$cfg['max_guests']],
            'table_id' => ['required', 'integer', 'exists:restaurant_tables,id'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:25', 'regex:/^[+\d][\d\s\-()]{5,23}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'special_request' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            $cfg = config('dresto.reservation');
            $tz = $cfg['timezone'];
            $start = Carbon::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('start_time'), $tz);
            $end = $start->copy()->addMinutes((int) $this->input('duration'));
            $open = Carbon::createFromFormat('Y-m-d H:i', $this->input('date').' '.$cfg['open_time'], $tz);
            $close = Carbon::createFromFormat('Y-m-d H:i', $this->input('date').' '.$cfg['close_time'], $tz);

            if ($start->lt($open) || $end->gt($close)) {
                $validator->errors()->add('start_time', 'Slot must stay within operating hours ('.$cfg['open_time'].'–'.$cfg['close_time'].').');
            }
        });
    }
}
