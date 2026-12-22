<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ArgoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::post('/midtrans/notification', [MidtransController::class, 'notification'])->name('midtrans.notification');

Route::get('/', [CatalogController::class, 'index'])->name('home');

Route::get('/keranjang', [CartController::class, 'index'])->name('cart');
Route::post('/keranjang', [CartController::class, 'add'])->name('cart.add');
Route::patch('/keranjang/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{id}', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [OrderController::class, 'store'])->name('checkout.store');

Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
Route::get('/pesanan/{order:order_code}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/pesanan/{order:order_code}/bayar', [OrderController::class, 'pay'])->name('orders.pay');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        Route::get('/kategori', [AdminController::class, 'categories'])->name('categories');
        Route::post('/kategori', [AdminController::class, 'categoryStore'])->name('categories.store');
        Route::put('/kategori/{category}', [AdminController::class, 'categoryUpdate'])->name('categories.update');
        Route::delete('/kategori/{category}', [AdminController::class, 'categoryDestroy'])->name('categories.destroy');

        Route::get('/layanan', [AdminController::class, 'services'])->name('services');
        Route::get('/layanan/buat', [AdminController::class, 'serviceForm'])->name('services.create');
        Route::post('/layanan', [AdminController::class, 'serviceStore'])->name('services.store');
        Route::get('/layanan/{service}/edit', [AdminController::class, 'serviceForm'])->name('services.edit');
        Route::put('/layanan/{service}', [AdminController::class, 'serviceUpdate'])->name('services.update');
        Route::delete('/layanan/{service}', [AdminController::class, 'serviceDestroy'])->name('services.destroy');

        Route::post('/layanan/{service}/harga', [AdminController::class, 'priceStore'])->name('prices.store');
        Route::put('/harga/{price}', [AdminController::class, 'priceUpdate'])->name('prices.update');
        Route::delete('/harga/{price}', [AdminController::class, 'priceDestroy'])->name('prices.destroy');

        Route::get('/pesanan', [AdminController::class, 'orders'])->name('orders');
        Route::get('/pesanan/{order:order_code}', [AdminController::class, 'orderShow'])->name('orders.show');

        Route::get('/argo', [ArgoController::class, 'index'])->name('argo');
        Route::post('/argo/mulai', [ArgoController::class, 'start'])->name('argo.start');
        Route::get('/argo/rekam', [ArgoController::class, 'record'])->name('argo.record');
        Route::post('/argo/complete', [ArgoController::class, 'complete'])->name('argo.complete');

        Route::get('/qris', [AdminController::class, 'qris'])->name('qris');
        Route::post('/qris', [AdminController::class, 'qrisStore'])->name('qris.store');
    });
});
