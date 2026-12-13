<?php

namespace App\Http\Requests\Systems;

use App\Models\System;
use App\Models\User;
use Closure;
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
     * Emails are compared case-insensitively.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * Members are added by the email of a registered user.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', function (string $attribute, mixed $value, Closure $fail): void {
                if (! User::query()->whereRaw('lower(email) = ?', [$value])->exists()) {
                    $fail(__('No registered user has this email.'));
                }
            }],
        ];
    }

    private function system(): System
    {
        /** @var System */
        return $this->route('system');
    }
}
