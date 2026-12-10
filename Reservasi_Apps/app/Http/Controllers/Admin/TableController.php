<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TableRequest;
use App\Models\Area;
use App\Models\RestaurantTable;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TableController extends Controller
{
    public function index(): View
    {
        return view('admin.tables.index', [
            'tables' => RestaurantTable::with('area')->withCount('reservations')->orderBy('table_number')->paginate(15),
        ]);
    }

    public function show(RestaurantTable $table): View
    {
        $table->load('area');
        $now = Carbon::now(config('dresto.reservation.timezone'));

        return view('admin.tables.show', [
            'table' => $table,
            'upcoming' => $table->reservations()
                ->whereIn('reservation_status', ['pending', 'confirmed'])
                ->where('end_at', '>', $now)
                ->orderBy('start_at')->take(20)->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.tables.form', [
            'table' => new RestaurantTable(['capacity' => 4, 'shape' => 'square', 'operational_status' => 'available', 'is_active' => true, 'x_pos' => 100, 'y_pos' => 100]),
            'areas' => Area::orderBy('display_order')->get(),
        ]);
    }

    public function store(TableRequest $request): RedirectResponse
    {
        $table = RestaurantTable::create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.tables.index')->with('success', "Table {$table->table_number} created.");
    }

    public function edit(RestaurantTable $table): View
    {
        return view('admin.tables.form', [
            'table' => $table,
            'areas' => Area::orderBy('display_order')->get(),
        ]);
    }

    public function update(TableRequest $request, RestaurantTable $table): RedirectResponse
    {
        $data = $request->validated() + ['is_active' => $request->boolean('is_active')];

        if ($problem = $this->safetyProblem($table, $data)) {
            return back()->withInput()->withErrors(['table' => $problem]);
        }

        $table->update($data);

        return redirect()->route('admin.tables.index')->with('success', "Table {$table->table_number} updated.");
    }

    public function destroy(RestaurantTable $table): RedirectResponse
    {
        if ($table->reservations()->exists()) {
            return back()->withErrors(['table' => "Cannot delete table {$table->table_number}: booking history references it. Deactivate or set maintenance instead."]);
        }

        $table->delete();

        return redirect()->route('admin.tables.index')->with('success', 'Table deleted.');
    }

    /**
     * Returns a human-readable blocker, or null when the change is safe.
     */
    protected function safetyProblem(RestaurantTable $table, array $data): ?string
    {
        $future = $this->futureBlocking($table);

        if (! $future->isEmpty()) {
            $n = $future->count();
            if (! $data['is_active']) {
                return "Table {$table->table_number} has {$n} upcoming booking(s); rebook or cancel them before deactivating.";
            }
            if ($data['operational_status'] === 'maintenance' && $table->operational_status !== 'maintenance') {
                return "Table {$table->table_number} has {$n} upcoming booking(s); rebook or cancel them before maintenance.";
            }
            if ($data['capacity'] < $table->capacity) {
                $tooBig = $future->firstWhere(fn ($r) => $r->guest_count > $data['capacity']);
                if ($tooBig) {
                    return "Table {$table->table_number} has an upcoming booking for {$tooBig->guest_count} guests ({$tooBig->reservation_code}); capacity cannot drop below that.";
                }
            }
        }

        return null;
    }

    protected function futureBlocking(RestaurantTable $table)
    {
        return $table->reservations()
            ->whereIn('reservation_status', ['pending', 'confirmed'])
            ->where('end_at', '>', Carbon::now(config('dresto.reservation.timezone')))
            ->orderBy('start_at')->get();
    }
}
