<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AreaRequest;
use App\Models\Area;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AreaController extends Controller
{
    public function index(): View
    {
        return view('admin.areas.index', [
            'areas' => Area::withCount(['tables', 'tables as active_tables_count' => fn ($q) => $q->where('is_active', true)])
                ->orderBy('display_order')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.areas.form', ['area' => new Area(['display_order' => 0, 'is_active' => true])]);
    }

    public function store(AreaRequest $request): RedirectResponse
    {
        $data = $this->extractData($request);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('areas', 'public');
        }

        $area = Area::create($data);

        return redirect()->route('admin.areas.index')->with('success', "Area {$area->name} created.");
    }

    public function edit(Area $area): View
    {
        return view('admin.areas.form', ['area' => $area]);
    }

    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        $data = $this->extractData($request);

        if (! $data['is_active'] && $area->tables()->where('is_active', true)->exists()) {
            return back()->withInput()->withErrors(['area' => "Cannot deactivate {$area->name}: it still has active tables. Move or deactivate them first."]);
        }

        $oldPhoto = $area->photo_path;
        if ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('areas', 'public');
        }

        $area->update($data);

        if (($data['photo_path'] ?? $oldPhoto) !== $oldPhoto) {
            $this->deletePhotoIfOrphan($oldPhoto, $area->id);
        }

        return redirect()->route('admin.areas.index')->with('success', "Area {$area->name} updated.");
    }

    public function destroy(Area $area): RedirectResponse
    {
        if ($area->tables()->exists()) {
            return back()->withErrors(['area' => "Cannot delete {$area->name}: {$area->tables()->count()} table(s) belong to it. Reassign them to another area first."]);
        }

        $photo = $area->photo_path;
        $area->delete();
        $this->deletePhotoIfOrphan($photo, $area->id);

        return redirect()->route('admin.areas.index')->with('success', 'Area deleted.');
    }

    /**
     * @return array{name: string, description: ?string, display_order: int, is_active: bool}
     */
    protected function extractData(AreaRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'display_order' => $validated['display_order'],
            'is_active' => $request->boolean('is_active'),
        ];
    }

    protected function deletePhotoIfOrphan(?string $path, int $exceptAreaId): void
    {
        if (! $path || ! str_starts_with($path, 'areas/')) {
            return;
        }
        if (Area::where('photo_path', $path)->where('id', '!=', $exceptAreaId)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }
}
