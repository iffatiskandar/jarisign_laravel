<?php

use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\GlossController as AdminGlossController;
use App\Http\Controllers\Admin\ModelVersionController as AdminModelController;
use App\Http\Controllers\Admin\RecognitionLogController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecognitionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [RecognitionController::class, 'index'])->name('home');
Route::post('/locale', function (Request $request) {
    $data = $request->validate(['locale' => ['required', 'in:en,ms']]);
    $request->session()->put('locale', $data['locale']);

    return back();
})->name('locale.update');
Route::redirect('/dashboard', '/')->middleware(['auth'])->name('dashboard');
Route::post('/recognitions', [RecognitionController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('recognitions.store');

Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
Route::get('/library/{gloss}', [LibraryController::class, 'show'])->name('library.show');

Route::get('/feedback', [FeedbackController::class, 'create'])->name('feedback.create');
Route::post('/feedback', [FeedbackController::class, 'store'])->name('feedback.store');

Route::middleware(['auth', 'enabled'])->group(function () {
    Route::get('/history', [HistoryController::class, 'index'])->name('history.index');
    Route::get('/history/{session}', [HistoryController::class, 'show'])->name('history.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'enabled', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/glosses', [AdminGlossController::class, 'index'])->name('glosses.index');
    Route::get('/glosses/create', [AdminGlossController::class, 'create'])->name('glosses.create');
    Route::post('/glosses', [AdminGlossController::class, 'store'])->name('glosses.store');
    Route::post('/glosses/bulk-deactivate', [AdminGlossController::class, 'bulkDeactivate'])->name('glosses.bulk-deactivate');
    Route::get('/glosses/{gloss}/edit', [AdminGlossController::class, 'edit'])->name('glosses.edit');
    Route::put('/glosses/{gloss}', [AdminGlossController::class, 'update'])->name('glosses.update');
    Route::delete('/glosses/{gloss}', [AdminGlossController::class, 'destroy'])->name('glosses.destroy');
    Route::post('/glosses/{gloss}/toggle', [AdminGlossController::class, 'toggle'])->name('glosses.toggle');

    Route::get('/models', [AdminModelController::class, 'index'])->name('models.index');
    Route::post('/models', [AdminModelController::class, 'store'])->name('models.store');
    Route::post('/models/{model}/production', [AdminModelController::class, 'setProduction'])->name('models.production');
    Route::delete('/models/{model}', [AdminModelController::class, 'destroy'])->name('models.destroy');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle', [AdminUserController::class, 'toggle'])->name('users.toggle');

    Route::get('/feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');
    Route::put('/feedback/{feedback}', [AdminFeedbackController::class, 'update'])->name('feedback.update');
    Route::delete('/feedback/{feedback}', [AdminFeedbackController::class, 'destroy'])->name('feedback.destroy');

    Route::get('/logs', [RecognitionLogController::class, 'index'])->name('logs.index');
    Route::get('/logs/export', [RecognitionLogController::class, 'export'])->name('logs.export');
});

require __DIR__.'/auth.php';
