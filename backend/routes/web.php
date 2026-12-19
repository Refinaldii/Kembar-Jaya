<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;
    use App\Models\Order;

Route::get('/', [PublicController::class, 'index'])->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/products', [PublicController::class, 'products'])->name('products.index');
    Route::get('/product/{id}', [PublicController::class, 'product'])->name('products.show');
    Route::get('/articles', [PublicController::class, 'articles'])->name('articles.index');
    Route::get('/articles/{slugOrId}', [PublicController::class, 'article'])->name('articles.show');

    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add/{id}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/cart/update/{id}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/confirm-payment', [OrderController::class, 'confirmPayment'])->name('orders.confirm-payment');
    Route::get('/orders/{order}/payment-proof', [OrderController::class, 'showPaymentProof'])->name('orders.payment-proof');
    Route::get('/admin/orders/{order}/payment-proof', [OrderController::class, 'downloadPaymentProof'])->name('admin.orders.payment-proof');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/admin/orders/{order}/receipt', function (Order $order) {
    $order->load(['items.product', 'user']);
    return view('orders.receipt', compact('order'));
})->middleware(['auth'])->name('orders.receipt');

require __DIR__.'/auth.php';
