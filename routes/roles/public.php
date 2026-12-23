<?php

use App\Http\Controllers\Roles\PublicPortal\PublicPortalController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->group(function () {
    Route::get('/', [PublicPortalController::class, 'index'])->name('public.portal');
});
