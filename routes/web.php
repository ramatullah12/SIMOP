<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\FieldDocumentationController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/csrf-token', function () {
    return response()
        ->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('csrf.refresh');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    Route::post('/orders/{order}/verify', [OrderController::class, 'verify'])->name('orders.verify');
    Route::post('/orders/{order}/reject', [OrderController::class, 'reject'])->name('orders.reject');
    Route::resource('orders', OrderController::class);

    Route::post('/surveys/{survey}/submit-to-direktur', [SurveyController::class, 'submitToDirektur'])
        ->name('surveys.submit-to-direktur');
    Route::post('/surveys/{survey}/approve-direktur', [SurveyController::class, 'approveByDirektur'])
        ->name('surveys.approve-direktur');
    Route::post('/surveys/{survey}/reject-direktur', [SurveyController::class, 'rejectByDirektur'])
        ->name('surveys.reject-direktur');
    Route::post('/surveys/{survey}/director-signature', [SurveyController::class, 'saveDirectorSignature'])
        ->name('surveys.director-signature.save');
    Route::delete('/surveys/{survey}/director-signature', [SurveyController::class, 'destroyDirectorSignature'])
        ->name('surveys.director-signature.destroy');
    Route::get('/surveys/{survey}/director-signature-image', [SurveyController::class, 'directorSignature'])
        ->name('surveys.director-signature.image');
    Route::post('/surveys/{survey}/start', [SurveyController::class, 'start'])
        ->name('surveys.start');
    Route::post('/surveys/{survey}/finish-field', [SurveyController::class, 'finishField'])
        ->name('surveys.finish-field');
    Route::post('/surveys/{survey}/signature', [SurveyController::class, 'saveSignature'])
        ->name('surveys.signature.save');
    Route::post('/surveys/{survey}/surveyor-signature', [SurveyController::class, 'saveSurveyorSignature'])
        ->name('surveys.surveyor-signature.save');
    Route::delete('/surveys/{survey}/surveyor-signature', [SurveyController::class, 'destroySurveyorSignature'])
        ->name('surveys.surveyor-signature.destroy');
    Route::post('/surveys/{survey}/submit-result', [SurveyController::class, 'submitResult'])
        ->name('surveys.submit-result');
    Route::post('/surveys/{survey}/open-correction', [SurveyController::class, 'openCorrection'])
        ->name('surveys.open-correction');
    Route::delete('/surveys/{survey}/photos/{photo}', [SurveyController::class, 'destroyPhoto'])
        ->name('surveys.photos.destroy');
    Route::get('/surveys/{survey}/signature-image', [SurveyController::class, 'signature'])
        ->name('surveys.signature.image');
    Route::get('/surveys/{survey}/surveyor-signature-image', [SurveyController::class, 'surveyorSignature'])
        ->name('surveys.surveyor-signature.image');
    Route::get('/surveys/{survey}/photos/{photo}', [SurveyController::class, 'photo'])
        ->name('surveys.photos.show');
    Route::get('/surveys/{survey}/pdf/request', [SurveyController::class, 'requestPdf'])
        ->name('surveys.pdf.request');
    Route::get('/surveys/{survey}/pdf/sps', [SurveyController::class, 'spsPdf'])
        ->name('surveys.pdf.sps');
    Route::get('/surveys/{survey}/pdf/result', [SurveyController::class, 'resultPdf'])
        ->name('surveys.pdf.result');
    Route::resource('surveys', SurveyController::class);

    Route::post('/projects/{project}/complete', [ProjectController::class, 'complete'])
        ->name('projects.complete');
    Route::resource('projects', ProjectController::class);

    Route::get('/inventories', [InventoryController::class, 'index'])->name('inventories.index');
    Route::post('/inventories/items', [InventoryController::class, 'storeItem'])->name('inventories.items.store');
    Route::put('/inventories/items/{item}', [InventoryController::class, 'updateItem'])->name('inventories.items.update');
    Route::delete('/inventories/items/{item}', [InventoryController::class, 'destroyItem'])->name('inventories.items.destroy');
    Route::post('/inventories/allocate', [InventoryController::class, 'allocateToProject'])->name('inventories.allocate');
    Route::patch('/inventories/allocations/{projectItem}/return', [InventoryController::class, 'returnStock'])->name('inventories.return');
    Route::delete('/inventories/allocations/{projectItem}', [InventoryController::class, 'destroyAllocation'])->name('inventories.allocations.destroy');

    Route::get('/field-documentations/{field_documentation}/download', [FieldDocumentationController::class, 'download'])
        ->name('field-documentations.download');
    Route::resource('field-documentations', FieldDocumentationController::class)->except(['edit', 'update']);

    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::resource('documents', DocumentController::class)->except(['edit', 'update']);

    Route::get('/tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('/riwayat-event', [\App\Http\Controllers\EventHistoryController::class, 'index'])->name('event-history.index');
    Route::get('/tracking/{order}', [TrackingController::class, 'show'])->name('tracking.show');

    Route::resource('ratings', RatingController::class)->except(['edit', 'update']);
    Route::resource('employees', EmployeeController::class);

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::post('/users/{user}/verify', [UserController::class, 'verify'])->name('users.verify');
        Route::post('/users/{user}/unverify', [UserController::class, 'unverify'])->name('users.unverify');
        Route::resource('users', UserController::class);
        Route::resource('vendors', VendorController::class);
    });
});

require __DIR__ . '/auth.php';
