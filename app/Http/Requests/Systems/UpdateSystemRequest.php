<?php

namespace App\Http\Requests\Systems;

use App\Concerns\SystemValidationRules;
use App\Models\System;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemRequest extends FormRequest
{
    use SystemValidationRules;

    /**
     * Only members can edit a system.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->system()) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return $this->systemRules(ignore: $this->system());
    }

    private function system(): System
    {
        /** @var System */
        return $this->route('system');
    }
}
