<?php

namespace App\Http\Modules\Notifications\DTOs;

class NotificationListData
{
    public function __construct(public readonly int $perPage = 20) {}

    /**
     * @param  array<string, mixed>  $query  the query string; per_page is kept between 1 and 100
     */
    public static function fromArray(array $query): self
    {
        return new self(perPage: min(max((int) data_get($query, 'per_page', 20), 1), 100));
    }
}
