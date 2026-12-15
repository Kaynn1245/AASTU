<?php

use App\Http\Controllers\{AuthController, CartController, CheckoutController, CollectionController, HomeController, PageController, ProductController, SearchController};
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/collections/all', [CollectionController::class, 'index'])->name('collections.all');
Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/{key}', [CartController::class, 'update'])->where('key', '[A-Za-z0-9_-]+')->name('cart.update');
Route::delete('/cart/{key}', [CartController::class, 'remove'])->where('key', '[A-Za-z0-9_-]+')->name('cart.remove');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/checkout/success/{number}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/checkout/pay/{number}', [CheckoutController::class, 'pay'])->name('checkout.pay');
Route::get('/checkout/pay/{number}/status', [CheckoutController::class, 'status'])->middleware('throttle:40,1')->name('checkout.status');
Route::post('/payway/callback', [CheckoutController::class, 'callback'])->name('payway.callback');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/policy', [PageController::class, 'policy'])->name('policy');
Route::get('/payment-method', [PageController::class, 'payment'])->name('payment');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');