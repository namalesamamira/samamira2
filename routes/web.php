<?php

use App\Http\Controllers\GoogleController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Sentry\Severity;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::delete('/auth/google', [GoogleController::class, 'unlink'])->name('google.unlink');
});

// Google OAuth routes (login/register for guests, account linking for authenticated users)
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

Route::get('/debug-glitchtip', function () {
    throw new Exception('Test GlitchTip error!');
});

Route::get('/debug-glitchtip-log', function () {
    $eventId = \Sentry\captureMessage('Test GlitchTip info!', Severity::info());

    if ($eventId === null) {
        Log::warning('GlitchTip did not capture the test info message.');

        return response()->json([
            'message' => 'GlitchTip did not capture the info message. Check the Sentry DSN and sampling configuration.',
        ], 503);
    }

    return response()->json([
        'message' => 'GlitchTip info message captured.',
        'event_id' => (string) $eventId,
    ]);
});

require __DIR__.'/auth.php';
