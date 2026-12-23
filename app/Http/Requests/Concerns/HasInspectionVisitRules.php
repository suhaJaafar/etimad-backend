<?php

namespace App\Http\Requests\Concerns;

use App\Models\Admin;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Who goes to the site and when, shared by scheduling and rescheduling. The inspector must be an active admin who can
 * file reports. A time without an offset is read where the staff are (config('etimad.timezone')).
 */
trait HasInspectionVisitRules
{
    /**
     * @return array<string, array<mixed>>
     */
    protected function visitRules(string $inspectorPresence, string $timePresence): array
    {
        return [
            'inspector_id' => ['bail', $inspectorPresence, 'integer', Rule::exists('admins', 'id')->where('is_active', true), function (string $attribute, mixed $value, Closure $fail): void {
                if (! Admin::query()->find($value)?->can('inspections.report')) {
                    $fail(__('Choose a staff member who can inspect.'));
                }
            }],
            'scheduled_at' => ['bail', $timePresence, 'date', function (string $attribute, mixed $value, Closure $fail): void {
                if (! $this->scheduledAt()?->isFuture()) {
                    $fail(__('Choose a time in the future.'));
                }
            }],
        ];
    }

    /**
     * The visit time as entered, or null when none was.
     */
    public function scheduledAt(): ?CarbonImmutable
    {
        $value = $this->input('scheduled_at');

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, config('etimad.timezone'))->utc();
        } catch (Throwable) {
            return null;
        }
    }

    public function inspector(): ?Admin
    {
        return $this->has('inspector_id') ? Admin::query()->find($this->input('inspector_id')) : null;
    }
}
