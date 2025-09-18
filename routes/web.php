<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentController;

Route::get('/', function () {
    return view('welcome');
});

// Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
// Route::post('/documents/create', [DocumentController::class, 'store']);

Route::resource('documents', DocumentController::class);
Route::get('/documents/{id}/download', [DocumentController::class, 'download'])->name('documents.download');
