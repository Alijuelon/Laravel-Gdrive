<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FolderController;

Route::get('/', function () {
    return view('welcome');
});

// Rute untuk dokumen
Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
Route::get('/documents/create', [DocumentController::class, 'create'])->name('documents.create');
Route::post('/documents/store', [DocumentController::class, 'store'])->name('documents.store');
Route::get('/documents/{id}/show', [DocumentController::class, 'show'])->name('documents.show');
Route::get('/documents/{id}/download', [DocumentController::class, 'download'])->name('documents.download');
Route::delete('/documents/{id}/destroy', [DocumentController::class, 'destroy'])->name('documents.destroy');
Route::put('/documents/{id}', [DocumentController::class, 'update'])->name('documents.update');


// Rute untuk folder
Route::get('/folders/create', [FolderController::class, 'createFolderForm'])->name('folders.create');
Route::post('/folders/store', [FolderController::class, 'createFolderStructure'])->name('folders.store');
Route::put('/folders/{id}/update', [FolderController::class, 'update'])->name('folders.update');
Route::delete('/folders/{id}/destroy', [FolderController::class, 'destroy'])->name('folders.destroy');
