<?php

namespace App\Http\Requests\Systems;

use App\Models\System;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSystemMemberRequest extends FormRequest
{
    /**
     * Only members manage a system's members.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manageMembers', $this->system()) ?? false;
    }

    /**
     * Members are added by the email of a registered user.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'exists:users,email'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.exists' => __('No registered user has this email.'),
        ];
    }

    private function system(): System
    {
        /** @var System */
        return $this->route('system');
    }
}
