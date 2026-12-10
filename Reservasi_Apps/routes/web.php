<?php

use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FloorPlanController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\ReservationWizardController;
use App\Http\Controllers\ReviewController;
use App\Models\PackageAddon;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu');
Route::get('/packages', [PackageController::class, 'index'])->name('packages');
Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews');
Route::post('/reviews', [ReviewController::class, 'store'])->name('reviews.store')->middleware('throttle:5,1');

// Phase 3: seven-step customer reservation (no account required)
Route::prefix('reservation')->name('reservation.')->group(function () {
    Route::get('/', [ReservationWizardController::class, 'start'])->name('index');
    Route::post('/restart', [ReservationWizardController::class, 'restart'])->name('restart');
    Route::get('/step/{step}', [ReservationWizardController::class, 'show'])->name('step')->whereNumber('step');
    Route::post('/step/1', [ReservationWizardController::class, 'storeStepOne'])->name('step1')->middleware('throttle:30,1');
    Route::post('/step/2', [ReservationWizardController::class, 'storeStepTwo'])->name('step2')->middleware('throttle:30,1');
    Route::post('/step/3', [ReservationWizardController::class, 'storeStepThree'])->name('step3')->middleware('throttle:30,1');
    Route::post('/step/4', [ReservationWizardController::class, 'storeStepFour'])->name('step4')->middleware('throttle:30,1');
    Route::post('/step/5', [ReservationWizardController::class, 'storeStepFive'])->name('step5')->middleware('throttle:30,1');
    Route::post('/', [ReservationWizardController::class, 'confirm'])->name('confirm')->middleware('throttle:10,1');
    Route::get('/availability', [ReservationWizardController::class, 'availability'])->name('availability')->middleware('throttle:60,1');
    Route::get('/success/{code}', [ReservationWizardController::class, 'success'])->name('success')->whereAlphaNumeric('code');
    Route::get('/check', [ReservationWizardController::class, 'checkForm'])->name('check');
    Route::post('/check', [ReservationWizardController::class, 'checkResult'])->name('check.result')->middleware('throttle:10,1');
});

// Admin authentication (Phase 1 skeleton; full dashboard modules in Phase 4)
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create'])
        ->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('admin.login.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::model('table', RestaurantTable::class);
    Route::model('addon', PackageAddon::class);

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
    Route::get('/reservations/{reservation}/edit', [ReservationController::class, 'edit'])->name('reservations.edit');
    Route::patch('/reservations/{reservation}', [ReservationController::class, 'update'])->name('reservations.update');
    Route::patch('/reservations/{reservation}/status', [ReservationController::class, 'changeStatus'])->name('reservations.status');
    Route::patch('/reservations/{reservation}/payment', [ReservationController::class, 'updatePayment'])->name('reservations.payment');
    Route::post('/reservations/{reservation}/allocation', [ReservationController::class, 'proposeAllocation'])->name('reservations.allocation');
    Route::patch('/reservations/{reservation}/arrangement', [ReservationController::class, 'setArrangement'])->name('reservations.arrangement');

    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('menus', App\Http\Controllers\Admin\MenuController::class)->except(['show']);
    Route::resource('packages', App\Http\Controllers\Admin\PackageController::class)->except(['show']);
    Route::post('/packages/{package}/addons', [App\Http\Controllers\Admin\PackageController::class, 'storeAddon'])->name('packages.addons.store');
    Route::patch('/packages/{package}/addons/{addon}', [App\Http\Controllers\Admin\PackageController::class, 'updateAddon'])->name('packages.addons.update');
    Route::delete('/packages/{package}/addons/{addon}', [App\Http\Controllers\Admin\PackageController::class, 'destroyAddon'])->name('packages.addons.destroy');

    Route::resource('tables', TableController::class);
    Route::resource('areas', AreaController::class)->except(['show']);

    Route::get('/floor-plan', [FloorPlanController::class, 'edit'])->name('floor-plan.edit');
    Route::post('/floor-plan', [FloorPlanController::class, 'update'])->name('floor-plan.update');

    Route::get('/reviews', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('reviews.index');
    Route::patch('/reviews/{review}/approve', [App\Http\Controllers\Admin\ReviewController::class, 'approve'])->name('reviews.approve');
    Route::patch('/reviews/{review}/hide', [App\Http\Controllers\Admin\ReviewController::class, 'hide'])->name('reviews.hide');
    Route::delete('/reviews/{review}', [App\Http\Controllers\Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
});

// Legacy Breeze dashboard route kept for compatibility
Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'admin'])->name('dashboard');

require __DIR__.'/auth.php';
