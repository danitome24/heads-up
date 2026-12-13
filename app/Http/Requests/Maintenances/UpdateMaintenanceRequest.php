<?php

namespace App\Http\Requests\Maintenances;

use App\Enums\MaintenanceStatus;
use App\Models\Maintenance;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Date;

class UpdateMaintenanceRequest extends FormRequest
{
    /**
     * Only members edit a maintenance, and only while it is scheduled or in progress.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->maintenance()) ?? false;
    }

    /**
     * While scheduled: title, description, start and end; a new start must be in the future.
     * While in progress: description and estimated end only.
     *
     * @return array<string, array<int, ValidationRule|Closure|string>>
     */
    public function rules(): array
    {
        $maintenance = $this->maintenance();

        if ($maintenance->status === MaintenanceStatus::InProgress) {
            return [
                'title' => ['prohibited'],
                'scheduled_start' => ['prohibited'],
                'description' => ['required', 'string', 'max:5000'],
                'estimated_end' => ['required', 'date', 'after:'.$maintenance->scheduled_start->toIso8601String()],
            ];
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'scheduled_start' => ['required', 'date', function (string $attribute, mixed $value, Closure $fail) use ($maintenance): void {
                $start = is_string($value) ? Date::parse($value) : null;

                // Keeping the current start is fine even once it has passed; rescheduling must be ahead.
                if ($start !== null && ! $start->equalTo($maintenance->scheduled_start) && ! $start->isFuture()) {
                    $fail(__('The scheduled start must be in the future.'));
                }
            }],
            'estimated_end' => ['required', 'date', 'after:scheduled_start'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.prohibited' => __('This maintenance has started: its title can no longer change.'),
            'scheduled_start.prohibited' => __('This maintenance has started: its scheduled start can no longer change.'),
            'estimated_end.after' => __('The estimated end must be after the scheduled start.'),
        ];
    }

    /**
     * The validated attributes, with dates in the application's timezone.
     *
     * @return array{title?: string, description?: string, scheduled_start?: CarbonInterface, estimated_end?: CarbonInterface}
     */
    public function maintenanceAttributes(): array
    {
        $started = $this->maintenance()->status === MaintenanceStatus::InProgress;
        $attributes = [];

        foreach ($started ? ['description'] : ['title', 'description'] as $key) {
            $attributes[$key] = $this->string($key)->toString();
        }

        foreach ($started ? ['estimated_end'] : ['scheduled_start', 'estimated_end'] as $key) {
            /** @var CarbonInterface $date */
            $date = $this->date($key);
            $attributes[$key] = $date->setTimezone(config('app.timezone'));
        }

        /** @var array{title?: string, description?: string, scheduled_start?: CarbonInterface, estimated_end?: CarbonInterface} */
        return $attributes;
    }

    private function maintenance(): Maintenance
    {
        /** @var Maintenance */
        return $this->route('maintenance');
    }
}
