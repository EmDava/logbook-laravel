<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View; // <--- PENTING: Import View
use App\Models\Unit; // <--- PENTING: Import Model Unit
use App\Models\Notification; // Import Notification (untuk fix notif sekalian)
use Illuminate\Support\Facades\Auth; // Import Auth

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 1. SOLUSI ERROR SIDEBAR ($units)
        // Kode ini akan otomatis mengirim $units ke file layouts.sidebar setiap kali dipanggil
        View::composer('layouts.sidebar', function ($view) {
            $view->with('units', Unit::all());
        });

        // 2. SOLUSI NOTIFIKASI NAVBAR (Agar tidak error undefined variable di navbar)
        View::composer('layouts.notification', function ($view) {
            if (Auth::check()) {
                $notifications = Notification::where('author_id', Auth::id())
                                    ->latest()
                                    ->take(5)
                                    ->get();
                $unreadCount = Notification::where('author_id', Auth::id())
                                    ->whereNull('read_at')
                                    ->count();
                
                $view->with('notifications', $notifications)
                     ->with('unreadCount', $unreadCount);
            }
        });
    }
}