<?php

use App\Http\Controllers\AdminActivityController;
use App\Http\Controllers\AdminTrashController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PublicReportController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportMapController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('home');
Route::get('/public/reports', [PublicReportController::class, 'index'])->name('public.reports');
Route::get('/public/map', [PublicReportController::class, 'map'])->name('public.map');
Route::get('/password/reset', [PasswordResetController::class, 'create'])->middleware('throttle:30,1')->name('password.reset');
Route::post('/password/reset', [PasswordResetController::class, 'store'])->middleware('throttle:5,1')->name('password.update');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/map', [ReportMapController::class, 'index'])->middleware('role:admin,environmental_staff')->name('reports.map');
    Route::get('/reports/create', [ReportController::class, 'create'])->middleware('role:citizen')->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('role:citizen')->name('reports.store');
    Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{report}/photos/{photo}', [ReportController::class, 'photo'])->name('reports.photos.show');
    Route::delete('/reports/{report}', [ReportController::class, 'citizenDelete'])->name('reports.destroy');
    Route::post('/reports/{report}/cancellation-request', [ReportController::class, 'requestCancellation'])->name('reports.cancellation-request');
    Route::patch('/reports/{report}/status', [ReportController::class, 'updateStatus'])->middleware('role:environmental_staff,admin')->name('reports.status');
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/reports/map', [ReportMapController::class, 'adminOverview'])->name('admin.reports.map');
        Route::get('/admin/trash', AdminTrashController::class)->name('admin.trash');
        Route::delete('/admin/reports/{report}', [ReportController::class, 'adminDelete'])->name('admin.reports.destroy');
        Route::post('/admin/reports/{report}/restore', [ReportController::class, 'restore'])->name('admin.reports.restore');
        Route::post('/reports/{report}/assign', [ReportController::class, 'assign'])->name('reports.assign');
        Route::patch('/reports/{report}/visibility', [ReportController::class, 'toggleHidden'])->name('reports.visibility');
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users');
        Route::patch('/admin/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('admin.users.role');
        Route::post('/admin/users/{user}/password-reset-link', [AdminUserController::class, 'createPasswordResetLink'])->name('admin.users.password-reset-link');
        Route::get('/admin/activity', AdminActivityController::class)->name('admin.activity');
    });
});
