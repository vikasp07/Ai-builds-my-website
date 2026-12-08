<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactSheetController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::get('/businesses/{business}', [BusinessController::class, 'show'])->name('businesses.show');
    Route::get('/businesses/{business}/status', [BusinessController::class, 'status'])->name('businesses.status');
    Route::post('/businesses/{business}/process', [BusinessController::class, 'processNow'])
        ->middleware('throttle:20,1')
        ->name('businesses.process');
    Route::post('/businesses/{business}/sources', [BusinessController::class, 'addSources'])
        ->middleware('throttle:20,1')
        ->name('businesses.sources.store');
    Route::post('/businesses/{business}/sources/{source}/extract', [BusinessController::class, 'retryExtraction'])
        ->middleware('throttle:20,1')
        ->name('businesses.sources.extract');
    Route::get('/businesses/{business}/facts', [FactSheetController::class, 'show'])->name('businesses.facts');
    Route::post('/businesses/{business}/facts', [FactSheetController::class, 'storeFact'])->name('businesses.facts.store');
    Route::patch('/businesses/{business}/facts/{fact}', [FactSheetController::class, 'updateFactStatus'])->name('businesses.facts.update');
    Route::post('/businesses/{business}/questions/{question}/answer', [FactSheetController::class, 'answerQuestion'])->name('businesses.questions.answer');
    Route::post('/businesses/{business}/generate', [SiteController::class, 'generate'])
        ->middleware('throttle:10,1')
        ->name('businesses.generate');
    Route::get('/businesses/{business}/site/edit', [SiteController::class, 'edit'])->name('businesses.site.edit');
    Route::patch('/businesses/{business}/site/sections/{section}', [SiteController::class, 'updateSection'])->name('businesses.site.sections.update');
    Route::post('/businesses/{business}/site/sections/{section}/move', [SiteController::class, 'moveSection'])->name('businesses.site.sections.move');
    Route::post('/businesses/{business}/site/sections/{section}/regenerate', [SiteController::class, 'regenerateSection'])
        ->middleware('throttle:15,1')
        ->name('businesses.site.sections.regenerate');
    Route::post('/businesses/{business}/site/versions/{version}/restore', [SiteController::class, 'restoreVersion'])->name('businesses.site.versions.restore');
    Route::patch('/businesses/{business}/site/settings', [SiteController::class, 'updateSettings'])->name('businesses.site.settings');
    Route::post('/businesses/{business}/site/publish', [SiteController::class, 'publish'])->name('businesses.site.publish');
    Route::post('/businesses/{business}/site/unpublish', [SiteController::class, 'unpublish'])->name('businesses.site.unpublish');
});

Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->name('public.site');
