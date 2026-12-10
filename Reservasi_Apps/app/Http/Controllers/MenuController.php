<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'category' => ['nullable', 'integer', 'exists:categories,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $categories = Category::withCount(['menus as active_menus_count' => function ($query) {
            $query->where('is_active', true);
        }])->where('is_active', true)->orderBy('display_order')->get();

        $menus = Menu::with('category')
            ->where('is_active', true)
            ->when($validated['category'] ?? null, fn ($query, $categoryId) => $query->where('category_id', $categoryId))
            ->when($validated['q'] ?? null, function ($query, $term) {
                $term = mb_strtolower(trim($term));
                $query->where(function ($inner) use ($term) {
                    $inner->whereRaw('LOWER(name) LIKE ?', ["%{$term}%"])
                        ->orWhereRaw('LOWER(description) LIKE ?', ["%{$term}%"]);
                });
            })
            ->orderBy('category_id')
            ->orderBy('name')
            ->get();

        return view('menu.index', [
            'categories' => $categories,
            'menus' => $menus,
            'activeCategory' => isset($validated['category']) ? (int) $validated['category'] : null,
            'search' => trim($validated['q'] ?? ''),
        ]);
    }
}
