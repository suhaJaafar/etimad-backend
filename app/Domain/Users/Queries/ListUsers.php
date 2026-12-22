<?php

namespace App\Domain\Users\Queries;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListUsers
{
    /**
     * The applicant accounts, searched by name, email and phone.
     *
     * @param  array{search?: string|null}  $filters
     * @return Collection<int, User>
     */
    public function handle(array $filters): Collection
    {
        return User::query()
            ->when($filters['search'] ?? null, function ($query, $search) {
                // Phones are stored as +9647..., so "0772" or "772" should both find +9647722222222.
                $digits = ltrim((string) preg_replace('/\D/', '', $search), '0');

                $query->where(fn ($match) => $match
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->when($digits !== '', fn ($q) => $q->orWhereLike('phone', "%{$digits}%")));
            })
            ->orderBy('id')
            ->get();
    }
}
