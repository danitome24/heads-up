<?php

namespace App\Http\Requests\Systems;

use App\Models\System;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

class DestroySystemRequest extends FormRequest
{
    /**
     * Only members can remove a system.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('delete', $this->system()) ?? false;
    }

    /**
     * Removal must be confirmed explicitly by typing the system's name.
     *
     * @return array<string, array<int, ValidationRule|In|string>>
     */
    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'string', Rule::in([$this->system()->name])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'confirmation.in' => __('Type the system name exactly to confirm.'),
        ];
    }

    private function system(): System
    {
        /** @var System */
        return $this->route('system');
    }
}
