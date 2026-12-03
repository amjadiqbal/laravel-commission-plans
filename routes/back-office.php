<?php

use AmjadIqbal\CommissionPlans\Http\Controllers\AdminController;
use AmjadIqbal\CommissionPlans\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'show'])->name('dashboard');
Route::get('/admin', [AdminController::class, 'index'])->name('admin');
Route::post('/admin/preview', [AdminController::class, 'preview'])->name('admin.preview');
Route::post('/admin/finalize', [AdminController::class, 'finalize'])->name('admin.finalize');
Route::get('/admin/runs/{run}/csv', [AdminController::class, 'csv'])->name('admin.csv');
