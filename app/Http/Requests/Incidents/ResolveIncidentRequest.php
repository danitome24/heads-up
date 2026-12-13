<?php

namespace App\Http\Requests\Incidents;

use App\Models\Incident;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ResolveIncidentRequest extends FormRequest
{
    /**
     * Only members of the incident's system resolve it.
     */
    public function authorize(): bool
    {
        /** @var Incident $incident */
        $incident = $this->route('incident');

        return $this->user()?->can('update', $incident) ?? false;
    }

    /**
     * The closing message is optional.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'closing_message' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
