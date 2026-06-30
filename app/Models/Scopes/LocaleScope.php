<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;

trait LocaleScope
{
    public function scopeWithLocalizedTranslations(Builder $query, string $type)
    {
        return $query->with(['translate' => function ($q) use ($type) {
            $q->where('code', app()->getLocale())->where('type', $type);
        }]);
    }
}
