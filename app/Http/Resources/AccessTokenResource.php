<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\NewAccessToken;

/**
 * A freshly issued access token with the account it signs in.
 *
 * @mixin NewAccessToken
 */
class AccessTokenResource extends JsonResource
{
    public function __construct(NewAccessToken $token, private Admin|User $account)
    {
        parent::__construct($token);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->plainTextToken,
            'expires_at' => $this->accessToken->expires_at,
            'user' => $this->account->only(['id', 'name', 'email']),
        ];
    }
}
