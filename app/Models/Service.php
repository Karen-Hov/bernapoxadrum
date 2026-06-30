<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Service extends Model
{
    use HasFactory;
    protected $fillable = ['*'];

    public function translate()
    {
        return $this->hasMany(Translate::class, 'page_id', 'id')->where('type','service');
    }


    public static function storeService($request)
    {
        $service = new self();
        return self::saveService($request, $service);
    }

    public static function updateService($request, $id)
    {
        $service = self::find($id);
        if (!$service) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException("Service with ID {$id} not found.");
        }
        if ($request->file && $service->file) {
            $paths = [
                public_path('storage/service/'.$service->file),
                public_path('storage/service/small/'.$service->file),
                public_path('storage/service/medium/'.$service->file),
                public_path('storage/service/large/'.$service->file),
            ];
            foreach ($paths as $path) {
                if (file_exists($path)) {
                    unlink($path);
                } else {
                    Log::warning('Service file not found for cleanup: ' . $path);
                }
            }
        }
        return self::saveService($request, $service);
    }

    public static function saveService($request, $service)
    {
        DB::transaction(function() use($request, $service) {

            if ($request->hasFile('file')) {
                $image_tmp = $request['file'];
                if ($image_tmp->isValid()) {
                    $extension = $image_tmp->getClientOriginalExtension();
                    $file= time() . '.' . $extension;
                    $pathRep = $image_tmp->storeAs('public/service/', $file);
                    $pathRep = $image_tmp->storeAs('public/service/large/', $file);
                    $pathRep = $image_tmp->storeAs('public/service/medium/', $file);
                    $pathRep = $image_tmp->storeAs('public/service/small/', $file);
                    $service->file = $file;
                }
            }
            $service->price = $request['price'];
            $service->save();
            Translate::storeTranslate($request, $service->id);
        });

        return $service;
    }

    public static function deleteItemRow($id)
    {
        $service = Service::find($id);
        if (!$service) {
            return false;
        }

        if ($service->file) {
            $paths = [
                public_path('storage/service/'.$service->file),
                public_path('storage/service/small/'.$service->file),
                public_path('storage/service/medium/'.$service->file),
                public_path('storage/service/large/'.$service->file),
            ];
            foreach ($paths as $path) {
                if (file_exists($path)) {
                    unlink($path);
                } else {
                    Log::warning('Service file not found during deletion: ' . $path);
                }
            }
        }

        $service->delete();
        Translate::where('page_id', $id)->where('type', 'service')->delete();

        return true;
    }

}
