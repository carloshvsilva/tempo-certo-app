<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TimeBankController;
use App\Http\Middleware\EnsureParent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if ($request->user()?->isParent()) {
        return redirect()->route('pais');
    }

    return redirect()->route('filho');
})->name('home');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/filho', [TimeBankController::class, 'filho'])->name('filho');

Route::prefix('api/filho')->group(function () {
    Route::get('/state', [TimeBankController::class, 'filhoState']);
    Route::post('/tasks/{task}/done', [TimeBankController::class, 'childMarkTaskDone']);
    Route::post('/rewards/{reward}/redeem', [TimeBankController::class, 'childRedeemReward']);
});

Route::middleware(['auth', EnsureParent::class])->group(function () {
    Route::get('/pais', [TimeBankController::class, 'pais'])->name('pais');

    Route::prefix('api/pais')->group(function () {
        Route::get('/state', [TimeBankController::class, 'paisState']);
        Route::post('/period', [TimeBankController::class, 'setSimulatedPeriod']);
        Route::post('/tasks/{task}/approve', [TimeBankController::class, 'parentApproveTask']);
        Route::post('/tasks/{task}/dismiss', [TimeBankController::class, 'parentToggleDismissTask']);
        Route::post('/periods/{period}/dismiss', [TimeBankController::class, 'parentDismissPeriod']);
        Route::post('/infractions/{infraction}/apply', [TimeBankController::class, 'parentApplyInfraction']);
        Route::post('/adjust', [TimeBankController::class, 'parentManualAdjust']);
        Route::post('/reset-day', [TimeBankController::class, 'resetDay']);

        Route::post('/timer/pause', [TimeBankController::class, 'pauseTimer']);
        Route::post('/timer/resume', [TimeBankController::class, 'resumeTimer']);
        Route::post('/timer/minus-one', [TimeBankController::class, 'minusOneMinuteTimer']);
        Route::post('/timer/stop', [TimeBankController::class, 'stopTimer']);

        Route::post('/currencies', [TimeBankController::class, 'storeCurrency']);
        Route::put('/currencies/{currency}', [TimeBankController::class, 'updateCurrency']);
        Route::post('/currencies/{currency}/activate', [TimeBankController::class, 'activateCurrency']);

        Route::post('/rewards', [TimeBankController::class, 'storeReward']);
        Route::put('/rewards/{reward}', [TimeBankController::class, 'updateReward']);
        Route::post('/rewards/{reward}/toggle', [TimeBankController::class, 'toggleReward']);
        Route::delete('/rewards/{reward}', [TimeBankController::class, 'destroyReward']);

        Route::post('/tasks', [TimeBankController::class, 'storeTask']);
        Route::put('/tasks/{task}', [TimeBankController::class, 'updateTask']);
        Route::post('/tasks/{task}/toggle', [TimeBankController::class, 'toggleTask']);
        Route::post('/tasks/{task}/duplicate', [TimeBankController::class, 'duplicateTask']);
        Route::delete('/tasks/{task}', [TimeBankController::class, 'destroyTask']);

        Route::post('/infractions', [TimeBankController::class, 'storeInfraction']);
        Route::put('/infractions/{infraction}', [TimeBankController::class, 'updateInfraction']);
        Route::post('/infractions/{infraction}/toggle', [TimeBankController::class, 'toggleInfraction']);
        Route::delete('/infractions/{infraction}', [TimeBankController::class, 'destroyInfraction']);

        Route::post('/parents', [TimeBankController::class, 'storeParent']);
        Route::post('/settings/child-name', [TimeBankController::class, 'updateChildName']);
        Route::post('/settings/daily-max-reward', [TimeBankController::class, 'updateDailyMaxReward']);
        Route::post('/settings/password', [TimeBankController::class, 'updatePassword']);
    });
});
