<?php

namespace App\Actions\Systems;

use App\Models\System;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateSystem
{
    /**
     * Create a system with its creator as its first member.
     *
     * @param  array{name: string, description?: string|null}  $attributes
     */
    public function handle(User $creator, array $attributes): System
    {
        return DB::transaction(function () use ($creator, $attributes): System {
            $system = System::create($attributes);

            $system->members()->attach($creator);

            return $system;
        });
    }
}
