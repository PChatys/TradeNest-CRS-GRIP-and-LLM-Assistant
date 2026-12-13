<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\API\RestApiProductController;
use App\Http\Controllers\API\SellerShopController;

Route::get('/', function () {
    return Inertia::render('Index', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'flash' => [
            'success' => session('success'),
            'error' => session('error'),
        ],
    ]);
});

Route::get('/dashboard', function () {
    $user = auth()->user();

    if ($user && $user->type === 2) {
        return redirect()->route('shop.index');
    }
    return Inertia::render('Index');
})->middleware(['auth', 'verified'])->name('dashboard');


Route::middleware('auth')->group(function () {
    Route::get('/moje-konto', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/moje-konto', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/moje-konto', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/moje-konto/wiadomosci', function () {  
    if (!auth()->check()) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('UserMessages');
})->name('profile.messages');

Route::get('/moje-konto/ulubione', function () {  
    if (!auth()->check()) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('UserFavorites');
})->name('profile.favorites');

Route::get('/moje-konto/zamowienia', function () {  
    if (!auth()->check()) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('UserOrders');
})->name('profile.orders');

// ---------------------------- Products list---------------------------- //
Route::get('/produkty', function () {    
    if (auth()->check() && auth()->user()->type === 2) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('Products');
})->name('products.index');

Route::get('/produkty/{categoryName}', function (){
    if (auth()->check() && auth()->user()->type === 2) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('Products');
});

// ---------------------------- Product detail---------------------------- //
Route::get('/produkt/{productName}/{productId}', function ($productName, $productId) {
    if (auth()->check() && auth()->user()->type === 2) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('ProductDetail', [
        'productName' => $productName,
        'productId' => $productId
    ]);
})->name('product');

// ---------------------------- My shop---------------------------- //
Route::get('/sklep/produkty', function () {    
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShop');
})->middleware(['auth', 'verified'])->name('shop.index');

Route::get('/sklep/opinie', function () {    
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShopOpinions');
})->middleware(['auth', 'verified'])->name('shop.opinions');

Route::get('/sklep/nagrody', function () {    
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShopPrizes');
})->middleware(['auth', 'verified'])->name('shop.prizes');

Route::get('/sklep/zamowienia', function () {    
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShopOrders');
})->middleware(['auth', 'verified'])->name('shop.orders');

Route::get('/sklep/statystyki', function () {    
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShopStatistics');
})->middleware(['auth', 'verified'])->name('shop.statistics');

Route::get('/sklep/dodaj-produkt', function () {    
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShopAddProduct');
})->middleware(['auth', 'verified'])->name('shop.addProduct');

Route::get('/sklep/produkty/edytuj/{productId}/{productSlug}', function ($productId) {
    if (auth()->check() && auth()->user()->type === 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('MyShopEditProduct', ['productId' => $productId]);
})->middleware(['auth', 'verified'])->name('shop.editProduct');

// ---------------------------- cart---------------------------- //
Route::get('/koszyk', function () {
    if (!auth()->check() || auth()->user()->type !== 1) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('ShoppingCart', [
        'userId' => auth()->user()->id,
    ]);
})->middleware(['auth', 'verified'])->name('cart');

Route::get('/zamówienie', function () {
    if (auth()->check() && auth()->user()->type === 2) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('DeliveryAndPayment', [
        'userId' =>auth()->user()->id, 
    ]);
})->middleware(['auth', 'verified'])->name('delivery-and-payment');

// ---------------------------- Seller shop---------------------------- //
Route::get('/uzytkownik/{sellerId}/{sellerName}', function ($sellerId, $sellerName) {
    if (auth()->check() && auth()->user()->type === 2) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('SellerShop', ['sellerId' => $sellerId, 'sellerName' => $sellerName]);
})->name('seller.shop');

Route::get('/uzytkownik/{sellerId}/{sellerName}/opinie', function ($sellerId, $sellerName) {
    if (auth()->check() && auth()->user()->type === 2) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('SellerOpinions', ['sellerId' => $sellerId, 'sellerName' => $sellerName]);
})->name('seller.opinions');

// ---------------------------- Admin ---------------------------- //
Route::get('/Admin', function () {    
    if (auth()->check() && auth()->user()->type !== 4) {
        return Inertia::render('NotFound');
    }
    return Inertia::render('AdminPanel');
})->middleware(['auth', 'verified'])->name('admin.index');

Route::fallback(function () {
    return Inertia::render('NotFound');
});




// Payment routes
use App\Http\Controllers\PaymentController;

Route::get('/payment', [PaymentController::class, 'createPayment'])->name('payment.create');
Route::post('/payment/notify', [PaymentController::class, 'notify'])->name('payment.notify');
Route::get('/payment/success', [PaymentController::class, 'success'])->name('payment.success');
Route::get('/payment/status', function () {
    return Inertia::render('PaymentStatus', [
        'status' => session('status'),
        'orderId' => session('orderId'),
        'message' => session('message'),
    ]);
})->name('payment.status');


Route::get('/order/confirm_order' , function()
{
    return Inertia::render('ConfirmOrder', 
    [
        'status' => session('status'),
        'orderId' => session('orderId'),
        'message' => session('message'),
    ]);
})->name('order.confirm_order');


Route::get('/get-session', [PaymentController::class, 'getSessionData'])->name('get-session');

require __DIR__.'/auth.php';


