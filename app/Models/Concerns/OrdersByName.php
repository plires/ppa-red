<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait OrdersByName
{
    /**
     * Alphabetical order for select options, keeping the "Otro" catch-all last.
     */
    public function scopeOrderedByName(Builder $query): Builder
    {
        return $query
            ->orderByRaw("CASE WHEN name = 'Otro' THEN 1 ELSE 0 END")
            ->orderBy('name');
    }
}
