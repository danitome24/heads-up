<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Queries\SystemsWithSoleMember;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ProfileDeleteRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * A system always keeps at least one member, so its only member cannot delete their account.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var User $user */
                $user = $this->user();

                $systems = app(SystemsWithSoleMember::class)->get($user);

                if ($systems->isNotEmpty()) {
                    $validator->errors()->add('account', __(
                        'You are the only member of :systems. Add another member or remove the system first.',
                        ['systems' => $systems->pluck('name')->join(', ', ' and ')],
                    ));
                }
            },
        ];
    }
}
