<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MenuRequest;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:50'],
            'category' => ['nullable', 'integer', 'exists:categories,id'],
        ]);

        $menus = Menu::with('category')
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->where('name', 'ilike', "%{$q}%"))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.menus.index', [
            'menus' => $menus,
            'filters' => $filters,
            'categories' => Category::where('is_active', true)->orderBy('display_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.menus.form', [
            'menu' => new Menu(['is_available' => true, 'is_active' => true]),
            'categories' => Category::orderBy('display_order')->get(),
        ]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $data = $this->extractData($request);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('menus', 'public');
        }

        $menu = Menu::create($data);

        return redirect()->route('admin.menus.index')->with('success', "Menu {$menu->name} created.");
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.form', [
            'menu' => $menu,
            'categories' => Category::orderBy('display_order')->get(),
        ]);
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $this->extractData($request);
        $oldPhoto = $menu->photo_path;

        if ($request->boolean('remove_photo')) {
            $data['photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('menus', 'public');
        }

        $menu->update($data);

        // Delete the previous file only if this row owned it and nobody else uses it.
        if (($data['photo_path'] ?? $oldPhoto) !== $oldPhoto) {
            $this->deletePhotoIfOrphan($oldPhoto, $menu->id);
        }

        return redirect()->route('admin.menus.index')->with('success', "Menu {$menu->name} updated. Past booking prices unchanged.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->reservationItems()->exists()) {
            return back()->withErrors(['menu' => "Cannot delete {$menu->name}: it appears in past bookings. Deactivate it instead to preserve history."]);
        }

        $photo = $menu->photo_path;
        $menu->delete();
        $this->deletePhotoIfOrphan($photo, $menu->id);

        return redirect()->route('admin.menus.index')->with('success', 'Menu deleted.');
    }

    /**
     * @return array{category_id: int, name: string, description: ?string, price: float, is_available: bool, is_active: bool}
     */
    protected function extractData(MenuRequest $request): array
    {
        $validated = $request->validated();

        return [
            'category_id' => $validated['category_id'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'is_available' => $request->boolean('is_available'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    protected function deletePhotoIfOrphan(?string $path, int $exceptMenuId): void
    {
        if (! $path || ! str_starts_with($path, 'menus/')) {
            return;
        }
        if (Menu::where('photo_path', $path)->where('id', '!=', $exceptMenuId)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }
}
