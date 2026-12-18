<?php

use App\Http\Controllers\TimeBankController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TimeBankController::class, 'home'])->name('home');
Route::get('/pais', [TimeBankController::class, 'pais'])->name('pais');
Route::get('/filho', [TimeBankController::class, 'filho'])->name('filho');

Route::prefix('api')->group(function () {
    Route::get('/state', [TimeBankController::class, 'state']);

    Route::post('/filho/tasks/{task}/done', [TimeBankController::class, 'childMarkTaskDone']);
    Route::post('/filho/rewards/{reward}/redeem', [TimeBankController::class, 'childRedeemReward']);

    Route::post('/pais/period', [TimeBankController::class, 'setSimulatedPeriod']);
    Route::post('/pais/tasks/{task}/approve', [TimeBankController::class, 'parentApproveTask']);
    Route::post('/pais/tasks/{task}/dismiss', [TimeBankController::class, 'parentToggleDismissTask']);
    Route::post('/pais/periods/{period}/dismiss', [TimeBankController::class, 'parentDismissPeriod']);
    Route::post('/pais/infractions/{infraction}/apply', [TimeBankController::class, 'parentApplyInfraction']);
    Route::post('/pais/adjust', [TimeBankController::class, 'parentManualAdjust']);

    Route::post('/pais/timer/pause', [TimeBankController::class, 'pauseTimer']);
    Route::post('/pais/timer/resume', [TimeBankController::class, 'resumeTimer']);
    Route::post('/pais/timer/minus-one', [TimeBankController::class, 'minusOneMinuteTimer']);
    Route::post('/pais/timer/stop', [TimeBankController::class, 'stopTimer']);

    Route::post('/pais/currencies', [TimeBankController::class, 'storeCurrency']);
    Route::put('/pais/currencies/{currency}', [TimeBankController::class, 'updateCurrency']);
    Route::post('/pais/currencies/{currency}/activate', [TimeBankController::class, 'activateCurrency']);

    Route::post('/pais/rewards', [TimeBankController::class, 'storeReward']);
    Route::put('/pais/rewards/{reward}', [TimeBankController::class, 'updateReward']);
    Route::post('/pais/rewards/{reward}/toggle', [TimeBankController::class, 'toggleReward']);
    Route::delete('/pais/rewards/{reward}', [TimeBankController::class, 'destroyReward']);

    Route::post('/pais/tasks', [TimeBankController::class, 'storeTask']);
    Route::put('/pais/tasks/{task}', [TimeBankController::class, 'updateTask']);
    Route::post('/pais/tasks/{task}/toggle', [TimeBankController::class, 'toggleTask']);
    Route::delete('/pais/tasks/{task}', [TimeBankController::class, 'destroyTask']);

    Route::post('/pais/infractions', [TimeBankController::class, 'storeInfraction']);
    Route::put('/pais/infractions/{infraction}', [TimeBankController::class, 'updateInfraction']);
    Route::post('/pais/infractions/{infraction}/toggle', [TimeBankController::class, 'toggleInfraction']);
    Route::delete('/pais/infractions/{infraction}', [TimeBankController::class, 'destroyInfraction']);
});
