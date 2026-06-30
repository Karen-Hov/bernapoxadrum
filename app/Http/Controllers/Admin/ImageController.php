<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class ImageController extends Controller
{
    public static $large_image_path = 'storage/posts/large/';
    public static $medium_image_path = 'storage/posts/medium/';
    public static $small_image_path = 'images/posts/small/';

    public function index(Request $request)
    {
        $request->validate([
            'images.*' => 'required|image|mimes:jpeg,png,gif,webp|max:10240',
        ]);

        $images = array();

        if (!$request->hasFile('images')) {
            return response()->json(['error' => 'No files uploaded'], 422);
        }

        foreach ($request->file('images') as $file) {
            if (!$file->isValid()) {
                continue;
            }

            $imagedetails = getimagesize($file->getPathname());
            $width = $imagedetails[0];
            $height = $imagedetails[1];

            $uploadPath = public_path('storage/posts/');
            $uploadName = date('Y-m-d-G-B') . substr(str_shuffle(str_repeat('01245vcseddey-09uj541254124512', 5)), 0, 3) . '.jpg';
            $restrainedQuality = 70;
            $sizeLimit = 1200;

            if ($file->getSize() > $sizeLimit) {
                $streamHandle = @fopen($file->getPathname(), 'r');
                $resource = imagecreatefromstring(stream_get_contents($streamHandle));

                if (!$resource) {
                    @fclose($streamHandle);
                    continue;
                }

                @fclose($streamHandle);
                imagejpeg($resource, $uploadPath . $uploadName, $restrainedQuality);
                imagedestroy($resource);
            } else {
                $file->move($uploadPath, $uploadName);
            }

            array_push($images, $uploadName);
            $this->cropImage($uploadPath . $uploadName, public_path('storage/posts/large/' . $uploadName), 457, 539);
            $this->cropImage($uploadPath . $uploadName, public_path('storage/posts/medium/' . $uploadName), 310, 324);
            $this->cropImage($uploadPath . $uploadName, public_path('storage/posts/small/' . $uploadName), 134, 114);
        }

        return response()->json($images, 200);
    }
    public function removeimg(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:posts,service',
        ]);

        $name = basename($request->name);
        $type = $request->type;

        Storage::delete('public/'.$type.'/'.$name);
        DB::table('gallery')->where('file', $name)->delete();
        return response()->json(['status' => true]);
    }

    public function cropImage($aInitialImageFilePath, $aNewImageFilePath, $aNewImageWidth, $aNewImageHeight)
    {

        if (($aNewImageWidth < 0) || ($aNewImageHeight < 0)) {
            return false;
        }

        // Массив с поддерживаемыми типами изображений
        $lAllowedExtensions = array(1 => "gif", 2 => "jpeg", 3 => "png");

        // Получаем размеры и тип изображения в виде числа
        list($lInitialImageWidth, $lInitialImageHeight, $lImageExtensionId) = getimagesize($aInitialImageFilePath);

        if (!array_key_exists($lImageExtensionId, $lAllowedExtensions)) {
            return false;
        }
        $lImageExtension = $lAllowedExtensions[$lImageExtensionId];

        // Получаем название функции, соответствующую типу, для создания изображения
        $func = 'imagecreatefrom' . $lImageExtension;
        // Создаём дескриптор исходного изображения
        $lInitialImageDescriptor = $func($aInitialImageFilePath);

        // Определяем отображаемую область

        $lInitialImageCroppingX = 0;
        $lInitialImageCroppingY = 0;
        if ($aNewImageWidth / $aNewImageHeight > $lInitialImageWidth / $lInitialImageHeight) {
            $lCroppedImageWidth = floor($lInitialImageWidth);
            $lCroppedImageHeight = floor($lInitialImageWidth * $aNewImageHeight / $aNewImageWidth);
            $lInitialImageCroppingY = floor(($lInitialImageHeight - $lCroppedImageHeight) / 2);
        } else {
            $lCroppedImageWidth = floor($lInitialImageHeight * $aNewImageWidth / $aNewImageHeight);
            $lCroppedImageHeight = floor($lInitialImageHeight);
            $lInitialImageCroppingX = floor(($lInitialImageWidth - $lCroppedImageWidth) / 2);
        }

        // Создаём дескриптор для выходного изображения
        $lNewImageDescriptor = imagecreatetruecolor($aNewImageWidth, $aNewImageHeight);
        imagecopyresampled($lNewImageDescriptor, $lInitialImageDescriptor, 0, 0, $lInitialImageCroppingX, $lInitialImageCroppingY, $aNewImageWidth, $aNewImageHeight, $lCroppedImageWidth, $lCroppedImageHeight);
        $func = 'image' . $lImageExtension;

        // сохраняем полученное изображение в указанный файл
        return $func($lNewImageDescriptor, $aNewImageFilePath);
    }

}
