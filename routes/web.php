<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BusinessAccessController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CatalogSettingsController;
use App\Http\Controllers\DigitalKhataController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\HelpCenterController;
use App\Http\Controllers\IdentityController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\KhataController;
use App\Http\Controllers\LedgerAdminController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SeoAdminController;
use App\Http\Controllers\SupportAdminController;
use App\Http\Controllers\SupportBotController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\BusinessAccess;
use App\Http\Middleware\Headers;
use App\Http\Middleware\WorkspaceIdentity;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware(Headers::class)->group(function () {
    Route::get('/industries', fn () => view('industries', ['intro' => DB::table('pages')->whereSlug('industries')->value('body')]));
    Route::get('/blog', [BlogController::class, 'index']);
    Route::get('/blog/{slug}', [BlogController::class, 'article']);
    Route::get('/blog/{slug}/cover', [BlogController::class, 'cover']);
    Route::get('/', [PublicController::class, 'home']);
    Route::get('/pricing', [PublicController::class, 'pricing']);
    Route::middleware('guest')->group(function () {
        foreach (['login', 'register', 'forgot-password'] as $mode) {
            Route::view('/'.$mode, 'identity', compact('mode'))->name($mode === 'forgot-password' ? 'password.request' : $mode);
        }
        Route::view('/reset-password/{token}', 'identity', ['mode' => 'reset-password'])->name('password.reset');
        Route::controller(IdentityController::class)->middleware('throttle:6,1')->group(function () {
            Route::post('/login', 'login');
            Route::post('/register', 'register');
            Route::post('/forgot-password', 'forgot');
            Route::post('/reset-password', 'reset');
        });
    });
    Route::middleware('auth')->group(function () {
        Route::post('/logout', [IdentityController::class, 'logout']);
        Route::view('/verify-email', 'verify')->name('verification.notice');
        Route::get('/verify-email/{id}/{hash}', function (EmailVerificationRequest $request) {
            $request->fulfill();

            return redirect('/dashboard');
        })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
        Route::post('/verify-email', function (Request $request) {
            if (! $request->user()->hasVerifiedEmail()) {
                $request->user()->sendEmailVerificationNotification();
            }

            return back()->with('notice', 'Verification link sent.');
        })->middleware('throttle:3,1');
        Route::middleware([WorkspaceIdentity::class, 'auth.session'])->group(function () {
            Route::get('/dashboard', [WorkspaceController::class, 'index'])->name('dashboard');
            Route::middleware(BusinessAccess::class)->where(['business' => '[0-9]+'])->prefix('workspace/{business}')->group(function () {
                Route::get('/subscription', [BillingController::class, 'show'])->middleware('verified')->name('subscription.show');
                Route::post('/subscription', [BillingController::class, 'submit'])->middleware(['verified', 'throttle:10,1'])->name('subscription.submit');
                Route::get('/', [WorkspaceController::class, 'show']);
                Route::get('/profile', [WorkspaceController::class, 'profile']);
                Route::patch('/profile', [WorkspaceController::class, 'update']);
                Route::get('/sales', [WorkspaceController::class, 'sales']);
                Route::get('/activity', [WorkspaceController::class, 'activity']);
                Route::prefix('employees')->controller(EmployeeController::class)->group(function () {
                    Route::get('/', 'index');
                    Route::get('/new', 'form');
                    Route::post('/', 'save')->middleware('throttle:15,1');
                    Route::get('/{employee}/edit', 'form')->whereNumber('employee');
                    Route::patch('/{employee}', 'save')->whereNumber('employee');
                });
                Route::controller(InventoryController::class)->group(function () {
                    Route::get('/inventory', 'index');
                    Route::post('/inventory/opening', 'opening')->middleware('throttle:30,1');
                    Route::get('/receipts', 'receipts');
                    Route::get('/receipts/new', 'create');
                    Route::post('/receipts', 'store')->middleware('throttle:30,1');
                    Route::get('/receipts/{receipt}', 'show')->whereNumber('receipt');
                });
                Route::prefix('digital-khata')->controller(DigitalKhataController::class)->name('digital.')->group(function () {
                    Route::get('/', 'dashboard')->name('dashboard');
                    Route::get('/accounts/{side}', 'accounts')->whereIn('side', ['customer', 'vendor'])->name('accounts');
                    Route::get('/lookup', 'lookup')->middleware('throttle:120,1');
                    Route::get('/account/{account}', 'report')->whereNumber('account')->name('statement');
                    Route::post('/accounts', 'saveAccount');
                    Route::post('/account/{account}', 'saveAccount')->whereNumber('account');
                    Route::post('/account/{account}/archive', 'archive')->whereNumber('account');
                    Route::post('/account/{account}/message', 'message')->whereNumber('account')->middleware('throttle:15,1');
                    Route::get('/transactions', 'report')->name('transactions');
                    Route::post('/entries', 'record')->middleware('throttle:60,1');
                    Route::post('/entries/{entry}/reverse', 'reverse')->whereNumber('entry');
                    Route::get('/entries/{entry}/evidence', 'evidence')->whereNumber('entry');
                    Route::get('/entries/{entry}/receipt', 'report')->whereNumber('entry');
                    Route::get('/reminders', 'accounts')->name('reminders');
                    Route::get('/reports', 'report')->name('reports');
                    Route::match(['GET', 'POST'], '/settings', 'settings');
                });
                Route::get('/khata', [KhataController::class, 'index']);
                Route::post('/invoices/{invoice}/payments', [KhataController::class, 'store'])->whereNumber('invoice');
                Route::prefix('invoices')->controller(InvoiceController::class)->group(function () {
                    Route::get('/', 'index');
                    Route::get('/new', 'create');
                    Route::post('/', 'store')->middleware('throttle:30,1');
                    Route::get('/{invoice}', 'show')->whereNumber('invoice');
                    Route::get('/{invoice}/logo', 'logo')->whereNumber('invoice');
                });
                Route::controller(CatalogController::class)->group(function () {
                    Route::delete('/catalog/{product}', 'destroy')->whereNumber('product');
                    Route::get('/catalog/{product}/stock', 'history')->whereNumber('product');
                    Route::get('/catalog', 'index');
                    Route::post('/catalog', 'store')->middleware('throttle:30,1');
                    Route::post('/fields', [CatalogSettingsController::class, 'field']);
                    Route::patch('/settings', [CatalogSettingsController::class, 'settings']);
                    Route::get('/catalog/{product}/edit', 'index')->whereNumber('product');
                    Route::patch('/catalog/{product}', 'store')->whereNumber('product')->middleware('throttle:30,1');
                    Route::patch('/fields/{field}', [CatalogSettingsController::class, 'field'])->whereNumber('field');
                    Route::get('/products/{product}/image', 'image')->whereNumber('product');
                    Route::get('/logo', 'logo');
                });
                Route::patch('/', [WorkspaceController::class, 'update']);
            });
        });
        Route::middleware(['verified', 'auth.session'])->group(function () {
            Route::get('/platform/digital-khata', [LedgerAdminController::class, 'index'])->middleware('can:billing');
            Route::post('/platform/digital-khata/{scope}/{id}', [LedgerAdminController::class, 'update'])->middleware('can:billing')->whereNumber('id')->whereIn('scope', ['global', 'plan', 'business']);
            Route::prefix('platform')->middleware('can:billing')->controller(BillingController::class)->group(function () {
                Route::get('/access/{tenant}', [BusinessAccessController::class, 'show'])->whereNumber('tenant');
                Route::post('/access/{tenant}', [BusinessAccessController::class, 'update'])->whereNumber('tenant');
                Route::get('/payment-accounts', 'accounts');
                Route::post('/payment-accounts/{account}', 'save');
                Route::get('/subscriptions', 'queue');
                Route::post('/subscriptions/{id}', 'review')->whereNumber('id');
            });
            Route::prefix('platform/posts')->middleware('can:publish')->controller(BlogController::class)->group(function () {
                Route::get('/', 'manage');
                Route::get('/new', 'editor');
                Route::get('/{post}', 'editor')->whereNumber('post');
                Route::post('/new', 'save');
                Route::post('/{post}', 'save')->whereNumber('post');
            });
            Route::prefix('platform/support')->middleware('can:publish')->controller(SupportAdminController::class)->group(function () {
                Route::get('/', 'index');
                Route::post('/settings', 'settings');
                Route::post('/preview', 'preview')->middleware('throttle:30,1');
                Route::post('/dismiss', 'dismiss');
                Route::get('/articles', 'articles');
                Route::get('/articles/new', 'editor');
                Route::post('/articles/new', 'save');
                Route::get('/articles/{article}', 'editor')->whereNumber('article');
                Route::post('/articles/{article}', 'save')->whereNumber('article');
                Route::delete('/articles/{article}', 'destroy')->whereNumber('article');
                Route::post('/categories', 'category');
                Route::post('/categories/{category}', 'category')->whereNumber('category');
                Route::delete('/categories/{category}', 'destroyCategory')->whereNumber('category');
            });
            Route::prefix('platform/seo')->middleware('can:publish')->controller(SeoAdminController::class)->group(function () {
                Route::get('/', 'index');
                Route::post('/settings', 'settings');
                Route::get('/page', 'edit');
                Route::post('/page', 'save');
            });
            Route::middleware('can:platform')->prefix('platform')->controller(PlatformController::class)->group(function () {
                Route::get('/', 'index');
                Route::post('/review/{tenant}', 'review');
                Route::get('/pages/{slug}', 'edit')->middleware('can:publish');
                Route::post('/pages/{slug}', 'save')->middleware('can:publish');
            });
        });
    });
    Route::get('/platform/inbox', [PublicController::class, 'inbox'])->middleware(['auth', 'verified', 'auth.session', 'can:publish']);
    Route::post('/contact', [PublicController::class, 'contact'])->middleware('throttle:3,10');
    Route::get('/help', [HelpCenterController::class, 'index']);
    Route::get('/help/{category}', [HelpCenterController::class, 'category'])->where('category', '[a-z0-9-]+');
    Route::get('/help/{category}/{slug}', [HelpCenterController::class, 'article'])->where(['category' => '[a-z0-9-]+', 'slug' => '[a-z0-9-]+']);
    Route::prefix('support')->controller(SupportBotController::class)->group(function () {
        Route::get('/bot', 'config')->middleware('throttle:60,1');
        Route::post('/ask', 'ask')->middleware('throttle:support-bot');
        Route::get('/whatsapp', 'whatsapp')->middleware('throttle:30,1');
    });
    Route::get('/sitemap.xml', [PublicController::class, 'sitemap']);
    Route::get('/business/{slug}', [PublicController::class, 'page'])->where('slug', '[a-z-]+-software');
    Route::get('/{slug}', [PublicController::class, 'page'])->where('slug', '[a-z-]+');
});
