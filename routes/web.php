<?php

use App\Livewire\Admin\UserManagement;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\ClubApp;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', ClubApp::class)->name('home');
    Route::get('/sales', ClubApp::class)->defaults('section', 'sales')->name('sales');
    Route::get('/members', ClubApp::class)->defaults('section', 'members')->name('members');
    Route::get('/inventory', ClubApp::class)->defaults('section', 'stock')->name('inventory');
    Route::get('/reports', ClubApp::class)->defaults('section', 'reports')->name('reports');
    Route::get('/account', ClubApp::class)->defaults('section', 'profile')->name('profile');
    Route::get('/settings', ClubApp::class)
        ->defaults('section', 'settings')
        ->middleware('can:manage-users')
        ->name('settings');
    Route::get('/admin/users', UserManagement::class)
        ->middleware('can:manage-users')
        ->name('admin.users');
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
