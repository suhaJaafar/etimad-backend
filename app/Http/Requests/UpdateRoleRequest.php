<?php

namespace App\Http\Requests;

use App\GuardEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The permissions are a list of names, such as roles.view.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255', Rule::unique('roles')->where('guard_name', GuardEnum::Admin->value)->ignore($this->route('id'))],
            'permissions' => ['sometimes', 'list'],
            'permissions.*' => ['string', 'distinct', Rule::exists('permissions', 'name')->where('guard_name', GuardEnum::Admin->value)],
        ];
    }
}
