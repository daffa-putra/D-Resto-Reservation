<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RestaurantTable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FloorPlanController extends Controller
{
    public const CANVAS_W = 1200;

    public const CANVAS_H = 800;

    public function edit(): View
    {
        $tables = RestaurantTable::with('area')->orderBy('id')->get();

        return view('admin.floor-plan.edit', [
            'tables' => $tables,
            'tablesJson' => $tables->map(fn ($t) => [
                'id' => $t->id, 'number' => $t->table_number, 'capacity' => $t->capacity,
                'shape' => $t->shape, 'area' => $t->area->name ?? '', 'x' => $t->x_pos, 'y' => $t->y_pos,
            ])->values()->toJson(),
            'canvasW' => self::CANVAS_W,
            'canvasH' => self::CANVAS_H,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tables' => ['required', 'array', 'min:1'],
            'tables.*.id' => ['required', 'integer', 'exists:restaurant_tables,id'],
            'tables.*.x' => ['required', 'integer', 'min:0', 'max:'.self::CANVAS_W],
            'tables.*.y' => ['required', 'integer', 'min:0', 'max:'.self::CANVAS_H],
            'tables.*.shape' => ['sometimes', 'string', 'in:square,round'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['tables'] as $row) {
                RestaurantTable::where('id', $row['id'])->update([
                    'x_pos' => $row['x'],
                    'y_pos' => $row['y'],
                    'shape' => $row['shape'] ?? 'square',
                ]);
            }
        });

        return response()->json(['ok' => true, 'updated' => count($data['tables'])]);
    }
}
