<?php

namespace App\Http\Requests\Reservation;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class StepOneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $cfg = config('dresto.reservation');
        $maxDate = Carbon::now($cfg['timezone'])->addDays($cfg['max_advance_days'])->format('Y-m-d');

        return [
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.$maxDate],
            'start_time' => ['required', 'date_format:H:i'],
            'duration' => ['required', 'integer', 'in:'.implode(',', $cfg['durations'])],
            'guests' => ['required', 'integer', 'min:'.$cfg['min_guests'], 'max:'.$cfg['max_guests']],
            'group_requested' => ['sometimes', 'boolean'],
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

            if ($start->lt(Carbon::now($tz))) {
                $validator->errors()->add('start_time', 'Reservations cannot be made in the past.');

                return;
            }

            if ($start->lt($open) || $end->gt($close)) {
                $validator->errors()->add(
                    'start_time',
                    'Reservations must be within operating hours ('.$cfg['open_time'].'–'.$cfg['close_time'].'), including duration.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'date.after_or_equal' => 'Please choose today or a future date.',
            'duration.in' => 'Please choose a valid duration.',
        ];
    }
}
