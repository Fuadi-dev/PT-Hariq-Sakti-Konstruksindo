<?php

use App\Http\Controllers\Admin\OrderProposalDocumentController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Order\ClientAuthController;
use App\Http\Controllers\Order\OrderPortalController;
use App\Http\Middleware\EnsureClientAuthenticated;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ServiceController;
use App\Http\Middleware\TrackVisitor;
use Illuminate\Support\Facades\Route;

Route::middleware(TrackVisitor::class)->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/layanan', [ServiceController::class, 'index'])->name('service.index');
    Route::get('/proyek', [ProjectController::class, 'index'])->name('project.index');
    Route::get('/artikel', [ArticleController::class, 'index'])->name('article.index');
    Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('article.show');
});
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Portal Order & Proposal (login Google + dashboard klien)
Route::prefix('order')->group(function () {
    Route::get('/', [OrderPortalController::class, 'index'])->name('order.index');
    Route::get('/login', [ClientAuthController::class, 'login'])->name('order.login');
    Route::get('/auth/google', [ClientAuthController::class, 'redirectToGoogle'])->name('order.google');
    Route::get('/auth/google/callback', [ClientAuthController::class, 'handleGoogleCallback'])->name('order.google.callback');
    Route::get('/auth/dev', [ClientAuthController::class, 'devLogin'])->name('order.dev-login');

    Route::middleware(EnsureClientAuthenticated::class)->group(function () {
        Route::post('/logout', [ClientAuthController::class, 'logout'])->name('order.logout');
        Route::get('/dashboard', [OrderPortalController::class, 'dashboard'])->name('order.dashboard');
        Route::get('/proposals/create', [OrderPortalController::class, 'create'])->name('order.create');
        Route::post('/proposals', [OrderPortalController::class, 'store'])->middleware('throttle:10,1')->name('order.store');
        Route::get('/proposals/{code}', [OrderPortalController::class, 'show'])->name('order.show');
        Route::get('/proposals/{code}/rab', [OrderPortalController::class, 'downloadRab'])->name('order.rab.download');
        Route::post('/proposals/{code}/accept', [OrderPortalController::class, 'accept'])->name('order.accept');
        Route::post('/proposals/{code}/counter', [OrderPortalController::class, 'counter'])->name('order.counter');
    });
});

// Dokumen RAB & Cetak PDF khusus Admin Panel (guard web)
Route::middleware('auth:web')->prefix('admin/order-proposals')->group(function () {
    Route::get('/{proposal}/rab-print', [OrderProposalDocumentController::class, 'printRab'])->name('admin.proposals.rab-print');
    Route::get('/{proposal}/rab-download', [OrderProposalDocumentController::class, 'downloadRab'])->name('admin.proposals.rab-download');
});
