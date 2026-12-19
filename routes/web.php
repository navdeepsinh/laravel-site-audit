<?php

use App\Http\Controllers\SiteAuditDemoController;
use Illuminate\Support\Facades\Route;

Route::get('demos/site-audit', [SiteAuditDemoController::class, 'index'])->name('demos.site-audit');
Route::post('demos/site-audit/run', [SiteAuditDemoController::class, 'run'])
    ->middleware('throttle:15,1')
    ->name('demos.site-audit.run');
