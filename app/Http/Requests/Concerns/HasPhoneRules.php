<?php

namespace App\Http\Requests\Concerns;

use App\Rules\IraqiPhone;
use App\Support\Phone;
use Illuminate\Validation\Rule;

/**
 * The phone field of the applicant accounts: an Iraqi mobile, stored as +9647..., unique among the users.
 */
trait HasPhoneRules
{
    /**
     * Prepare the data for validation: one shape for the phone number before the unique check.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $this->merge(['phone' => Phone::normalize($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function phoneRules(string $presence, ?string $ignoreUserId = null): array
    {
        return [
            'phone' => [$presence, 'string', new IraqiPhone, Rule::unique('users', 'phone')->ignore($ignoreUserId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function phoneMessages(): array
    {
        return [
            'phone.unique' => __('This phone number is already used by another account.'),
        ];
    }
}
