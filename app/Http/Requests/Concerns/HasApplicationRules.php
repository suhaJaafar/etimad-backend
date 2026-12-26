<?php

namespace App\Http\Requests\Concerns;

use App\ApplicantTypeEnum;
use App\Rules\IraqiPhone;
use App\Support\Phone;
use Illuminate\Validation\Rule;

/**
 * The details of an application, shared by the applicant's and the staff's forms. The location is optional; when given
 * it must fall inside Iraq's bounding box.
 */
trait HasApplicationRules
{
    /**
     * Prepare the data for validation: one shape for the contact phone.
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
    protected function applicationRules(string $presence): array
    {
        return [
            'type' => [$presence, Rule::enum(ApplicantTypeEnum::class)],
            'name' => [$presence, 'string', 'max:255'],
            'owner_name' => [$presence, 'string', 'max:255'],
            'phone' => [$presence, 'string', new IraqiPhone],
            'governorate_id' => [$presence, 'integer', Rule::exists('governorates', 'id')],
            'address' => [$presence, 'string', 'max:255'],
            'landmark' => ['sometimes', 'nullable', 'string', 'max:255'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:29.0,37.5', 'required_with:longitude'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:38.7,48.7', 'required_with:latitude'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function applicationMessages(): array
    {
        return [
            'latitude.between' => __('The location must be inside Iraq.'),
            'longitude.between' => __('The location must be inside Iraq.'),
        ];
    }
}
