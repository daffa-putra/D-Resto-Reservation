<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('packages.index', [
            'packages' => Package::with('addons')
                ->where('is_active', true)
                ->orderBy('id')
                ->get(),
        ]);
    }
}
