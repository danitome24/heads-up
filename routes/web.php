<?php

use App\Http\Controllers\SystemController;
use App\Http\Controllers\SystemMemberController;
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
});

require __DIR__.'/settings.php';
