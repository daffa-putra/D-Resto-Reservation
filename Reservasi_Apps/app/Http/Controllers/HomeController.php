<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Package;
use App\Models\Review;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'featuredMenus' => Menu::with('category')
                ->where('is_active', true)
                ->where('is_available', true)
                ->orderBy('id')
                ->take(6)
                ->get(),
            'packages' => Package::with('addons')
                ->where('is_active', true)
                ->orderBy('id')
                ->take(3)
                ->get(),
            'reviews' => Review::with('reservation')
                ->where('is_approved', true)
                ->latest()
                ->take(6)
                ->get(),
        ]);
    }
}
