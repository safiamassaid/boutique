<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Les fichiers sont enregistrés directement dans public/uploads :
 * pas besoin de "storage:link", ce qui simplifie l'hébergement mutualisé / gratuit.
 * Les photos sont allégées à l'envoi et reçoivent une miniature (voir App\Support\Image).
 */
class Upload
{
    /** $max : côté le plus long de la photo enregistrée, en pixels (ex. 600 pour un logo). */
    public static function store(UploadedFile $file, string $folder, int $max = Image::MAX): string
    {
        $dir = public_path('uploads/'.$folder);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $name = date('Ymd').'-'.Str::random(12).'.'.$ext;
        $file->move($dir, $name);
        // Photo allégée + miniature (une photo enregistrée en PNG peut devenir un .jpg)
        $final = Image::optimizeUpload($dir.'/'.$name, $max);

        return 'uploads/'.$folder.'/'.basename($final);
    }

    /** Supprime l'image avec sa miniature et sa version allégée. */
    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            foreach (Image::files($path) as $file) {
                $full = public_path($file);
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
    }
}
