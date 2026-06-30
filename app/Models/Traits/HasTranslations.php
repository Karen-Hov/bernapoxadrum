<?php

namespace App\Models\Traits;

use App\Models\Translate;
use Illuminate\Support\Facades\DB;

trait HasTranslations
{
    public function translate()
    {
        return $this->hasMany(Translate::class, 'page_id', 'id')
            ->where('type', $this->getTranslationType());
    }

    abstract protected function getTranslationType(): string;

    public static function storeItem($request)
    {
        $item = new static();
        return static::saveItem($request, $item);
    }

    public static function updateItem($request, $id)
    {
        $item = static::find($id);
        return static::saveItem($request, $item);
    }

    public static function saveItem($request, $item)
    {
        DB::transaction(function () use ($request, $item) {
            static::fillItemAttributes($request, $item);
            $item->save();
            Translate::storeTranslate($request, $item->id);
        });

        return $item;
    }

    protected static function fillItemAttributes($request, $item)
    {
        // Override in models that need to set additional attributes
    }

    public static function deleteItemRow($id)
    {
        $instance = new static();
        static::where('id', $id)->delete();
        Translate::where('page_id', $id)
            ->where('type', $instance->getTranslationType())
            ->delete();
        return true;
    }

    public static function getLocalized()
    {
        return static::with(['translate' => function ($q) {
            $q->where('code', app()->getLocale());
        }])->get();
    }
}
