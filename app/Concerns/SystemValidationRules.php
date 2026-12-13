<?php

namespace App\Concerns;

use App\Models\System;
use App\Rules\UniqueSystemName;
use Illuminate\Contracts\Validation\ValidationRule;

trait SystemValidationRules
{
    /**
     * Get the validation rules used to validate a system's name and description.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    protected function systemRules(?System $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255', new UniqueSystemName($ignore)],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
