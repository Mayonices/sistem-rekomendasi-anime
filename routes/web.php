<?php

use Illuminate\Support\Facades\Auth;

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AnimeController;
use App\Http\Controllers\User\RatingController;
use App\Http\Controllers\User\LibraryController;
use App\Http\Controllers\User\PreferenceController;
use App\Http\Controllers\User\RecommendationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\AnimeManagementController;
use App\Http\Controllers\Admin\GenreManagementController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\ModelController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureActive;
use App\Http\Controllers\User\UserDashboardController;
use App\Http\Controllers\User\OnboardingController;
use App\Http\Middleware\EnsureUser;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/anime', [AnimeController::class, 'index'])->name('anime.index');
Route::get('/anime/{anime}', [AnimeController::class, 'show'])->name('anime.show');

Route::middleware(['auth', EnsureActive::class])->group(function () {
    Route::get('/dashboard', function () {
    if (\Illuminate\Support\Facades\Auth::user()?->role === 'admin') {
        return redirect()->route('admin.index');
    }

    return redirect()->route('user.dashboard');
})->name('dashboard');
    Route::get('/user/dashboard', [UserDashboardController::class, 'index'])->middleware(EnsureUser::class)->name('user.dashboard');
    Route::get('/user/onboarding', [OnboardingController::class, 'index'])->middleware(EnsureUser::class)->name('user.onboarding');
    Route::post('/user/onboarding/complete', [OnboardingController::class, 'complete'])->middleware([EnsureUser::class, 'throttle:12,1'])->name('user.onboarding.complete');
    Route::post('/user/onboarding/skip', [OnboardingController::class, 'skip'])->middleware([EnsureUser::class, 'throttle:12,1'])->name('user.onboarding.skip');

    Route::get('/me', [LibraryController::class, 'index'])->middleware(EnsureUser::class)->name('me.index');
    Route::get('/me/recommendations', [RecommendationController::class, 'index'])->middleware(EnsureUser::class)->name('me.recommendations');
    Route::post('/me/preferences', [PreferenceController::class, 'update'])->middleware(EnsureUser::class)->name('me.preferences');
    Route::post('/anime/{anime}/rating', [RatingController::class, 'store'])->middleware(EnsureUser::class)->name('anime.rating');
    Route::delete('/anime/{anime}/rating', [RatingController::class, 'destroy'])->middleware(EnsureUser::class)->name('anime.rating.delete');
    Route::post('/anime/{anime}/list', [LibraryController::class, 'store'])->middleware(EnsureUser::class)->name('anime.list');
    Route::post('/anime/{anime}/favorite', [LibraryController::class, 'favorite'])->middleware(EnsureUser::class)->name('anime.favorite');
    Route::post('/anime/{anime}/hide', [LibraryController::class, 'hide'])->middleware(EnsureUser::class)->name('anime.hide');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', EnsureActive::class, EnsureAdmin::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');
    Route::get('/anime', [AnimeManagementController::class, 'index'])->name('anime.index');
    Route::get('/anime/archived', [AnimeManagementController::class, 'archived'])->name('anime.archived');
    Route::post('/anime/archived/{id}/restore', [AnimeManagementController::class, 'restore'])->whereNumber('id')->name('anime.restore');
    Route::get('/anime/create', [AnimeManagementController::class, 'create'])->name('anime.create');
    Route::post('/anime', [AnimeManagementController::class, 'store'])->name('anime.store');
    Route::post('/anime/genres', [GenreManagementController::class, 'store'])->middleware('throttle:15,1')->name('anime.genres.store');
    Route::get('/anime/{anime}/edit', [AnimeManagementController::class, 'edit'])->name('anime.edit');
    Route::put('/anime/{anime}', [AnimeManagementController::class, 'update'])->name('anime.update');
    Route::delete('/anime/{anime}', [AnimeManagementController::class, 'destroy'])->name('anime.destroy');
    Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::patch('/users/{user}/status', [UserManagementController::class, 'toggle'])->name('users.toggle');
    Route::get('/import', [ImportController::class, 'index'])->name('import.index');
    Route::post('/import', [ImportController::class, 'store'])->middleware('throttle:5,1')->name('import.store');
    Route::get('/models', [ModelController::class, 'index'])->name('models.index');
    Route::get('/research', [\App\Http\Controllers\Admin\ResearchEvaluationController::class, 'index'])->name('research.index');
    Route::put('/models/config', [ModelController::class, 'updateConfig'])->name('models.config');
    Route::post('/models/rebuild', [ModelController::class, 'rebuild'])->middleware('throttle:3,1')->name('models.rebuild');
    Route::post('/models/evaluate', [ModelController::class, 'evaluate'])->middleware('throttle:3,1')->name('models.evaluate');
});

// Route autentikasi dikelola Fortify; rute pengaturan tetap milik React starter kit.
if (file_exists(__DIR__.'/settings.php')) { require __DIR__.'/settings.php'; }

// NOCTURNE_V16_SYNTHETIC_BEGIN
\Illuminate\Support\Facades\Route::prefix('admin/research/simulation')->name('admin.simulation-v16.')->middleware(['auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [\App\Http\Controllers\Admin\SyntheticResearchV16Controller::class, 'index'])->name('index');
    \Illuminate\Support\Facades\Route::post('/', [\App\Http\Controllers\Admin\SyntheticResearchV16Controller::class, 'store'])->middleware('throttle:4,1')->name('store');
    \Illuminate\Support\Facades\Route::delete('/', [\App\Http\Controllers\Admin\SyntheticResearchV16Controller::class, 'destroy'])->name('destroy');
    \Illuminate\Support\Facades\Route::get('/ratings', [\App\Http\Controllers\Admin\SyntheticResearchV16Controller::class, 'ratings'])->name('ratings');
    \Illuminate\Support\Facades\Route::get('/report', [\App\Http\Controllers\Admin\SyntheticResearchV16Controller::class, 'report'])->name('report');
});
// NOCTURNE_V16_SYNTHETIC_END

// NOCTURNE_V17_RATINGS_BEGIN
\Illuminate\Support\Facades\Route::prefix('user/rating-center')->name('user.rating-center-v17.')->middleware(['auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\EnsureUser::class])->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [\App\Http\Controllers\User\RatingCenterV17Controller::class, 'index'])->name('index');
    \Illuminate\Support\Facades\Route::post('/', [\App\Http\Controllers\User\RatingCenterV17Controller::class, 'store'])->middleware('throttle:20,1')->name('store');
});
// NOCTURNE_V17_RATINGS_END

// NOCTURNE_V18_HYBRID_WEIGHTS_BEGIN
\Illuminate\Support\Facades\Route::prefix('admin/research/hybrid-weights')->name('admin.hybrid-v18.')->middleware(['auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [\App\Http\Controllers\Admin\HybridWeightV18Controller::class, 'index'])->name('index');
    \Illuminate\Support\Facades\Route::post('/', [\App\Http\Controllers\Admin\HybridWeightV18Controller::class, 'store'])->middleware('throttle:3,1')->name('store');
    \Illuminate\Support\Facades\Route::get('/csv', [\App\Http\Controllers\Admin\HybridWeightV18Controller::class, 'csv'])->name('csv');
    \Illuminate\Support\Facades\Route::get('/report', [\App\Http\Controllers\Admin\HybridWeightV18Controller::class, 'report'])->name('report');
});
// NOCTURNE_V18_HYBRID_WEIGHTS_END

// NOCTURNE_V19_HYPERPARAMETERS_BEGIN
\Illuminate\Support\Facades\Route::prefix('admin/research/hyperparameters')->name('admin.hyper-v19.')->middleware(['auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [\App\Http\Controllers\Admin\HyperparameterV19Controller::class, 'index'])->name('index');
    \Illuminate\Support\Facades\Route::post('/', [\App\Http\Controllers\Admin\HyperparameterV19Controller::class, 'store'])->middleware('throttle:2,1')->name('store');
    \Illuminate\Support\Facades\Route::get('/csv', [\App\Http\Controllers\Admin\HyperparameterV19Controller::class, 'csv'])->name('csv');
    \Illuminate\Support\Facades\Route::get('/report', [\App\Http\Controllers\Admin\HyperparameterV19Controller::class, 'report'])->name('report');
});
// NOCTURNE_V19_HYPERPARAMETERS_END

// NOCTURNE_V20_RESEARCH_RESULTS_BEGIN
\Illuminate\Support\Facades\Route::prefix('admin/research/results')->name('admin.research-results-v20.')->middleware(['auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [\App\Http\Controllers\Admin\ResearchResultsV20Controller::class, 'index'])->name('index');
    \Illuminate\Support\Facades\Route::get('/json', [\App\Http\Controllers\Admin\ResearchResultsV20Controller::class, 'json'])->name('json');
    \Illuminate\Support\Facades\Route::get('/csv', [\App\Http\Controllers\Admin\ResearchResultsV20Controller::class, 'csv'])->name('csv');
    \Illuminate\Support\Facades\Route::get('/markdown', [\App\Http\Controllers\Admin\ResearchResultsV20Controller::class, 'markdown'])->name('markdown');
});
// NOCTURNE_V20_RESEARCH_RESULTS_END

// NOCTURNE_V21_REAL_COHORT_BEGIN
\Illuminate\Support\Facades\Route::prefix('admin/research/real-cohort')->name('admin.real-cohort-v21.')->middleware(['auth', \App\Http\Middleware\EnsureActive::class, \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    \Illuminate\Support\Facades\Route::get('/', [\App\Http\Controllers\Admin\RealCohortV21Controller::class, 'index'])->name('index');
    \Illuminate\Support\Facades\Route::post('/', [\App\Http\Controllers\Admin\RealCohortV21Controller::class, 'store'])->middleware('throttle:2,1')->name('store');
    \Illuminate\Support\Facades\Route::get('/report', [\App\Http\Controllers\Admin\RealCohortV21Controller::class, 'report'])->name('report');
    \Illuminate\Support\Facades\Route::get('/csv', [\App\Http\Controllers\Admin\RealCohortV21Controller::class, 'csv'])->name('csv');
});
// NOCTURNE_V21_REAL_COHORT_END
