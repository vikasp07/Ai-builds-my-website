<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactSheetController;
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
    Route::post('/businesses/{business}/sources', [BusinessController::class, 'addSources'])->name('businesses.sources.store');
    Route::post('/businesses/{business}/sources/{source}/extract', [BusinessController::class, 'retryExtraction'])->name('businesses.sources.extract');
    Route::get('/businesses/{business}/facts', [FactSheetController::class, 'show'])->name('businesses.facts');
    Route::post('/businesses/{business}/facts', [FactSheetController::class, 'storeFact'])->name('businesses.facts.store');
    Route::patch('/businesses/{business}/facts/{fact}', [FactSheetController::class, 'updateFactStatus'])->name('businesses.facts.update');
    Route::post('/businesses/{business}/questions/{question}/answer', [FactSheetController::class, 'answerQuestion'])->name('businesses.questions.answer');
    Route::post('/businesses/{business}/generate', [SiteController::class, 'generate'])
        ->middleware('throttle:10,1')
        ->name('businesses.generate');
});
