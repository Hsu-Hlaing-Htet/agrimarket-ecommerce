<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DeliveryAgentController as AdminDeliveryAgentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/marketplace', [PublicPageController::class, 'marketplace'])->name('marketplace');
Route::get('/products/{slug}', [PublicPageController::class, 'productDetails'])->name('products.show');
Route::get('/about', [PublicPageController::class, 'about'])->name('about');
Route::get('/how-it-works', [PublicPageController::class, 'howItWorks'])->name('how-it-works');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');
Route::get('/faq', [PublicPageController::class, 'faq'])->name('faq');
Route::get('/privacy', [PublicPageController::class, 'privacy'])->name('privacy');
Route::get('/terms', [PublicPageController::class, 'terms'])->name('terms');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.email');

    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('password.store');
});

Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/account/profile', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/profile', [AccountController::class, 'update'])->name('account.update');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/customer', [PortalController::class, 'show'])->middleware('role:CUSTOMER')->name('portal.customer');
    Route::get('/farmer', [PortalController::class, 'show'])->middleware('role:FARMER')->name('portal.farmer');
    Route::get('/admin', [PortalController::class, 'show'])->middleware('role:ADMIN')->name('portal.admin');
    Route::get('/delivery-agent', [PortalController::class, 'show'])->middleware('role:DELIVERY_AGENT')->name('portal.delivery-agent');

    Route::middleware('role:FARMER')->group(function (): void {
        Route::get('/farmer/application', [\App\Http\Controllers\Farmer\ApplicationController::class, 'edit'])->name('farmer.application.edit');
        Route::post('/farmer/application', [\App\Http\Controllers\Farmer\ApplicationController::class, 'store'])->middleware('throttle:6,1')->name('farmer.application.store');
    });

    Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('farmers', [\App\Http\Controllers\Admin\FarmerController::class, 'index'])->name('farmers.index');
        Route::get('farmers/{farmer}', [\App\Http\Controllers\Admin\FarmerController::class, 'show'])->name('farmers.show');
        Route::patch('farmers/{farmer}', [\App\Http\Controllers\Admin\FarmerController::class, 'update'])->name('farmers.update');
        Route::get('farmers/{farmer}/documents/{submission}/{kind}', [\App\Http\Controllers\Admin\FarmerController::class, 'document'])->name('farmers.document');
        Route::resource('categories', AdminCategoryController::class)->except(['show', 'destroy']);
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
        Route::get('delivery-agents/create', [AdminDeliveryAgentController::class, 'create'])->name('delivery-agents.create');
        Route::get('delivery-agents/{deliveryAgent}/edit', [AdminDeliveryAgentController::class, 'edit'])->name('delivery-agents.edit');
        Route::post('delivery-agents', [AdminDeliveryAgentController::class, 'store'])->name('delivery-agents.store');
        Route::put('delivery-agents/{deliveryAgent}', [AdminDeliveryAgentController::class, 'update'])->name('delivery-agents.update');
    });
});
