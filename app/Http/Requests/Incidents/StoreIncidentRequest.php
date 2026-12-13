<?php

namespace App\Http\Requests\Incidents;

use App\Models\Incident;
use App\Models\System;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncidentRequest extends FormRequest
{
    /**
     * Only members publish incidents on a system.
     */
    public function authorize(): bool
    {
        /** @var System $system */
        $system = $this->route('system');

        return $this->user()?->can('create', [Incident::class, $system]) ?? false;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:10000'],
        ];
    }
}
