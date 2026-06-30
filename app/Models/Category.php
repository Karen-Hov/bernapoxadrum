<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory, HasTranslations;

    protected $table = 'categories';
    protected $fillable = ['*'];

    protected function getTranslationType(): string
    {
        return 'category';
    }

    public function post()
    {
        return $this->belongsTo('App/Post');
    }

    public static function storeCategory($request)
    {
        return static::storeItem($request);
    }

    public static function updateCategory($request, $id)
    {
        return static::updateItem($request, $id);
    }

    public static function getCategories()
    {
        return static::getLocalized();
    }
}
