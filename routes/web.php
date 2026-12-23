<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CalendarSyncController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VoiceEntryController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CalendarIcsFeedController;

Route::get('/feeds/calendars/{token}.ics', [CalendarIcsFeedController::class, 'show'])
    ->name('calendars.ics.feed');

// Feed iCal público (protegido por token y rate-limit)
Route::get('/ical/{token}/calendar.ics', [CalendarSyncController::class, 'feed'])
    ->middleware('throttle:30,1')
    ->name('calendars.ical');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
});

Route::view('/privacidad', 'privacy')->name('privacy');

Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Calendarios
    Route::post('/calendars', [CalendarController::class, 'store'])->name('calendars.store');
    Route::post('/calendars/join', [CalendarController::class, 'join'])
        ->middleware('throttle:10,1') // máx. 10 intentos por minuto
        ->name('calendars.join');
    Route::delete('/calendars/{calendar}', [CalendarController::class, 'destroy'])->name('calendars.destroy');
    Route::delete('/calendars/{calendar}/leave', [CalendarController::class, 'leave'])->name('calendars.leave');

    // Entradas, voz y vaciado
    Route::post('/calendars/{calendar}/voice-entries', [VoiceEntryController::class, 'store'])
        ->middleware('throttle:15,1') // máx. 15 audios por minuto por usuario/IP
        ->name('voice.store');
    Route::post('/calendars/{calendar}/entries', [EntryController::class, 'store'])->name('entries.store');
    Route::delete('/calendars/{calendar}/entries/clear', [EntryController::class, 'clear'])->name('entries.clear');
    Route::patch('/entries/{entry}', [EntryController::class, 'update'])->name('entries.update');
    Route::delete('/entries/{entry}', [EntryController::class, 'destroy'])->name('entries.destroy');

    // Ítems, adjuntos y comentarios
    Route::patch('/entry-items/{item}/toggle', [DashboardController::class, 'toggleItem'])->name('items.toggle');
    Route::post('/entries/{entry}/attachments', [DashboardController::class, 'storeAttachment'])
        ->middleware('throttle:20,1')
        ->name('entries.attachments.store');
    Route::post('/entries/{entry}/comments', [DashboardController::class, 'storeComment'])->name('entries.comments.store');
    Route::delete('/comments/{comment}', [DashboardController::class, 'destroyComment'])->name('comments.destroy');

    // Google Calendar Sync
    Route::get('/calendars/{calendar}/google/connect', [CalendarSyncController::class, 'redirectToGoogle'])
        ->name('calendars.google.connect');
    Route::get('/auth/google/callback', [CalendarSyncController::class, 'handleGoogleCallback'])
        ->name('calendars.google.callback');
    Route::post('/calendars/{calendar}/google/pull', [CalendarSyncController::class, 'pullGoogle'])
        ->middleware('throttle:15,1')
        ->name('calendars.google.pull');
    Route::delete('/calendars/{calendar}/google/disconnect', [CalendarSyncController::class, 'disconnectGoogle'])
        ->name('calendars.google.disconnect');

    // Administración
    Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
    Route::delete('/admin/users/{user}', [AdminUserController::class, 'destroy'])->name('admin.users.destroy');

    // Perfil
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/calendars/reorder', [CalendarController::class, 'reorder'])
    ->middleware('throttle:30,1')
    ->name('calendars.reorder');
});

require __DIR__.'/auth.php';

Route::middleware('guest')->get('/login', function () {
    $query = request()->getQueryString();
    return redirect('/' . ($query ? '?' . $query : ''));
})->name('login');