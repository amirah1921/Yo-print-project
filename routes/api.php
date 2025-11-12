<?php

use App\Http\Controllers\UploadController;

Route::get('/uploads', [UploadController::class, 'apiUploads']);
