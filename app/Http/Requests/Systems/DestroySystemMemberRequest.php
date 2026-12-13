<?php

namespace App\Http\Requests\Systems;

use App\Models\System;
use Illuminate\Foundation\Http\FormRequest;

class DestroySystemMemberRequest extends FormRequest
{
    /**
     * Only members remove members, themselves included (leaving).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manageMembers', $this->system()) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    private function system(): System
    {
        /** @var System */
        return $this->route('system');
    }
}
