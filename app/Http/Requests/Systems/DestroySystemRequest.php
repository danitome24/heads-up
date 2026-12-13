<?php

namespace App\Http\Requests\Systems;

use App\Models\System;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Validator;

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
     * A system with an ongoing event cannot be removed, so the event is never lost.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $incident = $this->system()->openIncident()->first();

                if ($incident !== null) {
                    $validator->errors()->add('confirmation', __('Resolve the open incident ":title" before removing this system.', ['title' => $incident->title]));
                }
            },
            function (Validator $validator): void {
                $maintenance = $this->system()->maintenances()->active()->orderBy('scheduled_start')->first();

                if ($maintenance !== null) {
                    $validator->errors()->add('confirmation', __(
                        'This system has the maintenance ":title" (:status). Complete or cancel it before removing the system.',
                        ['title' => $maintenance->title, 'status' => str_replace('_', ' ', $maintenance->status->value)],
                    ));
                }
            },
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
