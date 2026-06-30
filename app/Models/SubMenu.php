<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubMenu extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = ['*'];
    protected $table = 'sub_menus';

    protected function getTranslationType(): string
    {
        return 'submenu';
    }

    public function post()
    {
        return $this->belongsTo(Post::class);
    }

    public function menu()
    {
        return $this->hasMany(Menu::class, 'id', 'menu_id');
    }

    public function menus()
    {
        return $this->belongsTo(Menu::class, 'id', 'menu_id');
    }

    protected static function fillItemAttributes($request, $item)
    {
        $item->menu_id = $request['cat'];
        $item->price = $request['price'];
    }

    public static function storeSubMenu($request)
    {
        return static::storeItem($request);
    }

    public static function updateSubMenu($request, $id)
    {
        return static::updateItem($request, $id);
    }

    public static function getSubmenu()
    {
        return static::getLocalized();
    }
}
