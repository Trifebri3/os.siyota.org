<?php

use App\Http\Controllers\Api\V1\PublicTransparencyApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'product' => 'Social Project OS',
        'version' => '1.0.0-phase1',
    ]));

    // Whitelisted Public Transparency & Impact Sync API for siyota.or.id
    Route::middleware('throttle:60,1')->prefix('public')->group(function () {
        Route::get('/transparency', [PublicTransparencyApiController::class, 'index']);
        Route::get('/projects/{code}', [PublicTransparencyApiController::class, 'showProject']);
    });

    Route::middleware('auth:sanctum')->get('/me', function (Request $request) {
        $user = $request->user();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->primaryRoleName(),
            'membership_status' => $user->membership_status?->value,
            'qr_token' => $user->qr_token,
        ]);
    });
});
