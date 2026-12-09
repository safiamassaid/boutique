<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;
/* ---------- Plan du site pour Google ---------- */
Route::get('/sitemap.xml', function () {
    return response()->view('sitemap', [
        'products' => \App\Models\Product::visible()->latest('updated_at')->get(['slug', 'updated_at']),
        'categories' => \App\Models\Category::active()->ordered()->get(['slug', 'updated_at']),
    ])->header('Content-Type', 'application/xml');
})->name('sitemap');
/* ---------- Site public (français, anglais, arabe) ---------- */
Route::middleware(['shop.locale', 'shop.maintenance'])->group(function () {
    Route::get('/', [SiteController::class, 'home'])->name('home');
    Route::get('/produits', [SiteController::class, 'products'])->name('products');
    Route::get('/produit/{slug}', [SiteController::class, 'product'])->name('product');
    Route::get('/a-propos', [SiteController::class, 'about'])->name('about');
    Route::get('/contact', [SiteController::class, 'contact'])->name('contact');
    Route::post('/contact', [SiteController::class, 'sendContact'])->middleware('throttle:5,1')->name('contact.send');

    /* Panier et commande (désactivables dans Paramètres → Panier & commandes) */
    Route::middleware('shop.cart')->group(function () {
        Route::get('/panier', [CartController::class, 'show'])->name('cart');
        Route::post('/panier/ajouter', [CartController::class, 'add'])->name('cart.add');
        Route::patch('/panier/{product}', [CartController::class, 'update'])->whereNumber('product')->name('cart.update');
        Route::delete('/panier/{product}', [CartController::class, 'remove'])->whereNumber('product')->name('cart.remove');
        Route::delete('/panier', [CartController::class, 'clear'])->name('cart.clear');

        Route::get('/commande', [CheckoutController::class, 'create'])->name('checkout');
        Route::post('/commande', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
        Route::get('/commande/merci', [CheckoutController::class, 'done'])->name('checkout.done');
    });
});

/* ---------- Tableau de bord ---------- */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('connexion', [Admin\AuthController::class, 'showLogin'])->name('login');
        Route::post('connexion', [Admin\AuthController::class, 'login'])->middleware('throttle:6,1');
    });

    Route::middleware('auth')->group(function () {
        Route::post('deconnexion', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('recherche', Admin\SearchController::class)->name('search');
        Route::get('notifications', [Admin\NotificationController::class, 'index'])->name('notifications');

        Route::get('parametres/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('parametres/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::resource('categories', Admin\CategoryController::class)->except('show');
        Route::resource('produits', Admin\ProductController::class)->except('show')
            ->parameters(['produits' => 'product'])->names('products');
        Route::patch('produits/{product}/basculer/{field}', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
        Route::patch('produits/{product}/stock', [Admin\ProductController::class, 'stock'])->name('products.stock');

        Route::get('questions', [Admin\FaqController::class, 'index'])->name('faqs.index');
        Route::post('questions', [Admin\FaqController::class, 'store'])->name('faqs.store');
        Route::get('questions/{faq}/modifier', [Admin\FaqController::class, 'edit'])->name('faqs.edit');
        Route::put('questions/{faq}', [Admin\FaqController::class, 'update'])->name('faqs.update');
        Route::patch('questions/{faq}/basculer', [Admin\FaqController::class, 'toggle'])->name('faqs.toggle');
        Route::patch('questions/{faq}/deplacer/{direction}', [Admin\FaqController::class, 'move'])->name('faqs.move');
        Route::delete('questions/{faq}', [Admin\FaqController::class, 'destroy'])->name('faqs.destroy');

        Route::get('bureaux', [Admin\DeliveryOfficeController::class, 'index'])->name('offices.index');
        Route::post('bureaux', [Admin\DeliveryOfficeController::class, 'store'])->name('offices.store');
        Route::get('bureaux/{office}/modifier', [Admin\DeliveryOfficeController::class, 'edit'])->name('offices.edit');
        Route::put('bureaux/{office}', [Admin\DeliveryOfficeController::class, 'update'])->name('offices.update');
        Route::patch('bureaux/{office}/basculer', [Admin\DeliveryOfficeController::class, 'toggle'])->name('offices.toggle');
        Route::delete('bureaux/{office}', [Admin\DeliveryOfficeController::class, 'destroy'])->name('offices.destroy');

        Route::get('commandes', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('commandes/export.csv', [Admin\OrderController::class, 'export'])->name('orders.export');
        Route::get('commandes/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('commandes/{order}/statut', [Admin\OrderController::class, 'status'])->name('orders.status');
        Route::delete('commandes/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::patch('messages/{message}/non-lu', [Admin\MessageController::class, 'unread'])->name('messages.unread');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        Route::get('mon-compte', [Admin\AccountController::class, 'edit'])->name('account');
        Route::put('mon-compte', [Admin\AccountController::class, 'update'])->name('account.update');
    });
});
