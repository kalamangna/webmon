<?php

use App\Http\Controllers\PublicStatusController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicStatusController::class, 'index'])->name('status.index');
Route::get('/status/{website:slug}', [PublicStatusController::class, 'show'])->name('status.show');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
