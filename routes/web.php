<?php

use App\Http\Controllers\AttendanceExportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberImportTemplateController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Volt::route('check-in', 'pages.check-in')->name('check-in');
    Volt::route('history', 'pages.history')->name('history');
    Route::view('profile', 'profile')->name('profile');

    Route::middleware('can:manage-organization')->group(function () {
        Volt::route('divisions', 'pages.divisions.index')->name('divisions.index');
        Volt::route('members', 'pages.members.index')->name('members.index');
        Volt::route('members/import', 'pages.members.import')->name('members.import');
        Route::get('members/import/template', MemberImportTemplateController::class)->name('members.import.template');

        Volt::route('events', 'pages.events.index')->name('events.index');
        Volt::route('events/{event}/qr', 'pages.events.qr')->name('events.qr');
        Volt::route('events/{event}/attendances', 'pages.events.attendances')->name('events.attendances');
        Route::get('events/{event}/export/excel', [AttendanceExportController::class, 'eventExcel'])->name('events.export.excel');
        Route::get('events/{event}/export/pdf', [AttendanceExportController::class, 'eventPdf'])->name('events.export.pdf');

        Volt::route('reports', 'pages.reports.index')->name('reports.index');
        Route::get('reports/export/excel', [AttendanceExportController::class, 'periodExcel'])->name('reports.export.excel');
        Route::get('reports/export/pdf', [AttendanceExportController::class, 'periodPdf'])->name('reports.export.pdf');
    });

    Route::middleware('can:manage-system')->group(function () {
        Volt::route('periods', 'pages.periods.index')->name('periods.index');
        Volt::route('settings', 'pages.settings.index')->name('settings.index');
    });
});

require __DIR__.'/auth.php';
