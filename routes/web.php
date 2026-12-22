<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\CategoryAdminController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\ProductAdminController;
use App\Http\Controllers\Admin\PropertyAdminController;
use App\Http\Controllers\Admin\PropertyOptionAdminController;
use App\Http\Controllers\Admin\ReviewImageAdminController;
use App\Http\Controllers\Admin\ReviewModerationAdminController;
use App\Http\Controllers\Admin\ReviewReplyAdminController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ReviewVoteController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// Главная
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [SearchController::class, 'index'])->name('search.results');
Route::get('/search/suggestions', [SearchController::class, 'suggestions'])
    ->name('search.suggestions');

// Каталог (список групп)
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');

// Группа категорий
Route::get('/catalog/{group}', [CatalogController::class, 'group'])->name('catalog.group');

// Категория внутри группы
Route::get('/catalog/{group}/{category}', [CatalogController::class, 'category'])->name('catalog.category');

// Подкатегория
Route::get('/catalog/{group}/{category}/{subcategory}', [CatalogController::class, 'subcategory'])->name('catalog.subcategory');

// Та же подкатегория, но с фильтром бренда в URI
Route::get('/catalog/{group}/{category}/{subcategory}/brand={brands}', [CatalogController::class, 'subcategory'])->name('catalog.subcategory.brand');

// Вариант товара
Route::get('/products/{variant}/reviews', [ProductVariantController::class, 'show'])
    ->name('catalog.variant.reviews')
    ->withTrashed();
Route::get('/products/{variant}', [ProductVariantController::class, 'show'])
    ->name('catalog.variant')
    ->withTrashed();
Route::get('/products/{variant}/reviews/data', [ReviewController::class, 'index'])
    ->name('reviews.index')
    ->withTrashed();
Route::post('/reviews/{review}/vote', [ReviewVoteController::class, 'toggle'])
    ->name('reviews.vote')
    ->middleware(['auth', 'throttle:30,1']);

// Избранное: просмотр доступен гостям, изменение списка — только авторизованным пользователям.
Route::get('/profile/favorites', [FavoriteController::class, 'index'])->name('profile.favorites');

// --- КОРЗИНА (теперь без привязки к модели в маршруте) ---
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart/add/{variant}', [CartController::class, 'add'])->name('cart.add');
Route::put('/cart/update/{id}', [CartController::class, 'update'])->name('cart.update'); // Заменили {item} на {id}
Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove'); // Заменили {item} на {id}
// «умный» маршрут для JS-ЛОГИКИ на странице корзины (установка чебоксов в карточках,массовое удаление выбранных товаров и т.д.)
Route::post('/cart/batch-actions', [CartController::class, 'batchActions'])->name('cart.batch-actions');

// --- ЗАКАЗЫ (вынесли из группы auth, чтобы гости могли покупать) ---
Route::get('/checkout', [OrderController::class, 'checkout'])->name('orders.checkout');
Route::post('/checkout', [OrderController::class, 'store'])->name('orders.store');
Route::get('/thanks/{order}', [OrderController::class, 'thanks'])->name('orders.thanks');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('/search/history/clear', [SearchController::class, 'clearHistory'])
        ->name('search.history.clear');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/phone', [ProfileController::class, 'updatePhone'])
        ->name('profile.phone.update');
    Route::post('/profile/phone/resend', [ProfileController::class, 'resendPhoneChangeCode'])
        ->name('profile.phone.resend');
    Route::post('/profile/phone/cancel', [ProfileController::class, 'cancelPhoneChange'])
        ->name('profile.phone.cancel');
    Route::post('/profile/phone/verify', [ProfileController::class, 'verifyPhoneChange'])
        ->name('profile.phone.verify')
        ->middleware('throttle:10,1');
    Route::post('/profile/email', [ProfileController::class, 'updateEmail'])
        ->name('profile.email.update');
    Route::post('/profile/email/resend', [ProfileController::class, 'resendEmailChangeCode'])
        ->name('profile.email.resend');
    Route::post('/profile/email/cancel', [ProfileController::class, 'cancelEmailChange'])
        ->name('profile.email.cancel');
    Route::post('/profile/email/verify', [ProfileController::class, 'verifyEmailChange'])
        ->name('profile.email.verify')
        ->middleware('throttle:10,1');

    Route::get('/profile/addresses', [ProfileController::class, 'addresses'])->name('profile.addresses');

    // Добавил СЕГОДНЯ!!! маршрут для просмотра юзером СВОИХ ОТЗЫВОВ в СВОЕМ ПРОФИЛЕ
    Route::get('/profile/reviews', [ProfileController::class, 'reviews'])->name('profile.reviews');

    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::get('/profile/orders', [ProfileController::class, 'orders'])->name('profile.orders');
    Route::post('/profile/orders/{order}/request-cancellation', [ProfileController::class, 'requestOrderCancellation'])
        ->name('profile.orders.request-cancellation')
        ->middleware('can:view,order');
    Route::post('/favorites/{variant}/toggle', [FavoriteController::class, 'toggle'])
        ->name('favorites.toggle')
        ->withTrashed();
    Route::delete('/favorites/categories/{category}', [FavoriteController::class, 'deleteCategory'])
        ->name('favorites.category.delete')
        ->withTrashed();
    Route::delete('/favorites/all', [FavoriteController::class, 'deleteAll'])
        ->name('favorites.delete-all');

    Route::get('/profile/orders/{order}', [ProfileController::class, 'order'])->name('profile.order')->middleware('can:view,order');
    Route::post('/products/{variant}/reviews', [ReviewController::class, 'store'])
        ->name('reviews.store')
        ->withTrashed();
    Route::patch('/reviews/{review}/addition', [ReviewController::class, 'addAddition'])
        ->name('reviews.addition');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
        ->name('reviews.destroy');
    Route::post('/profile/address', [AddressController::class, 'store'])->name('profile.address.store');
    Route::delete('/profile/address/{address}', [AddressController::class, 'destroy'])->name('profile.address.delete');
    Route::put('/profile/address/{address}', [AddressController::class, 'update'])->name('profile.address.update');
    Route::patch('/profile/address/{address}/default', [AddressController::class, 'setDefault'])->name('profile.address.default');

});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // Route::get('/', fn() => view('admin.dashboard'))->name('dashboard');
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('products', ProductAdminController::class);
    Route::patch('/products/{product}/toggle-active', [ProductAdminController::class, 'toggleActive'])
        ->name('products.toggle-active');
    Route::post('/products/{product:slug}/restore', [ProductAdminController::class, 'restore'])->name('products.restore');
    Route::delete('/products/{product:slug}/force-delete', [ProductAdminController::class, 'forceDelete'])->name('products.force-delete');
    //    Route::delete('/products/image/{image}', [ProductAdminController::class, 'deleteImage'])->name('products.image.delete');

    Route::patch('/categories/{category}/toggle-active', [CategoryAdminController::class, 'toggleActive'])
        ->name('categories.toggle-active');
    Route::resource('categories', CategoryAdminController::class);

    Route::resource('properties', PropertyAdminController::class);
    Route::post('/properties/{property}/restore', [PropertyAdminController::class, 'restore'])
        ->name('properties.restore');

    Route::get('/properties/{property}/options/create', [PropertyOptionAdminController::class, 'create'])
        ->name('properties.options.create');
    Route::post('/properties/{property}/options', [PropertyOptionAdminController::class, 'store'])
        ->name('properties.options.store');
    Route::get('/properties/{property}/options/{option}/edit', [PropertyOptionAdminController::class, 'edit'])
        ->name('properties.options.edit');
    Route::put('/properties/{property}/options/{option}', [PropertyOptionAdminController::class, 'update'])
        ->name('properties.options.update');
    Route::delete('/properties/{property}/options/{option}', [PropertyOptionAdminController::class, 'destroy'])
        ->name('properties.options.destroy');
    Route::post('/properties/{property}/options/{option}/restore', [PropertyOptionAdminController::class, 'restore'])
        ->name('properties.options.restore');

    Route::get('/property-options', [PropertyOptionAdminController::class, 'index'])
        ->name('property-options.index');
    Route::get('/property-options/create', [PropertyOptionAdminController::class, 'mainCreate'])
        ->name('property-options.create');
    Route::post('/property-options', [PropertyOptionAdminController::class, 'mainStore'])
        ->name('property-options.store');
    Route::get('/property-options/{option}/edit', [PropertyOptionAdminController::class, 'mainEdit'])
        ->name('property-options.edit');
    Route::put('/property-options/{option}', [PropertyOptionAdminController::class, 'mainUpdate'])
        ->name('property-options.update');
    Route::delete('/property-options/{option}', [PropertyOptionAdminController::class, 'mainDestroy'])
        ->name('property-options.destroy');
    Route::post('/property-options/{option}/restore', [PropertyOptionAdminController::class, 'mainRestore'])
        ->name('property-options.restore');

    Route::resource('orders', OrderAdminController::class)->only(['index', 'show']);
    Route::patch('/orders/{order}/transition', [OrderAdminController::class, 'transition'])
        ->name('orders.transition');

    // Добавил сегодня маршруты для админки по модерации отзывов
    Route::get('/reviews', [ReviewModerationAdminController::class, 'index'])->name('reviews.index');

    Route::patch('/reviews/{review}/moderation', [ReviewModerationAdminController::class, 'update'])
        ->name('reviews.moderation.update');
    Route::patch('/reviews/{review}/addition/moderation', [ReviewModerationAdminController::class, 'updateAddition'])
        ->name('reviews.addition-moderation.update');
    Route::delete('/reviews/{review}', [ReviewModerationAdminController::class, 'destroy'])
        ->name('reviews.destroy');
    Route::patch('/reviews/{review}/restore', [ReviewModerationAdminController::class, 'restore'])
        ->name('reviews.restore')
        ->withTrashed();
    Route::delete('/reviews/{review}/force-delete', [ReviewModerationAdminController::class, 'forceDelete'])
        ->name('reviews.force-delete')
        ->withTrashed();
    Route::delete('/reviews/{review}/addition', [ReviewModerationAdminController::class, 'deleteAddition'])
        ->name('reviews.addition.destroy');
    Route::patch('/reviews/{review}/addition/restore', [ReviewModerationAdminController::class, 'restoreAddition'])
        ->name('reviews.addition.restore');
    Route::post('/reviews/{review}/reply', [ReviewReplyAdminController::class, 'store'])->name('reviews.reply.store');
    Route::put('/reviews/{review}/reply', [ReviewReplyAdminController::class, 'update'])->name('reviews.reply.update');
    Route::delete('/reviews/{review}/reply', [ReviewReplyAdminController::class, 'destroy'])->name('reviews.reply.destroy');
    Route::patch('/reviews/{review}/reply/restore', [ReviewReplyAdminController::class, 'restore'])
        ->name('reviews.reply.restore');
    Route::post('/reviews/{review}/images', [ReviewImageAdminController::class, 'store'])->name('reviews.images.store');
    Route::put('/reviews/{review}/images/{image}', [ReviewImageAdminController::class, 'update'])->name('reviews.images.update');
    Route::delete('/reviews/{review}/images/{image}', [ReviewImageAdminController::class, 'destroy'])->name('reviews.images.destroy');
    Route::patch('/reviews/{review}/images/{image}/restore', [ReviewImageAdminController::class, 'restore'])
        ->name('reviews.images.restore')
        ->withTrashed();
});

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);

Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register']);

Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])
    ->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])
    ->name('password.email');

Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])
    ->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
    ->name('password.update');

Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['auth', 'signed'])
    ->name('verification.verify');

Route::post('/email/send', [EmailVerificationController::class, 'send'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');
