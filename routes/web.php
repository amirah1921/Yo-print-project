<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UploadController;

Route::get('/upload', [UploadController::class, 'index']);  // shows upload form and list
Route::post('/upload', [UploadController::class, 'upload']); // handles CSV file upload

// API endpoint for fetching upload statuses (used for initial load / polling fallback)
Route::get('/api/uploads', [UploadController::class, 'apiUploads']);
Route::delete('/upload/{upload}', [UploadController::class, 'destroy'])->name('upload.destroy');

