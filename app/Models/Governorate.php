<?php

namespace App\Models;

use App\Support\ArabicText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One of Iraq's governorates. Reference data from the GeoNames snapshot in database/data/governorates.json; keyed by
 * geonames_id and ISO 3166-2 code. aliases is a JSON list of the other spellings people use.
 */
#[Fillable(['geonames_id', 'iso_code', 'name_ar', 'name_en', 'aliases', 'latitude', 'longitude', 'sort_order'])]
class Governorate extends Model
{
    use HasFactory;

    public function applications()
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Every name of the governorate: the two names and the aliases.
     */
    public function names()
    {
        $aliases = is_string($this->aliases) ? json_decode($this->aliases, true) : $this->aliases;

        return [$this->name_ar, $this->name_en, ...(is_array($aliases) ? $aliases : [])];
    }

    /**
     * Whether this name, however spelled, is one of the governorate's names.
     */
    public function isCalled(string $name)
    {
        $key = ArabicText::normalize($name);

        if ($key === '') {
            return false;
        }

        foreach ($this->names() as $alias) {
            if (ArabicText::normalize($alias) === $key) {
                return true;
            }
        }

        return false;
    }

    /**
     * The governorate called this name, or null. There are only 19 rows, so comparing them in PHP beats a query.
     */
    public static function findByName(?string $name)
    {
        if ($name === null || trim($name) === '') {
            return null;
        }

        return static::query()->get()->first(fn (self $governorate) => $governorate->isCalled($name));
    }

    /**
     * The governorates whose name or alias starts with what was typed so far, for pickers.
     */
    public static function search(string $query)
    {
        $key = ArabicText::normalize($query);

        return static::query()->orderBy('sort_order')->get()->filter(function (self $governorate) use ($key) {
            foreach ($governorate->names() as $alias) {
                if ($key !== '' && str_starts_with(ArabicText::normalize($alias), $key)) {
                    return true;
                }
            }

            return false;
        })->values();
    }
}
