<?php

use App\Http\Controllers\Api\V1\PyqController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'pyq', 'middleware' => ['auth:api', 'customer_is_block']], function () {
    Route::get('exams', [PyqController::class, 'exams']);
    Route::get('exams/{slug}/papers', [PyqController::class, 'papers']);
    Route::get('papers/{id}/file', [PyqController::class, 'paperFile']);
    Route::get('exams/{slug}/heatmap', [PyqController::class, 'heatmap']);
    Route::get('exams/{slug}/questions', [PyqController::class, 'questions']);
    Route::get('questions/{id}', [PyqController::class, 'questionDetail']);
});
