<?php

use App\Http\Controllers\SystemController;
use App\Http\Controllers\SystemMemberController;
use App\Http\Controllers\SystemSubscriptionController;
use App\Http\Controllers\UserSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'dashboard')->name('dashboard');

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
});

require __DIR__.'/settings.php';
