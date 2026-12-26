<?php

namespace App\Http\Modules\Auth\Actions;

use App\GuardEnum;
use App\Http\Modules\Auth\DTOs\RegisterData;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterAction
{
    /**
     * Create an applicant account and sign it in straight away.
     *
     * @return array{string, User}
     */
    public function execute(RegisterData $data): array
    {
        try {
            DB::beginTransaction();

            $user = User::create([...$data->toArray(), 'password' => Hash::make($data->password)]);
            $token = auth(GuardEnum::User->value)->login($user);

            activity()->causedBy($user)->performedOn($user)->event('registered')->log("{$user->getMorphClass()}.registered");

            DB::commit();

            return [$token, $user];
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
