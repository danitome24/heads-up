<?php

namespace App\Rules;

use App\Models\System;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * System names are unique regardless of case: "API" and "api" are the same name.
 */
class UniqueSystemName implements ValidationRule
{
    public function __construct(private readonly ?System $ignore = null) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $taken = System::query()
            ->whereRaw('LOWER(name) = LOWER(?)', [$value])
            ->when($this->ignore, fn ($query, System $system) => $query->whereKeyNot($system->getKey()))
            ->exists();

        if ($taken) {
            $fail('validation.unique')->translate();
        }
    }
}
