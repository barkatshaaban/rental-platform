<?php
use App\Http\Controllers\Api\LookupController;

use App\Http\Controllers\Api\AccommodationRequestController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\LandlordProfileController;
use App\Http\Controllers\Api\LandlordPropertyController;
use App\Http\Controllers\Api\PropertyController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReviewController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/stats', [LookupController::class, 'stats']);
Route::get('/institutions', [LookupController::class, 'institutions']);
Route::get('/facilities', [LookupController::class, 'facilities']);
Route::get('/properties', [PropertyController::class, 'index']);
Route::get('/properties/{property}', [PropertyController::class, 'show']);
Route::get('/properties/{property}/reviews', [ReviewController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites/{property}', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{property}', [FavoriteController::class, 'destroy']);

    Route::get('/my-requests', [AccommodationRequestController::class, 'index']);
    Route::post('/properties/{property}/requests', [AccommodationRequestController::class, 'store']);
    Route::delete('/requests/{accommodationRequest}', [AccommodationRequestController::class, 'destroy']);

    Route::post('/properties/{property}/reviews', [ReviewController::class, 'store']);

    Route::post('/reports', [ReportController::class, 'store']);

    Route::get('/landlord/profile', [LandlordProfileController::class, 'show']);
    Route::post('/landlord/profile', [LandlordProfileController::class, 'store']);

    Route::get('/landlord/properties', [LandlordPropertyController::class, 'index']);
    Route::post('/landlord/properties', [LandlordPropertyController::class, 'store']);
    Route::put('/landlord/properties/{property}', [LandlordPropertyController::class, 'update']);
    Route::delete('/landlord/properties/{property}', [LandlordPropertyController::class, 'destroy']);
    Route::get('/landlord/requests', [LandlordPropertyController::class, 'requests']);
    Route::put('/landlord/requests/{accommodationRequest}', [LandlordPropertyController::class, 'respondToRequest']);

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/ping', function () {
            return response()->json(['message' => 'Welcome Admin! You have full access.']);
        });

        Route::get('/admin/landlords/pending', [AdminController::class, 'pendingLandlords']);
        Route::put('/admin/landlords/{landlordProfile}/verify', [AdminController::class, 'verifyLandlord']);

        Route::get('/admin/properties/pending', [AdminController::class, 'pendingProperties']);
        Route::put('/admin/properties/{property}/verify', [AdminController::class, 'verifyProperty']);
        Route::put('/admin/properties/{property}/suspend', [AdminController::class, 'suspendProperty']);

        Route::get('/admin/users', [AdminController::class, 'users']);
        Route::put('/admin/users/{user}/suspend', [AdminController::class, 'suspendUser']);
        Route::put('/admin/users/{user}/reactivate', [AdminController::class, 'reactivateUser']);

        Route::get('/admin/reports', [AdminController::class, 'reports']);
        Route::put('/admin/reports/{report}/resolve', [AdminController::class, 'resolveReport']);

        Route::get('/admin/activity-log', [AdminController::class, 'activityLog']);
    });
});
