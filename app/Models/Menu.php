<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use App\Models\Scopes\LocaleScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use HasFactory, HasTranslations, LocaleScope;

    protected $fillable = ['*'];

    protected function getTranslationType(): string
    {
        return 'menu';
    }

    public function post()
    {
        return $this->belongsTo('App/Post');
    }

    public function submenu()
    {
        return $this->hasMany(SubMenu::class);
    }

    public static function storeMenu($request)
    {
        return static::storeItem($request);
    }

    public static function updateMenu($request, $id)
    {
        return static::updateItem($request, $id);
    }

    public static function getCategories()
    {
        return static::getLocalized();
    }

    public static function getMenusWithSubmenus()
    {
        return static::with([
            'translate' => function ($q) {
                $q->where('code', app()->getLocale())->where('type', 'menu');
            },
            'submenu.translate' => function ($s) {
                $s->where('code', app()->getLocale())->where('type', 'submenu');
            },
        ])->get();
    }
}
