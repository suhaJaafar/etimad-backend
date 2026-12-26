<?php

namespace App\Http\Modules\Users\Queries;

use App\Http\Modules\Users\DTOs\UserListData;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListUsersQuery
{
    /**
     * The applicant accounts, searched by name, email and phone.
     *
     * @return Collection<int, User>
     */
    public function execute(UserListData $filters): Collection
    {
        $search = $filters->search;

        return User::query()
            ->when($search !== '', function ($query) use ($search) {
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
