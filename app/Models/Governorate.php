<?php

namespace App\Models;

use App\Support\ArabicText;
use Database\Factories\GovernorateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One of Iraq's governorates. Reference data from the GeoNames snapshot in database/data/governorates.json; keyed by
 * geonames_id and ISO 3166-2 code.
 * Names are matched through ArabicText, so أربيل, اربيل, إربل, Erbil and Hewlêr all find the same row.
 */
#[Fillable(['geonames_id', 'iso_code', 'name_ar', 'name_en', 'aliases', 'latitude', 'longitude', 'sort_order'])]
class Governorate extends Model
{
    /** @use HasFactory<GovernorateFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'geonames_id' => 'integer',
            'aliases' => 'array',
            'latitude' => 'float',
            'longitude' => 'float',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Whether this name, however spelled, is one of the governorate's names.
     */
    public function isCalled(string $name): bool
    {
        $key = ArabicText::normalize($name);

        if ($key === '') {
            return false;
        }

        foreach ([$this->name_ar, $this->name_en, ...($this->aliases ?? [])] as $alias) {
            if (ArabicText::normalize($alias) === $key) {
                return true;
            }
        }

        return false;
    }

    /**
     * The governorate called this name, or null. There are only 19 rows, so comparing them in PHP beats a query.
     */
    public static function findByName(?string $name): ?self
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return static::query()->get()->first(fn (self $governorate) => $governorate->isCalled($name));
    }

    /**
     * The governorates whose name or alias starts with what was typed so far, for pickers.
     *
     * @return Collection<int, self>
     */
    public static function search(string $query): Collection
    {
        $key = ArabicText::normalize($query);

        return static::query()->orderBy('sort_order')->get()->filter(function (self $governorate) use ($key) {
            foreach ([$governorate->name_ar, $governorate->name_en, ...($governorate->aliases ?? [])] as $alias) {
                if ($key !== '' && str_starts_with(ArabicText::normalize($alias), $key)) {
                    return true;
                }
            }

            return false;
        })->values();
    }
}
