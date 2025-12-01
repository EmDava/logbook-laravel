<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\LogbookItemController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('welcome'));

Route::get('/api-docs', function () {
    $path = resource_path('docs/api_v1.md');
    
    if (!file_exists($path)) {
        abort(404, 'File dokumentasi belum dibuat di resources/docs/api_v1.md');
    }

    return view('api_docs', [
        'content' => Str::markdown(file_get_contents($path))
    ]);
});

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/api-tester', fn () => view('api_tester'));

    // Profile & QR Code
    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile/{user:name}', 'show')->name('profile.show');
        Route::get('/profile/{user:name}/notifications', 'notifications')->name('profile.notifications');
        Route::get('/qr-code/{user:name}', 'generateQrCode')->name('profile.qr');
    });

    // Account Settings
    Route::controller(AccountController::class)->prefix('account')->name('account.')->group(function () {
        Route::get('/settings', 'settings')->name('settings');
        Route::get('/security', 'security')->name('security');
        Route::get('/notifications', 'notifications')->name('notifications');
        Route::patch('/settings/details', 'updateDetails')->name('update.details');
        Route::put('/security/password', 'updatePassword')->name('update.password');
    });

    // Logbook System
    Route::controller(LogbookController::class)
        ->prefix('logbook/{unit_id}/dashboard')
        ->name('logbook.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::get('/{logbook_id}/items', 'items')->name('items');
            Route::get('/edit/{logbook_id}', 'edit')->name('edit');
            Route::put('/update/{logbook_id}', 'update')->name('update');
            Route::delete('/delete/{logbook_id}', 'destroy')->name('destroy');
            Route::put('/approve/{logbook_id}', 'approve')->name('approve');
            Route::get('/{logbook_id}/view', 'show')->name('view');
            Route::get('/{logbook_id}/edit-content', 'editContent')->name('edit.content');
        });

    // Logbook Items
    Route::controller(LogbookItemController::class)
        ->prefix('logbook/{unit_id}/dashboard/{logbook_id}/item')
        ->name('logbook.item.')
        ->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/store', 'store')->name('store');
            Route::get('/{item_id}/edit', 'edit')->name('edit');
            Route::put('/{item_id}', 'update')->name('update');
            Route::delete('/{item_id}', 'destroy')->name('destroy');
        });

    // Management (Tools, Positions, Users)
    Route::prefix('manage')->group(function () {
        
        Route::controller(ToolController::class)->group(function () {
            Route::get('/tools', 'index')->name('tools.index');
            Route::post('/tools/update', 'update');
            Route::post('/tools/delete', 'delete');
        });

        Route::controller(PositionController::class)->group(function () {
            Route::get('/position', 'index')->name('position.index');
            Route::post('/positions/update', 'update')->name('positions.update');
            Route::post('/positions/delete', 'delete')->name('positions.delete');
        });

        Route::controller(UserController::class)->name('users.')->group(function () {
            Route::get('/users', 'index')->name('index');
            Route::get('/users/create', 'create')->name('create');
            Route::post('/users', 'store')->name('store');
            Route::get('/users/{user}', 'show')->name('show');
            Route::get('/users/{user}/edit', 'edit')->name('edit');
            Route::put('/users/{user}', 'update')->name('update');
            Route::delete('/users/{user}', 'destroy')->name('destroy');
        });
    });
	
	Route::controller(\App\Http\Controllers\NotificationController::class)
        ->prefix('notifications')
        ->name('notifications.')
        ->group(function () {
            Route::patch('/mark-all', 'markAllAsRead')->name('markAll');
            Route::get('/{notification}/read', 'markAsRead')->name('read');
        });
});