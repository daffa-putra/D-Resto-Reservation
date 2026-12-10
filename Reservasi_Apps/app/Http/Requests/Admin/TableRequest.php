<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $table = $this->route('table');

        return [
            'table_number' => ['required', 'string', 'max:20', Rule::unique('restaurant_tables', 'table_number')->ignore($table?->id)],
            'area_id' => ['required', 'integer', 'exists:areas,id'],
            'capacity' => ['required', 'integer', 'min:1', 'max:50'],
            'shape' => ['required', 'string', 'in:square,round'],
            'x_pos' => ['required', 'integer', 'min:0', 'max:1200'],
            'y_pos' => ['required', 'integer', 'min:0', 'max:800'],
            'orientation' => ['nullable', 'string', 'max:20'],
            'operational_status' => ['required', 'string', 'in:available,maintenance'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
