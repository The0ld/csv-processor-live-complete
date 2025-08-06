<?php

use App\Http\Controllers\CsvController;
use Illuminate\Support\Facades\Route;

Route::prefix('csv')->group(function () {
    Route::post('upload', [CsvController::class, 'upload']);
});
