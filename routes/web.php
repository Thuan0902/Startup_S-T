<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminPaymentOrderController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MongoAdminController;
use App\Http\Controllers\MongoCommentController;
use App\Http\Controllers\MarketplaceImportController;
use App\Http\Controllers\OccasionController;
use App\Http\Controllers\PageContentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PriceSyncController;
use App\Http\Controllers\PostingPlanController;
use App\Http\Controllers\DocumentImportController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UsersController;
use App\Models\Article;
use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/center', [HomeController::class, 'index']);

Route::get('/search', function () {
    $search = trim((string) request('q', ''));

    $products = collect();
    $articles = collect();
    $occasions = collect();

    if ($search !== '') {
        $products = Product::with(['category', 'occasion', 'marketplaceOffers'])
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('advantages', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('occasion', function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%");
                    });
            })
            ->latest()
            ->take(12)
            ->get();

        $articles = Article::with(['category', 'categories', 'images', 'occasion', 'user'])
            ->where('status', 1)
            ->where('approval_status', 'approved')
            ->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('categories', function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('occasion', function ($subQuery) use ($search) {
                        $subQuery->where('name', 'like', "%{$search}%");
                    });
            })
            ->latest()
            ->take(8)
            ->get();

        $occasions = Occasion::where('status', 1)
            ->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->take(12)
            ->get();
    }

    return view('search', compact('search', 'products', 'articles', 'occasions'));
})->name('search');


Route::get('/about', function () {
    return redirect()->route('occasions');
})->name('about');
Route::get('/plans', [PostingPlanController::class, 'index'])->name('plans.index');

// placeholder routes for other menu items
Route::get('/services', [UserProfileController::class, 'show'])->name('services');
Route::get('/profile/{user?}', [UserProfileController::class, 'show'])->name('profile')->middleware('auth');
Route::put('/profile', [UserProfileController::class, 'updateProfile'])->name('profile.update')->middleware('auth');
Route::get('/shared-favorites/{token}', [FavoriteController::class, 'shared'])->name('favorites.shared');

Route::middleware('auth')->group(function () {
    Route::post('/favorites', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/favorites/{favorite}', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::post('/favorites/share-link', [FavoriteController::class, 'createShareLink'])->name('favorites.share');
    Route::post('/plans/{plan}/checkout', [PaymentController::class, 'checkout'])->name('plans.checkout');
    Route::get('/payments/vietqr/{orderId}', [PaymentController::class, 'showVietQr'])->name('payments.vietqr.show');
    Route::post('/payments/vietqr/{orderId}/submit-transfer', [PaymentController::class, 'submitTransfer'])->name('payments.vietqr.submit');
    Route::get('/user/create-article', [UserProfileController::class, 'createArticle'])->name('user.create-article');
    Route::post('/user/store-article', [UserProfileController::class, 'storeArticle'])->name('user.store-article');
    Route::get('/user/create-product', [UserProfileController::class, 'createProduct'])->name('user.create-product');
    Route::post('/user/store-product', [UserProfileController::class, 'storeProduct'])->name('user.store-product');
    Route::get('/user/articles/{article}/edit', [UserProfileController::class, 'editArticle'])->name('user.articles.edit');
    Route::put('/user/articles/{article}', [UserProfileController::class, 'updateArticle'])->name('user.articles.update');
    Route::delete('/user/articles/{article}', [UserProfileController::class, 'deleteArticle'])->name('user.articles.delete');
    Route::get('/user/products/{product}/edit', [UserProfileController::class, 'editProduct'])->name('user.products.edit');
    Route::put('/user/products/{product}', [UserProfileController::class, 'updateProduct'])->name('user.products.update');
    Route::delete('/user/products/{product}', [UserProfileController::class, 'deleteProduct'])->name('user.products.delete');
});
Route::view('/portfolio', 'portfolio')->name('portfolio');
Route::get('/team', function () {
    $categoryFilter = request('category');
    $occasionFilter = request('occasion');

    $products = Product::with(['category', 'occasion', 'marketplaceOffers'])
        ->where('status', 1)
        ->where('approval_status', 'approved')
        ->when($categoryFilter, function ($query, $categoryFilter) {
            $query->where('category_id', $categoryFilter);
        })
        ->when($occasionFilter, function ($query, $occasionFilter) {
            $query->where('occasion_id', $occasionFilter);
        })
        ->latest()
        ->take(24)
        ->get();

    return view('team', [
        'categories' => Category::orderBy('name')->get(),
        'occasions' => Occasion::orderBy('name')->get(),
        'products' => $products,
    ]);
})->name('team');
Route::get('/occasions', function () {
    $categoryFilter = request('category');
    $occasionFilter = request('occasion');

    $categories = Category::where('status', 1)
        ->orderBy('id', 'asc')
        ->get();

    $occasions = Occasion::where('status', 1)
        ->orderBy('name')
        ->get();

    $articles = Article::with(['category', 'categories', 'occasion', 'images'])
        ->where('status', 1)
        ->where('approval_status', 'approved')
        ->when($categoryFilter, function ($query, $categoryFilter) {
            $query->where('category_id', $categoryFilter);
        })
        ->when($occasionFilter, function ($query, $occasionFilter) {
            $query->where('occasion_id', $occasionFilter);
        })
        ->latest()
        ->get();

    $products = Product::with(['category', 'occasion', 'marketplaceOffers'])
        ->where('status', 1)
        ->where('approval_status', 'approved')
        ->when($categoryFilter, function ($query, $categoryFilter) {
            $query->where('category_id', $categoryFilter);
        })
        ->when($occasionFilter, function ($query, $occasionFilter) {
            $query->where('occasion_id', $occasionFilter);
        })
        ->latest()
        ->take(20)
        ->get();

    return view('occasions', compact('categories', 'occasions', 'articles', 'products'));
})->name('occasions');
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/article/{article}', [ArticleController::class, 'show'])->name('article.show');
Route::get('/article/{article}/comments', [MongoCommentController::class, 'index'])->name('mongo.comments.index');
Route::get('/product/{product}', [ProductReviewController::class, 'show'])->name('product.show');

Route::middleware('auth')->group(function () {
    Route::post('/article/{article}/comments', [MongoCommentController::class, 'store'])->name('mongo.comments.store');
    Route::put('/mongo/comments/{commentId}', [MongoCommentController::class, 'update'])->name('mongo.comments.update');
    Route::delete('/mongo/comments/{commentId}', [MongoCommentController::class, 'destroy'])->name('mongo.comments.destroy');

    Route::post('/product/{product}/reviews', [ProductReviewController::class, 'store'])->name('mongo.reviews.store');
    Route::put('/mongo/reviews/{reviewId}', [ProductReviewController::class, 'update'])->name('mongo.reviews.update');
    Route::delete('/mongo/reviews/{reviewId}', [ProductReviewController::class, 'destroy'])->name('mongo.reviews.destroy');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisterController::class, 'index'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::get('/admin/payment-orders', [AdminPaymentOrderController::class, 'index'])->name('admin.payment-orders');
    Route::get('/admin/payment-settings', [AdminPaymentOrderController::class, 'bankSettings'])->name('admin.payment-settings');
    Route::put('/admin/payment-settings', [AdminPaymentOrderController::class, 'updateBankSettings'])->name('admin.payment-settings.update');
    Route::post('/admin/payment-orders/{order}/approve', [AdminPaymentOrderController::class, 'approveTransfer'])->name('admin.payment-orders.approve');
    Route::post('/admin/payment-orders/{order}/reject', [AdminPaymentOrderController::class, 'rejectTransfer'])->name('admin.payment-orders.reject');
    Route::post('/admin/payment-orders/{order}/refund', [AdminPaymentOrderController::class, 'recordRefund'])->name('admin.payment-orders.refund');
    Route::get('/admin/content', [AdminController::class, 'content'])->name('admin.content');
    Route::post('/admin/page-content', [PageContentController::class, 'update'])->name('admin.page-content.update');

    Route::get('/category', [CategoryController::class, 'index'])->name('category');
    Route::post('/category', [CategoryController::class, 'store'])->name('category.store');
    Route::put('/category/{category}', [CategoryController::class, 'update'])->name('category.update');
    Route::delete('/category/{category}', [CategoryController::class, 'destroy'])->name('category.destroy');

    Route::get('/occasion', [OccasionController::class, 'index'])->name('occasion');
    Route::post('/occasion', [OccasionController::class, 'store'])->name('occasion.store');
    Route::put('/occasion/{occasion}', [OccasionController::class, 'update'])->name('occasion.update');
    Route::delete('/occasion/{occasion}', [OccasionController::class, 'destroy'])->name('occasion.destroy');

    Route::get('/article', [ArticleController::class, 'index'])->name('article');
    Route::post('/article', [ArticleController::class, 'store'])->name('article.store');
    Route::put('/article/{article}', [ArticleController::class, 'update'])->name('article.update');
    Route::delete('/article/{article}', [ArticleController::class, 'destroy'])->name('article.destroy');

    Route::get('/products', [ProductsController::class, 'index'])->name('products');
    Route::post('/products', [ProductsController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductsController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductsController::class, 'destroy'])->name('products.destroy');
    Route::post('/products/{product}/marketplace-import', [MarketplaceImportController::class, 'store'])->name('products.marketplace-import');
    Route::get('/admin/price-sync', [PriceSyncController::class, 'index'])->name('admin.price-sync');
    Route::post('/admin/price-sync/dispatch', [PriceSyncController::class, 'dispatchAll'])->name('admin.price-sync.dispatch');
    Route::post('/admin/price-sync/offers/{offer}/dispatch', [PriceSyncController::class, 'dispatchOffer'])->name('admin.price-sync.offer');
    Route::post('/admin/price-sync/offers/{offer}/toggle', [PriceSyncController::class, 'toggleTracking'])->name('admin.price-sync.toggle');

    Route::get('/admin/import', [DocumentImportController::class, 'index'])->name('admin.import');
    Route::post('/admin/import/preview', [DocumentImportController::class, 'preview'])->name('admin.import.preview');
    Route::post('/admin/import/commit', [DocumentImportController::class, 'commit'])->name('admin.import.commit');

    Route::get('/users', [UsersController::class, 'index'])->name('users');
    Route::post('/users/{user}/toggle-vip', [UsersController::class, 'toggleVip'])->name('users.toggle-vip');

    // Approval routes
    Route::post('/article/{article}/approve', [AdminController::class, 'approveArticle'])->name('article.approve');
    Route::post('/article/{article}/reject', [AdminController::class, 'rejectArticle'])->name('article.reject');
    Route::post('/products/{product}/approve', [AdminController::class, 'approveProduct'])->name('products.approve');
    Route::post('/products/{product}/reject', [AdminController::class, 'rejectProduct'])->name('products.reject');
    Route::put('/users/{user}', [UsersController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UsersController::class, 'destroy'])->name('users.destroy');

    Route::prefix('admin/mongodb')->name('admin.mongodb.')->group(function () {
        Route::get('/reviews', [MongoAdminController::class, 'reviews'])->name('reviews');
        Route::get('/comments', [MongoAdminController::class, 'comments'])->name('comments');
        Route::get('/activities', [MongoAdminController::class, 'activities'])->name('activities');
    });
});

// Analytics tracking routes (web middleware for session, Auth::id(), and CSRF)
Route::middleware(['throttle:api'])->prefix('api/analytics')->group(function () {
    Route::post('/record-click', [AnalyticsController::class, 'recordClick']);
    Route::post('/start-session', [AnalyticsController::class, 'startSession']);
    Route::post('/end-session', [AnalyticsController::class, 'endSession']);
});

// Admin Analytics API routes (supports both web session cookies and Sanctum bearer tokens)
Route::middleware(['auth:sanctum', 'admin', 'throttle:api'])->prefix('api/analytics')->group(function () {
    Route::get('/daily-stats', [AnalyticsController::class, 'getDailyStats']);
    Route::get('/stats', [AnalyticsController::class, 'getStats']);
    Route::get('/three-day-stats', [AnalyticsController::class, 'getThreeDayStats']);
    Route::get('/export-daily', [AnalyticsController::class, 'exportDailyData']);
});

// Google OAuth Routes
Route::get('/auth/google', [LoginController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback'])->name('auth.google.callback');
