<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// --- IMPORT CONTROLLER (Perhatikan Namespace-nya!) ---

// 1. AuthController ada di namespace App\Http\Controllers\Api
use App\Http\Controllers\Api\AuthController;

// 2. Controller lainnya ada di namespace App\Http\Controllers biasa
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\LogbookItemController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ToolController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\UnitController; // Pastikan UnitController ada (minimal standar)

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ====================================================
// 1. PUBLIC ROUTES (Tanpa Login)
// ====================================================
Route::prefix('v1')->group(function () {
    
    // Auth
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    // ====================================================
    // 2. PROTECTED ROUTES (Harus Login / Pakai Token)
    // ====================================================
    Route::middleware('auth:sanctum')->group(function () {
        
        // --- AUTH & PROFILE ---
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);

        // --- DASHBOARD & STATISTICS ---
        Route::get('/logbooks-statistics', [LogbookController::class, 'statistics']);
        
        // --- LOGBOOK SYSTEM ---
        
        // 1. Logbook Header (List & Create)
        Route::get('/logbooks', [LogbookController::class, 'apiIndex']); // List dengan filter
        
        // Create Logbook (Butuh unit_id)
        Route::post('/units/{unit_id}/logbooks', [LogbookController::class, 'store']);
        
        // Approve & Delete Logbook (Butuh unit_id & logbook_id sesuai controller)
        Route::post('/units/{unit_id}/logbooks/{logbook_id}/approve', [LogbookController::class, 'approve']);
        Route::delete('/units/{unit_id}/logbooks/{logbook_id}', [LogbookController::class, 'destroy']);

        // 2. Logbook Items (Detail Pekerjaan)
        // Grouping ini PENTING karena Controller LogbookItem mewajibkan parameter {unit_id} dan {logbook_id}
        Route::prefix('units/{unit_id}/logbooks/{logbook_id}')->group(function () {
            Route::get('/items', [LogbookItemController::class, 'index']);      // List Items per Logbook
            Route::post('/items', [LogbookItemController::class, 'store']);     // Tambah Item
            Route::put('/items/{item_id}', [LogbookItemController::class, 'update']); // Edit Item
            Route::delete('/items/{item_id}', [LogbookItemController::class, 'destroy']); // Hapus Item
        });

        // 3. Logbook Khusus Teknisi (Untuk Dashboard HP Teknisi)
        Route::get('/logbook-items/by-teknisi', [LogbookItemController::class, 'getByTeknisi']);
        Route::get('/teknisi-summary', [LogbookItemController::class, 'teknisiSummary']);

        // --- USER MANAGEMENT ---
        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{id}', [UserController::class, 'edit']); // Ambil detail user
        Route::post('/users', [UserController::class, 'store']); // Create User
        Route::put('/users/{id}', [UserController::class, 'update']); // Update User
        Route::delete('/users/{id}', [UserController::class, 'destroy']); // Delete User
        
        // Helper User Data
        Route::get('/technicians', [UserController::class, 'technicians']); // Dropdown Teknisi
        Route::get('/positions', [UserController::class, 'positions']);     // Dropdown Jabatan

        // --- NOTIFICATIONS ---
        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
            Route::post('/', [NotificationController::class, 'store']); // Kirim notif manual
            Route::patch('/{notification}/read', [NotificationController::class, 'markAsRead']);
            Route::patch('/read-all', [NotificationController::class, 'markAllAsRead']);
            Route::delete('/{id}', [NotificationController::class, 'destroy']);
        });

        // --- DATA MASTER (TOOLS & POSITIONS) ---
        // Menggunakan POST untuk save/update sesuai logika Controller hybrid yang sudah dibuat
        
        // Tools
        Route::get('/tools', [ToolController::class, 'index']);
        Route::post('/tools/save', [ToolController::class, 'update']);   // Handle Create & Update
        Route::post('/tools/delete', [ToolController::class, 'delete']); // Handle Delete

        // Positions
        Route::get('/positions-list', [PositionController::class, 'index']); // Pakai index() PositionController
        Route::post('/positions/save', [PositionController::class, 'update']); 
        Route::post('/positions/delete', [PositionController::class, 'delete']);
        
        // Units
        Route::apiResource('units', UnitController::class); // Standar Resource Controller
    });
});