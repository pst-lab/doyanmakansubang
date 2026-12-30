<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerMenuController;
use App\Http\Controllers\KasirController;
use App\Http\Controllers\RealtimeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Pelanggan (Public — Tanpa Login, Langsung ke Menu)
|--------------------------------------------------------------------------
*/
Route::get('/', [CustomerMenuController::class, 'index'])->name('home');
Route::get('/menu', [CustomerMenuController::class, 'index'])->name('customer.menu');
Route::post('/orders', [CustomerMenuController::class, 'storeOrder'])->name('customer.orders.store');
Route::get('/lacak', [CustomerMenuController::class, 'trackSearch'])->name('customer.track.search');
Route::get('/lacak/{orderCode}', [CustomerMenuController::class, 'track'])->name('customer.track');
Route::get('/realtime/customer', [RealtimeController::class, 'customerPulse'])->name('realtime.customer');

/*
|--------------------------------------------------------------------------
| Autentikasi Staf (Khusus Admin & Kasir)
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Portal Kasir Real-Time (Wajib Login: Role Kasir atau Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:kasir,admin'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', [KasirController::class, 'index'])->name('pos');
    Route::get('/realtime', [RealtimeController::class, 'kasirFeed'])->name('realtime');
    Route::post('/orders', [KasirController::class, 'storeWalkInOrder'])->name('orders.store');
    Route::patch('/orders/{order}/status', [KasirController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/payment', [KasirController::class, 'confirmPayment'])->name('orders.payment');
    Route::get('/orders/{order}/receipt', [KasirController::class, 'receipt'])->name('orders.receipt');
    Route::patch('/tables/{table}', [KasirController::class, 'toggleTable'])->name('tables.toggle');
    Route::patch('/menu/{menuItem}/toggle', [KasirController::class, 'toggleMenuAvailability'])->name('menu.toggle');
});

/*
|--------------------------------------------------------------------------
| Portal Admin Studio (Wajib Login: Khusus Role Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/realtime', [RealtimeController::class, 'adminFeed'])->name('realtime');

    Route::get('/menu', [AdminController::class, 'menuIndex'])->name('menu');
    Route::post('/menu', [AdminController::class, 'storeMenu'])->name('menu.store');
    Route::put('/menu/{menuItem}', [AdminController::class, 'updateMenu'])->name('menu.update');
    Route::patch('/menu/{menuItem}/toggle', [AdminController::class, 'toggleMenu'])->name('menu.toggle');
    Route::delete('/menu/{menuItem}', [AdminController::class, 'destroyMenu'])->name('menu.destroy');

    Route::get('/orders', [AdminController::class, 'ordersIndex'])->name('orders');
    Route::get('/orders/export', [AdminController::class, 'exportOrdersCsv'])->name('orders.export');

    Route::get('/users', [AdminController::class, 'usersIndex'])->name('users');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::patch('/users/{user}/toggle', [AdminController::class, 'toggleUserActive'])->name('users.toggle');
});
