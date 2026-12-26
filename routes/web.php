<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AccountSecurityController;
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
Route::post('/locale', [\App\Http\Controllers\LocaleController::class, 'update'])->middleware('throttle:20,1')->name('locale.update');
Route::get('/marketplace', [PublicPageController::class, 'marketplace'])->name('marketplace');
Route::get('/products/{slug}', [PublicPageController::class, 'productDetails'])->name('products.show');
Route::get('/about', [PublicPageController::class, 'about'])->name('about');
Route::get('/how-it-works', [PublicPageController::class, 'howItWorks'])->name('how-it-works');
Route::get('/contact', [PublicPageController::class, 'contact'])->name('contact');
Route::post('/contact', [\App\Http\Controllers\ContactMessageController::class, 'store'])
    ->middleware('throttle:5,1')->name('contact.store');
Route::get('/faq', [PublicPageController::class, 'faq'])->name('faq');
Route::get('/assistant/status', [\App\Http\Controllers\AiAssistantController::class, 'status'])
    ->middleware('throttle:20,1')->name('assistant.status');
Route::post('/assistant/message', [\App\Http\Controllers\AiAssistantController::class, 'message'])
    ->middleware('throttle:6,1')->name('assistant.message');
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

Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['active.account', 'throttle:6,1'])
    ->name('verification.verify');
Route::get('/email/verified', [EmailVerificationController::class, 'result'])
    ->middleware('active.account')
    ->name('verification.result');

Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'read'])
        ->middleware('throttle:60,1')->name('notifications.read');
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('/account', [AccountController::class, 'show'])->name('account.show');
    Route::get('/account/profile', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/profile', [AccountController::class, 'update'])->name('account.update');
    Route::get('/account/security', [AccountSecurityController::class, 'show'])->name('account.security');
    Route::put('/account/security/email', [AccountSecurityController::class, 'updateEmail'])
        ->middleware('throttle:6,1')->name('account.security.email');
    Route::put('/account/security/password', [AccountSecurityController::class, 'updatePassword'])
        ->middleware('throttle:6,1')->name('account.security.password');
    Route::get('/account/kyc-documents/{submission}/{kind}', [AccountController::class, 'document'])->name('account.kyc-document');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/customer', [PortalController::class, 'customer'])->middleware(['role:CUSTOMER', 'verified'])->name('portal.customer');
    Route::get('/farmer', [PortalController::class, 'show'])->middleware('role:FARMER')->name('portal.farmer');
    Route::get('/admin', [PortalController::class, 'show'])->middleware('role:ADMIN')->name('portal.admin');
    Route::get('/admin/dashboard/live', [PortalController::class, 'adminLive'])->middleware('role:ADMIN')->name('portal.admin.live');
    Route::get('/delivery-agent', [PortalController::class, 'show'])->middleware('role:DELIVERY_AGENT')->name('portal.delivery-agent');

    Route::middleware(['role:CUSTOMER', 'verified'])->prefix('favourites')->name('customer.favourites.')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Customer\FavouriteController::class, 'index'])->name('index');
        Route::post('/{product}', [\App\Http\Controllers\Customer\FavouriteController::class, 'store'])->name('store');
        Route::delete('/{product}', [\App\Http\Controllers\Customer\FavouriteController::class, 'destroy'])->name('destroy');
    });
    Route::middleware(['role:CUSTOMER', 'verified'])->prefix('cart')->name('customer.cart.')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Customer\CartController::class, 'index'])->name('index');
        Route::post('/products/{product}', [\App\Http\Controllers\Customer\CartController::class, 'store'])->name('store');
        Route::patch('/items/{cartItem}', [\App\Http\Controllers\Customer\CartController::class, 'update'])->name('update');
        Route::delete('/items/{cartItem}', [\App\Http\Controllers\Customer\CartController::class, 'destroy'])->name('destroy');
    });
    Route::middleware(['role:CUSTOMER', 'verified'])->prefix('checkout')->name('customer.checkout.')->group(function (): void {
        Route::get('/{farmer}', [\App\Http\Controllers\Customer\CheckoutController::class, 'create'])->name('create');
        Route::post('/{farmer}', [\App\Http\Controllers\Customer\CheckoutController::class, 'store'])->middleware('throttle:6,1')->name('store');
    });
    Route::get('/orders', [\App\Http\Controllers\Customer\CheckoutController::class, 'index'])->middleware(['role:CUSTOMER', 'verified'])->name('customer.orders.index');
    Route::get('/orders/{order}', [\App\Http\Controllers\Customer\CheckoutController::class, 'show'])->middleware(['role:CUSTOMER', 'verified'])->name('customer.orders.show');
    Route::patch('/orders/{order}/cancel', [\App\Http\Controllers\Customer\CheckoutController::class, 'cancel'])->middleware(['role:CUSTOMER', 'throttle:6,1'])->name('customer.orders.cancel');
    Route::post('/orders/{order}/items/{item}/review', [\App\Http\Controllers\Customer\OrderReviewController::class, 'store'])->middleware(['role:CUSTOMER', 'verified', 'throttle:6,1'])->name('customer.orders.reviews.store');
    Route::put('/orders/{order}/items/{item}/review', [\App\Http\Controllers\Customer\OrderReviewController::class, 'update'])->middleware(['role:CUSTOMER', 'verified', 'throttle:6,1'])->name('customer.orders.reviews.update');
    Route::middleware(['role:CUSTOMER', 'verified'])->prefix('feedback')->name('customer.feedback.')->group(function (): void {
        Route::get('/', [\App\Http\Controllers\Customer\FeedbackController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Customer\FeedbackController::class, 'store'])->middleware('throttle:6,1')->name('store');
        Route::get('/{feedback}/edit', [\App\Http\Controllers\Customer\FeedbackController::class, 'edit'])->name('edit');
        Route::put('/{feedback}', [\App\Http\Controllers\Customer\FeedbackController::class, 'update'])->middleware('throttle:6,1')->name('update');
    });

    Route::middleware('role:FARMER')->group(function (): void {
        Route::get('farmer/sales-reports', [\App\Http\Controllers\Farmer\SalesReportController::class, 'index'])->name('farmer.sales-reports.index');
        Route::get('farmer/orders', [\App\Http\Controllers\Farmer\OrderController::class, 'index'])->name('farmer.orders.index');
        Route::get('farmer/orders/{order}', [\App\Http\Controllers\Farmer\OrderController::class, 'show'])->name('farmer.orders.show');
        Route::patch('farmer/orders/{order}/{action}', [\App\Http\Controllers\Farmer\OrderController::class, 'transition'])->whereIn('action', ['accept', 'reject', 'ready'])->middleware('throttle:30,1')->name('farmer.orders.transition');
        Route::patch('farmer/orders/{order}/confirm-return', [\App\Http\Controllers\Farmer\OrderController::class, 'confirmReturn'])->middleware('throttle:6,1')->name('farmer.orders.confirm-return');
        Route::get('farmer/inventory', [\App\Http\Controllers\Farmer\InventoryController::class, 'index'])->name('farmer.inventory.index');
        Route::post('farmer/inventory/{product}/adjust', [\App\Http\Controllers\Farmer\InventoryController::class, 'adjust'])->name('farmer.inventory.adjust');
        Route::patch('farmer/products/{product}/status', [\App\Http\Controllers\Farmer\ProductController::class, 'status'])->name('farmer.products.status');
        Route::resource('farmer/products', \App\Http\Controllers\Farmer\ProductController::class)->names('farmer.products');
        Route::get('/farmer/application', [\App\Http\Controllers\Farmer\ApplicationController::class, 'edit'])->name('farmer.application.edit');
        Route::post('/farmer/application', [\App\Http\Controllers\Farmer\ApplicationController::class, 'store'])->middleware('throttle:6,1')->name('farmer.application.store');
    });

    Route::middleware('role:DELIVERY_AGENT')->prefix('delivery-agent')->name('delivery-agent.')->group(function (): void {
        Route::patch('availability', [\App\Http\Controllers\DeliveryAgent\AssignmentController::class, 'availability'])->name('availability');
        Route::get('assignments', [\App\Http\Controllers\DeliveryAgent\AssignmentController::class, 'index'])->name('assignments.index');
        Route::get('history', [\App\Http\Controllers\DeliveryAgent\AssignmentController::class, 'history'])->name('history');
        Route::get('assignments/{assignment}', [\App\Http\Controllers\DeliveryAgent\AssignmentController::class, 'show'])->name('assignments.show');
        Route::patch('assignments/{assignment}/{action}', [\App\Http\Controllers\DeliveryAgent\AssignmentController::class, 'respond'])->whereIn('action', ['accept','reject'])->middleware('throttle:30,1')->name('assignments.respond');
        Route::patch('assignments/{assignment}/task/{action}', [\App\Http\Controllers\DeliveryAgent\AssignmentController::class, 'transition'])->whereIn('action', ['pickup','start','deliver','fail'])->middleware('throttle:30,1')->name('assignments.transition');
    });

    Route::middleware('role:ADMIN')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('contact-inquiries', [\App\Http\Controllers\Admin\ContactInquiryController::class, 'index'])->name('contact-inquiries.index');
        Route::get('contact-inquiries/{contactMessage}', [\App\Http\Controllers\Admin\ContactInquiryController::class, 'show'])->name('contact-inquiries.show');
        Route::get('customer-feedback', [\App\Http\Controllers\Admin\FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('customer-feedback/{feedback}', [\App\Http\Controllers\Admin\FeedbackController::class, 'show'])->name('feedback.show');
        Route::patch('customer-feedback/{feedback}', [\App\Http\Controllers\Admin\FeedbackController::class, 'moderate'])->middleware('throttle:30,1')->name('feedback.moderate');
        Route::get('reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('products', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');
        Route::get('products/{product}', [\App\Http\Controllers\Admin\ProductController::class, 'show'])->name('products.show');
        Route::get('orders', [\App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/{payment}', [\App\Http\Controllers\Admin\PaymentController::class, 'show'])->name('payments.show');
        Route::get('deliveries', [\App\Http\Controllers\Admin\DeliveryController::class, 'index'])->name('deliveries.index');
        Route::get('deliveries/{order}', [\App\Http\Controllers\Admin\DeliveryController::class, 'show'])->name('deliveries.show');
        Route::get('orders/{order}', [\App\Http\Controllers\Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/cancel', [\App\Http\Controllers\Admin\OrderController::class, 'cancel'])->middleware('throttle:6,1')->name('orders.cancel');
        Route::patch('orders/{order}/delivery-recovery/reassign', [\App\Http\Controllers\Admin\OrderController::class, 'recoverDelivery'])->middleware('throttle:6,1')->name('orders.delivery-recovery');
        Route::get('orders/{order}/eligible-delivery-agents', [\App\Http\Controllers\Admin\OrderController::class, 'eligibleAgents'])->name('orders.eligible-agents');
        Route::post('orders/{order}/delivery-assignment', [\App\Http\Controllers\Admin\OrderController::class, 'assign'])->middleware('throttle:30,1')->name('orders.assign');
        Route::get('farmers', [\App\Http\Controllers\Admin\FarmerController::class, 'index'])->name('farmers.index');
        Route::get('farmers/{farmer}', [\App\Http\Controllers\Admin\FarmerController::class, 'show'])->name('farmers.show');
        Route::patch('farmers/{farmer}', [\App\Http\Controllers\Admin\FarmerController::class, 'update'])->name('farmers.update');
        Route::get('farmers/{farmer}/documents/{submission}/{kind}', [\App\Http\Controllers\Admin\FarmerController::class, 'document'])->name('farmers.document');
        Route::resource('categories', AdminCategoryController::class)->except(['show', 'destroy']);
        foreach (['customers' => 'CUSTOMER', 'delivery-agents' => 'DELIVERY_AGENT'] as $section => $role) {
            Route::get($section, [AdminUserController::class, 'index'])->defaults('management_role', $role)->name($section.'.index');
        }
        Route::get('delivery-agents/create', [AdminDeliveryAgentController::class, 'create'])->name('delivery-agents.create');
        Route::get('delivery-agents/{deliveryAgent}/edit', [AdminDeliveryAgentController::class, 'edit'])->name('delivery-agents.edit');
        Route::post('delivery-agents', [AdminDeliveryAgentController::class, 'store'])->name('delivery-agents.store');
        Route::put('delivery-agents/{deliveryAgent}', [AdminDeliveryAgentController::class, 'update'])->name('delivery-agents.update');
        foreach (['customers' => 'CUSTOMER', 'delivery-agents' => 'DELIVERY_AGENT'] as $section => $role) {
            Route::get($section.'/{user}', [AdminUserController::class, 'show'])->defaults('management_role', $role)->name($section.'.show');
            Route::patch($section.'/{user}/status', [AdminUserController::class, 'updateStatus'])->defaults('management_role', $role)->name($section.'.status');
        }
    });
});
