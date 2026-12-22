<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IraqiPhone implements ValidationRule
{
    /**
     * Run the validation rule. Requests normalize the number first, so only the E.164 shape is accepted here.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Phone::isValid($value)) {
            $fail(__('Enter an Iraqi mobile number, such as 07701234567.'));
        }
    }
}
