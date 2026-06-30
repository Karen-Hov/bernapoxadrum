<?php

namespace App\Models;

use App\Models\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Service extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = ['*'];

    protected function getTranslationType(): string
    {
        return 'service';
    }

    protected static function fillItemAttributes($request, $item)
    {
        if ($request->hasFile('file')) {
            $image_tmp = $request['file'];
            if ($image_tmp->isValid()) {
                $extension = $image_tmp->getClientOriginalExtension();
                $file = time() . '.' . $extension;
                $image_tmp->storeAs('public/service/', $file);
                $image_tmp->storeAs('public/service/large/', $file);
                $image_tmp->storeAs('public/service/medium/', $file);
                $image_tmp->storeAs('public/service/small/', $file);
                $item->file = $file;
            }
        }
        $item->price = $request['price'];
    }

    private static function deleteServiceFiles($service)
    {
        if ($service->file) {
            $paths = ['', 'small/', 'medium/', 'large/'];
            foreach ($paths as $path) {
                $fullPath = public_path('storage/service/' . $path . $service->file);
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }
        }
    }

    public static function storeService($request)
    {
        return static::storeItem($request);
    }

    public static function updateService($request, $id)
    {
        $service = self::find($id);
        if ($request->file) {
            self::deleteServiceFiles($service);
        }
        return static::saveItem($request, $service);
    }

    public static function deleteItemRow($id)
    {
        $service = Service::find($id);
        if ($service) {
            self::deleteServiceFiles($service);
            $service->delete();
            Translate::where('page_id', $id)->where('type', 'service')->delete();
        }
        return true;
    }
}
