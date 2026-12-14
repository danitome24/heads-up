<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\IncidentController;
use App\Http\Controllers\IncidentUpdateController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\SystemMemberController;
use App\Http\Controllers\SystemSubscriptionController;
use App\Http\Controllers\UserSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('report', ReportController::class)->name('report');

    Route::resource('systems', SystemController::class);

    Route::get('systems/{system}/members/candidates', [SystemMemberController::class, 'candidates'])
        ->middleware('throttle:30,1')
        ->name('systems.members.candidates');
    Route::post('systems/{system}/members', [SystemMemberController::class, 'store'])
        ->name('systems.members.store');
    Route::delete('systems/{system}/members/{member}', [SystemMemberController::class, 'destroy'])
        ->name('systems.members.destroy');

    Route::post('systems/{system}/subscription', [UserSubscriptionController::class, 'store'])
        ->name('systems.subscription.store');
    Route::delete('systems/{system}/subscription', [UserSubscriptionController::class, 'destroy'])
        ->name('systems.subscription.destroy');
    Route::post('systems/{system}/subscriptions/{target}', [SystemSubscriptionController::class, 'store'])
        ->name('systems.subscriptions.store');
    Route::delete('systems/{system}/subscriptions/{target}', [SystemSubscriptionController::class, 'destroy'])
        ->name('systems.subscriptions.destroy');

    Route::scopeBindings()->group(function () {
        Route::post('systems/{system}/incidents', [IncidentController::class, 'store'])
            ->name('systems.incidents.store');
        Route::get('systems/{system}/incidents/{incident}', [IncidentController::class, 'show'])
            ->name('systems.incidents.show');
        Route::post('systems/{system}/incidents/{incident}/resolve', [IncidentController::class, 'resolve'])
            ->name('systems.incidents.resolve');
        Route::post('systems/{system}/incidents/{incident}/updates', [IncidentUpdateController::class, 'store'])
            ->name('systems.incidents.updates.store');

        Route::resource('systems.maintenances', MaintenanceController::class)
            ->only(['create', 'store', 'show', 'edit', 'update']);
        Route::post('systems/{system}/maintenances/{maintenance}/cancel', [MaintenanceController::class, 'cancel'])
            ->name('systems.maintenances.cancel');
        Route::post('systems/{system}/maintenances/{maintenance}/complete', [MaintenanceController::class, 'complete'])
            ->name('systems.maintenances.complete');
    });
});

require __DIR__.'/settings.php';
