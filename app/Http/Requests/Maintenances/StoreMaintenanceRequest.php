<?php

namespace App\Http\Requests\Maintenances;

use App\Models\Maintenance;
use App\Models\System;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceRequest extends FormRequest
{
    /**
     * Only members publish maintenances on a system.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Maintenance::class, $this->system()]) ?? false;
    }

    /**
     * The scheduled start is in the future; the estimated end is after it.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'scheduled_start' => ['required', 'date', 'after:now'],
            'estimated_end' => ['required', 'date', 'after:scheduled_start'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_start.after' => __('The scheduled start must be in the future.'),
            'estimated_end.after' => __('The estimated end must be after the scheduled start.'),
        ];
    }

    /**
     * The validated attributes, with dates in the application's timezone.
     *
     * @return array{title: string, description: string, scheduled_start: CarbonInterface, estimated_end: CarbonInterface}
     */
    public function maintenanceAttributes(): array
    {
        return [
            'title' => $this->string('title')->toString(),
            'description' => $this->string('description')->toString(),
            'scheduled_start' => $this->utcDate('scheduled_start'),
            'estimated_end' => $this->utcDate('estimated_end'),
        ];
    }

    protected function utcDate(string $key): CarbonInterface
    {
        /** @var CarbonInterface $date */
        $date = $this->date($key);

        return $date->setTimezone(config('app.timezone'));
    }

    private function system(): System
    {
        /** @var System */
        return $this->route('system');
    }
}
