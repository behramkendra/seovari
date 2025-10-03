<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\KeywordController;
use App\Http\Controllers\Api\SeoReportController;
use App\Http\Controllers\Api\AlertController;
use App\Http\Controllers\Api\ExportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/refresh', [AuthController::class, 'refresh']);

    // Projects
    Route::apiResource('projects', ProjectController::class);
    Route::get('/projects/{project}/stats', [ProjectController::class, 'stats']);

    // Keywords
    Route::get('/projects/{project}/keywords', [KeywordController::class, 'index']);
    Route::post('/projects/{project}/keywords', [KeywordController::class, 'store']);
    Route::get('/keywords/{keyword}', [KeywordController::class, 'show']);
    Route::put('/keywords/{keyword}', [KeywordController::class, 'update']);
    Route::delete('/keywords/{keyword}', [KeywordController::class, 'destroy']);
    Route::post('/keywords/{keyword}/check-rank', [KeywordController::class, 'checkRank']);
    Route::post('/projects/{project}/keywords/bulk-check-rank', [KeywordController::class, 'bulkCheckRank']);

    // SEO Reports
    Route::get('/projects/{project}/seo-reports', [SeoReportController::class, 'index']);
    Route::post('/projects/{project}/analyze', [SeoReportController::class, 'analyze']);
    Route::get('/seo-reports/{report}', [SeoReportController::class, 'show']);
    Route::delete('/seo-reports/{report}', [SeoReportController::class, 'destroy']);
    Route::get('/seo-reports/{report}/analysis/{type}', [SeoReportController::class, 'getAnalysisDetails']);
    Route::get('/projects/{project}/seo-summary', [SeoReportController::class, 'getSummary']);

    // Alerts
    Route::get('/alerts', [AlertController::class, 'index']);
    Route::get('/alerts/unread-count', [AlertController::class, 'unreadCount']);
    Route::post('/alerts/{alert}/mark-as-read', [AlertController::class, 'markAsRead']);
    Route::post('/alerts/mark-all-as-read', [AlertController::class, 'markAllAsRead']);
    Route::delete('/alerts/{alert}', [AlertController::class, 'destroy']);
    Route::get('/alerts/type/{type}', [AlertController::class, 'getByType']);
    Route::get('/alerts/stats', [AlertController::class, 'getStats']);

    // Export
    Route::post('/export/reports/{report}/pdf', [ExportController::class, 'exportSeoReportPdf']);
    Route::post('/export/reports/{report}/excel', [ExportController::class, 'exportSeoReportExcel']);
    Route::post('/export/projects/{project}/keywords/pdf', [ExportController::class, 'exportKeywordsPdf']);
    Route::post('/export/projects/{project}/keywords/excel', [ExportController::class, 'exportKeywordsExcel']);
    Route::post('/export/projects/{project}/summary/pdf', [ExportController::class, 'exportProjectSummaryPdf']);
    Route::post('/export/projects/{project}/summary/excel', [ExportController::class, 'exportProjectSummaryExcel']);
    Route::get('/download/{filename}', [ExportController::class, 'download'])->name('api.download');
});

// Health check
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now(),
        'version' => '1.0.0'
    ]);
});

