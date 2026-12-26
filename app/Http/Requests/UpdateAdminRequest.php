<?php

namespace App\Http\Requests;

use App\GuardEnum;
use App\Models\Admin;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The Super Admin keeps their role, so their role can't be sent.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $admin = Admin::with('roles')->find($this->route('id'));

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'string', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($this->route('id'))],
            'role_id' => [
                'sometimes',
                'integer',
                $admin?->isOwner()
                    ? 'prohibited'
                    : Rule::exists('roles', 'id')->where('guard_name', GuardEnum::Admin->value)->where('is_locked', false),
            ],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('This email is already used by another admin.'),
            'role_id.exists' => __('Choose one of the admin roles other than the Super Admin role.'),
            'role_id.prohibited' => __('The Super Admin keeps the Super Admin role.'),
        ];
    }
}
