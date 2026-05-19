<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', \App\Livewire\Dashboard::class)->name('dashboard');

    Route::view('profile', 'profile')->name('profile');

    // Admin & Librarian Routes
    Route::middleware('role:admin,librarian')->group(function () {
        Volt::route('categories', 'categories.index')->name('categories.index');
        Volt::route('books', 'books.index')->name('books.index');
        Volt::route('borrows', 'borrows.index')->name('borrows.index');
        
        // Receipt Generation (Individual Borrow)
        Route::get('/reports/receipt/{borrow}', [\App\Http\Controllers\ReportController::class, 'receipt'])->name('reports.receipt');
    });

    // Admin Only Routes
    Route::middleware('role:admin')->group(function () {
        Volt::route('audit-logs', 'audit-logs')->name('audit-logs');
        Volt::route('user-management', 'user-management')->name('user-management');
        Volt::route('settings', 'settings')->name('settings');

        // Administrative Reports
        Route::get('/reports/activity', [\App\Http\Controllers\ReportController::class, 'activityReport'])->name('reports.activity');
        Route::get('/reports/user-activity/{userId?}', [\App\Http\Controllers\ReportController::class, 'userActivityReport'])->name('reports.user-activity');
        Route::get('/reports/transaction-summary', [\App\Http\Controllers\ReportController::class, 'transactionSummary'])->name('reports.transaction-summary');
    });

    // Student Only Routes
    Route::middleware('role:student')->group(function () {
        Volt::route('student/catalog', 'student.catalog')->name('student.catalog');
        Volt::route('student/my-borrows', 'student.my-borrows')->name('student.my-borrows');
    });
});

require __DIR__.'/auth.php';
