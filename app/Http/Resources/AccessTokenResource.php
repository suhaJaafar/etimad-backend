<?php

namespace App\Http\Resources;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A freshly issued JWT with the account it signs in. expires_in is in seconds (config('jwt.ttl') minutes).
 */
class AccessTokenResource extends JsonResource
{
    public function __construct(string $token, private Admin|User $account)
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
            'token' => $this->resource,
            'token_type' => 'bearer',
            'expires_in' => (int) config('jwt.ttl') * 60,
            'user' => $this->account->only(['id', 'name', 'email']),
        ];
    }
}
