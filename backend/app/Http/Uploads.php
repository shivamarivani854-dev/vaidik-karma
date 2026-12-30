<?php

namespace App\Http;

use App\Domain\Shared\Problem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Uploads
{
    /** Photos are redrawn before saving, which removes location and other hidden data. */
    public static function store(UploadedFile $file, string $dir, string $disk = 'local'): string
    {
        $name = $dir.'/'.Str::ulid();
        if ($file->getMimeType() === 'application/pdf') {
            Storage::disk($disk)->put($name.'.pdf', $file->getContent());

            return $name.'.pdf';
        }
        $img = @imagecreatefromstring($file->getContent());
        if (! $img) {
            throw new Problem('FILE_NOT_READABLE', 'This photo could not be read. Try another one.', 'यह फोटो पढ़ी नहीं जा सकी। दूसरी भेजें।');
        }
        $rotate = match (function_exists('exif_read_data') ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) : 1) {
            3 => 180, 6 => -90, 8 => 90, default => 0
        };
        if ($rotate) {
            $img = imagerotate($img, $rotate, 0);
        }
        if (max(imagesx($img), imagesy($img)) > 2000) {
            $scale = 2000 / max(imagesx($img), imagesy($img));
            $img = imagescale($img, (int) (imagesx($img) * $scale), (int) (imagesy($img) * $scale));
        }
        $flat = imagecreatetruecolor(imagesx($img), imagesy($img));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
        ob_start();
        imagejpeg($flat, null, 85);
        Storage::disk($disk)->put($name.'.jpg', ob_get_clean());

        return $name.'.jpg';
    }
}
