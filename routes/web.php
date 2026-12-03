<?php

use App\Http\Controllers\Backend\categoryController;
use App\Http\Controllers\Backend\logo;
use App\Http\Controllers\Backend\logoController;
use App\Http\Controllers\Backend\newsController;
use App\Http\Controllers\Backend\productController;
use App\Http\Controllers\Backend\userController;
use App\Http\Controllers\frontend\homeController;
use App\Http\Controllers\frontend\newsController as FrontendNewsController;
use App\Http\Controllers\frontend\productController as FrontendProductController;
use App\Http\Controllers\frontend\shopController;
use App\Http\Controllers\frontend\userController as FrontendUserController;
use App\Http\Controllers\frontend\SandboxPaymentController;
use App\Http\Controllers\frontend\CartController;
use App\Http\Controllers\Backend\PaymentTransactionController;
use App\Models\Shopping;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/




//auth


Route::controller(userController::class)->group(function(){
    Route::get('/signup','Register')->name('signup');
    Route::post('/signup-submit','RegisterSubmit')->name('signup-submit');
    Route::get('/signin','SignIn')->name('login');
    Route::post('/signin-submit','SignInSubmit')->name('signin-submit');
    Route::get('/admin/logout','Logout')->name('admin-logout');
    Route::get('/edit-profile/{user}','editProfile')->name('edit-profile');
    Route::post('/edit-profile-submit/{user}','editProfileSubmit')->name('edit-profile-submit');

});
Route::middleware(['auth', 'admin'])->group(function(){
    Route::get('/admin/payment-transactions', [PaymentTransactionController::class, 'index'])->name('admin.payments.index');
    Route::post('/admin/payment-transactions/{order}/refresh', [PaymentTransactionController::class, 'refresh'])->name('admin.payments.refresh');
    Route::get('/admin',function(){
        return view('Backend.master');
    });
    Route::controller(logoController::class)->group(function(){
        Route::get('/list-logo','listLogo')->name('list-logo');
        Route::get('/add-logo','addLogo')->name('add-logo');
        Route::post('/add-logo-submit','addLogoSubmit')->name('add-logo-submit');
        Route::get('/edit-logo/{logo}','editLogo')->name('edit-logo');
        Route::post('/edit-logo-submit/{logo}','editLogoSubmit')->name('edit-logo-submit');
        Route::post('/delete-logo','deleteLogo')->name('delete-logo');

    });
    Route::controller(productController::class)->group(function(){
        Route::get('/list-product','listProduct')->name('list-product');
        Route::get('/add-product','addProduct')->name('add-product');
        Route::post('/add-product-submit','addProductSubmit')->name('add-product-submit');
        Route::get('/edit-product/{product}','editProduct')->name('edit-product');
        Route::post('/edit-product-submit/{product}','editProductSubmit')->name('edit-product-submit');
        Route::post('/delete-product','deleteProduct')->name('delete-product');

    });
    Route::controller(categoryController::class)->group(function(){
        Route::get('/list-category','listCategory')->name('list-category');
        Route::get('/add-category','addCategory')->name('add-category');
        Route::post('/add-category-submit','addCategorySubmit')->name('add-category-submit');
        Route::get('/edit-category/{category}','editCategory')->name('edit-category');
        Route::post('/edit-category-submit/{category}','editCategorySubmit')->name('edit-category-submit');
        Route::post('/delete-category','deleteCategory')->name('delete-category');
    });



});
Route::controller(newsController::class)->group(function(){
    Route::get('/list-news','listNews')->name('list-news');
    Route::get('/add-news','addNews')->name('add-news');
    Route::post('/add-news-submit','addNewsSubmit')->name('add-news-submit');
    Route::get('/edit-news/{news}','editNews')->name('edit-news');
    Route::post('/edit-news-submit/{news}','editNewsSubmit')->name('edit-news-submit');
    Route::post('/delete-news','deleteNews')->name('delete-news');


});
Route::controller(FrontendProductController::class)->group(function(){


    Route::get('/product/{product}','product')->name('product');
    Route::get('/buy-product/{product}','buyProduct')->name('buy-product');

    Route::get('/search-product','searchProduct')->name('search-product');
});
Route::post('/buy-product-submit/{product}', [SandboxPaymentController::class, 'create'])->name('buy-product-submit');
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/{product}', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/{product}/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/{product}/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart-checkout', [CartController::class, 'checkout'])->name('cart.checkout');
Route::get('/sandbox-orders', [SandboxPaymentController::class, 'index'])->name('sandbox-orders.index');
Route::get('/sandbox-orders/{order}', [SandboxPaymentController::class, 'show'])->name('sandbox-orders.show');
Route::post('/sandbox-orders/{order}/retry', [SandboxPaymentController::class, 'retry'])->name('sandbox-orders.retry');
Route::get('/sandbox-orders/{order}/status', [SandboxPaymentController::class, 'status'])->middleware('throttle:60,1')->name('sandbox-orders.status');
Route::controller(FrontendNewsController::class)->group(function(){
    Route::get('/get-news','getAllNews')->name('get-news');
    Route::get('/news-detail/{news}','newDetail')->name('news-detail');
});
Route::controller(shopController::class)->group(function(){
    Route::get('/shop','getShop')->name('shop');
});
Route::controller(homeController::class)->group(function(){
    Route::get('/','getAllPro')->name('getall');
});
Route::controller(FrontendUserController::class)->group(function(){
    Route::get('/frontend-login','FrontendLogin')->name('frontend-login');
    Route::post('/frontend-login-submit','FrontendLoginSubmit')->name('frontend-login-submit');
    Route::get('/frontend-register','FrontendRegister')->name('frontend-register');
    Route::post('/frontend-register-submit','FrontendRegisterSubmit')->name('frontend-register-submit');
    Route::post('/frontend-logout','FrontendLogout')->name('frontend-logout');
});
Route::get('/news',function(){
    return view('frontend.news');
});

