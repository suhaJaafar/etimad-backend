<?php

namespace App\Http\Modules\Governorates\Queries;

use App\Models\Governorate;
use Illuminate\Database\Eloquent\Collection;

class ListGovernoratesQuery
{
    /**
     * Every governorate, biggest first, so pickers show Baghdad and Basra at the top; or the ones matching what was typed,
     * in any spelling (أربيل, اربيل, إربل, Erbil, هولير).
     *
     * @return Collection<int, Governorate>
     */
    public function execute(?string $query = null): Collection
    {
        if ($query !== null && trim($query) !== '') {
            return Governorate::search($query);
        }

        return Governorate::query()->orderBy('sort_order')->orderBy('id')->get();
    }
}
