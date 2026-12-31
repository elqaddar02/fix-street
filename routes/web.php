<?php

use App\Http\Controllers\ReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // withCount('likes') feeds the confirmation badge on each card; without it
    // likes_count is missing and every card silently reads zero.
    $latestReports = Report::with(['category', 'city', 'user', 'visibleComments.user'])
        ->withCount('likes')
        ->latest()
        ->take(6)
        ->get();

    $reportsJson = json_encode($latestReports->map(function ($report) {
        return [
            'id' => $report->id,
            'title' => $report->title,
            'description' => $report->description,
            'category' => optional($report->category)->display_name ?? 'Unknown',
            'city' => optional($report->city)->display_name ?? 'Unknown',
            'status' => $report->status,
            'user' => optional($report->user)->name ?? 'Anonymous',
            'created_at' => $report->created_at->format('M j, Y'),
            'comments' => $report->visibleComments->map(function ($comment) {
                return [
                    'user' => optional($comment->user)->name ?? 'Anonymous',
                    'comment' => $comment->comment,
                    'created_at' => $comment->created_at->diffForHumans(),
                ];
            })->toArray(),
        ];
    })->toArray());

    $isAuthenticated = auth()->check() ? 'true' : 'false';

    return view('home', compact('latestReports', 'reportsJson', 'isAuthenticated'));
})->name('home');

Route::view('/about', 'about')->name('about');
Route::view('/contact', 'contact')->name('contact');
Route::view('/privacy', 'privacy')->name('privacy');
Route::view('/terms', 'terms')->name('terms');
Route::view('/help', 'help')->name('help');
Route::post('/help/contact', [\App\Http\Controllers\ContactMessageController::class, 'store'])->middleware('throttle:5,1')->name('help.contact');

Route::get('/login-redirect', function (Request $request) {
    $intendedUrl = $request->get('intended', url()->previous());

    // Only ever send people back into this site after login, never to an outside address.
    $home = rtrim(url('/'), '/');
    if (! is_string($intendedUrl) || ($intendedUrl !== $home && ! str_starts_with($intendedUrl, $home . '/'))) {
        $intendedUrl = route('dashboard');
    }

    $request->session()->put('url.intended', $intendedUrl);
    return redirect()->route('login');
})->name('login.redirect');

// Publishing anything (a report, a confirmation, a comment) needs a confirmed
// email address, so every report and every confirmation is tied to a real person.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/reports/create', [ReportController::class, 'create'])->name('reports.create');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');
    Route::post('/reports/{report}/comments', [ReportController::class, 'storeComment'])->middleware('throttle:10,1')->name('reports.comments.store');
    Route::post('/reports/{report}/likes/toggle', [\App\Http\Controllers\ReportLikeController::class, 'toggle'])->middleware('throttle:60,1')->name('reports.likes.toggle');

    Route::get('/reports/{report}/edit', [ReportController::class, 'edit'])->name('reports.edit');
    Route::patch('/reports/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::delete('/reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');
});

// Profile stays reachable without verification, so a mistyped email can be corrected.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Public report show route
Route::get('/reports/{report}', [ReportController::class, 'show'])->name('reports.show');
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/api/quartier/{quartier}/coordinates', [ReportController::class, 'getQuartierCoordinates'])->name('quartier.coordinates');
Route::get('/api/resolve-location', [ReportController::class, 'resolveLocation'])->name('location.resolve');
Route::get('/ads/{ad}/click', [\App\Http\Controllers\AdClickController::class, 'track'])->name('ads.click');

Route::middleware(['auth', \App\Http\Middleware\AdminMiddleware::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}/status', [\App\Http\Controllers\Admin\UserController::class, 'updateStatus'])->name('users.updateStatus');
    Route::delete('/users/{user}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/bulk-status', [\App\Http\Controllers\Admin\ReportController::class, 'bulkUpdateStatus'])->name('reports.bulkUpdateStatus');
    Route::get('/reports/deleted', [\App\Http\Controllers\Admin\ReportController::class, 'deleted'])->name('reports.deleted');
    Route::patch('/reports/{report}/restore', [\App\Http\Controllers\Admin\ReportController::class, 'restore'])->withTrashed()->name('reports.restore');
    Route::delete('/reports/{report}/permanent', [\App\Http\Controllers\Admin\ReportController::class, 'forceDestroy'])->withTrashed()->name('reports.forceDestroy');
    Route::get('/reports/{report}', [\App\Http\Controllers\Admin\ReportController::class, 'show'])->name('reports.show');


    Route::patch('/reports/{report}/status', [\App\Http\Controllers\Admin\ReportController::class, 'updateStatus'])->name('reports.updateStatus');
    Route::delete('/reports/{report}', [\App\Http\Controllers\Admin\ReportController::class, 'destroy'])->name('reports.destroy');

    // Categories
    // No "show" page exists for a category; the route used to crash with a 500.
    Route::resource('categories', \App\Http\Controllers\Admin\CategoryController::class)->except(['show']);
    Route::get('/categories/{category}', fn (\App\Models\Category $category) => redirect()->route('admin.categories.edit', $category))->name('categories.show');

    // Comments
    Route::get('/comments', [\App\Http\Controllers\Admin\CommentController::class, 'index'])->name('comments.index');
    Route::post('/comments/{comment}/approve', [\App\Http\Controllers\Admin\CommentController::class, 'approve'])->name('comments.approve');
    Route::post('/comments/{comment}/reject', [\App\Http\Controllers\Admin\CommentController::class, 'reject'])->name('comments.reject');
    Route::delete('/comments/{comment}', [\App\Http\Controllers\Admin\CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('/cities', [\App\Http\Controllers\Admin\CityController::class, 'index'])->name('cities.index');
    Route::post('/cities', [\App\Http\Controllers\Admin\CityController::class, 'store'])->name('cities.store');
    Route::get('/cities/{city}/edit', [\App\Http\Controllers\Admin\CityController::class, 'edit'])->name('cities.edit');
    Route::patch('/cities/{city}', [\App\Http\Controllers\Admin\CityController::class, 'update'])->name('cities.update');
    Route::patch('/cities/{city}/status', [\App\Http\Controllers\Admin\CityController::class, 'updateStatus'])->name('cities.updateStatus');
    Route::delete('/cities/{city}', [\App\Http\Controllers\Admin\CityController::class, 'destroy'])->name('cities.destroy');

    // Districts and quartiers of a city. Bound by id: the public side keys districts by slug.
    Route::controller(\App\Http\Controllers\Admin\PlaceController::class)->group(function () {
        Route::get('/cities/{city}/districts', 'index')->name('cities.places');
        Route::get('/cities/{city}/districts/create', 'createDistrict')->name('districts.create');
        Route::post('/cities/{city}/districts', 'storeDistrict')->name('districts.store');
        Route::get('/districts/{district:id}/edit', 'editDistrict')->name('districts.edit');
        Route::patch('/districts/{district:id}', 'updateDistrict')->name('districts.update');
        Route::delete('/districts/{district:id}', 'destroyDistrict')->name('districts.destroy');
        Route::get('/districts/{district:id}/quartiers/create', 'createQuartier')->name('quartiers.create');
        Route::post('/districts/{district:id}/quartiers', 'storeQuartier')->name('quartiers.store');
        Route::get('/quartiers/{quartier}/edit', 'editQuartier')->name('quartiers.edit');
        Route::patch('/quartiers/{quartier}', 'updateQuartier')->name('quartiers.update');
        Route::delete('/quartiers/{quartier}', 'destroyQuartier')->name('quartiers.destroy');
    });

    // Ads
    Route::get('/ads', [\App\Http\Controllers\Admin\AdController::class, 'index'])->name('ads.index');
    Route::get('/ads/create', [\App\Http\Controllers\Admin\AdController::class, 'create'])->name('ads.create');
    Route::post('/ads', [\App\Http\Controllers\Admin\AdController::class, 'store'])->name('ads.store');
    Route::get('/ads/{ad}/edit', [\App\Http\Controllers\Admin\AdController::class, 'edit'])->name('ads.edit');
    Route::patch('/ads/{ad}', [\App\Http\Controllers\Admin\AdController::class, 'update'])->name('ads.update');
    Route::patch('/ads/{ad}/status', [\App\Http\Controllers\Admin\AdController::class, 'updateStatus'])->name('ads.updateStatus');
    Route::delete('/ads/{ad}', [\App\Http\Controllers\Admin\AdController::class, 'destroy'])->name('ads.destroy');
});

// Language switcher
Route::get('/language/{language}', [App\Http\Controllers\LanguageController::class, 'switchLanguage'])->name('language.switch');

require __DIR__.'/auth.php';

// An unknown address matches no route, so no session either: without this the
// "page not found" page would forget the visitor's language and sign-in.
Route::fallback(fn () => abort(404));
