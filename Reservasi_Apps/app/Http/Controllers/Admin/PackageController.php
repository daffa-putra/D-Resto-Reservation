<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackageAddonRequest;
use App\Http\Requests\Admin\PackageRequest;
use App\Models\Package;
use App\Models\PackageAddon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('admin.packages.index', [
            'packages' => Package::withCount(['addons', 'reservations'])->orderBy('id')->paginate(12),
        ]);
    }

    public function create(): View
    {
        return view('admin.packages.form', ['package' => new Package(['is_active' => true, 'min_guests' => 2, 'max_guests' => 2])]);
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $data = $this->extractData($request);
        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('packages', 'public');
        }

        $package = Package::create($data);

        return redirect()->route('admin.packages.edit', $package)->with('success', "Package {$package->name} created. Add-ons can be added below.");
    }

    public function edit(Package $package): View
    {
        $package->load('addons');

        return view('admin.packages.form', ['package' => $package]);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $data = $this->extractData($request);
        $oldCover = $package->cover_path;

        if ($request->boolean('remove_cover')) {
            $data['cover_path'] = null;
        }
        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('packages', 'public');
        }

        $package->update($data);

        if (($data['cover_path'] ?? $oldCover) !== $oldCover) {
            $this->deleteCoverIfOrphan($oldCover, $package->id);
        }

        return redirect()->route('admin.packages.edit', $package)->with('success', "Package {$package->name} updated. Past booking snapshots unchanged.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        if ($package->reservations()->exists()) {
            return back()->withErrors(['package' => "Cannot delete {$package->name}: past bookings reference it. Deactivate it instead to preserve history."]);
        }

        $cover = $package->cover_path;
        $package->addons()->delete();
        $package->delete();
        $this->deleteCoverIfOrphan($cover, $package->id);

        return redirect()->route('admin.packages.index')->with('success', 'Package deleted.');
    }

    public function storeAddon(PackageAddonRequest $request, Package $package): RedirectResponse
    {
        $package->addons()->create($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Add-on added.');
    }

    public function updateAddon(PackageAddonRequest $request, Package $package, PackageAddon $addon): RedirectResponse
    {
        abort_unless($addon->package_id === $package->id, 404);
        $addon->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Add-on updated.');
    }

    public function destroyAddon(Package $package, PackageAddon $addon): RedirectResponse
    {
        abort_unless($addon->package_id === $package->id, 404);
        $addon->delete();

        return back()->with('success', 'Add-on deleted.');
    }

    protected function extractData(PackageRequest $request): array
    {
        $validated = $request->validated();

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'min_guests' => $validated['min_guests'],
            'max_guests' => $validated['max_guests'],
            'pricing_policy' => $validated['pricing_policy'] ?? \App\Models\Package::PRICING_INCLUDED,
            'extra_guest_price' => $validated['extra_guest_price'] ?? null,
            'setup_fee' => $validated['setup_fee'] ?? null,
            'inclusions' => $validated['inclusions'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    protected function deleteCoverIfOrphan(?string $path, int $exceptPackageId): void
    {
        if (! $path || ! str_starts_with($path, 'packages/')) {
            return;
        }
        if (Package::where('cover_path', $path)->where('id', '!=', $exceptPackageId)->exists()) {
            return;
        }
        Storage::disk('public')->delete($path);
    }
}
