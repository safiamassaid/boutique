<?php

namespace App\Support;

/**
 * Photos légères pour un site rapide, même sur téléphone (extension GD de PHP).
 *
 * - Une photo envoyée depuis le tableau de bord est réduite (1600 px au plus) et recompressée :
 *   souvent 5 à 20 fois plus légère, sans différence visible. Un gros PNG sans transparence
 *   (une photo enregistrée en PNG) devient un JPEG ; un logo détouré reste en PNG.
 * - Chaque photo a une miniature « -sm » (640 px) pour les cartes produits, les listes et le logo.
 * - Une ancienne photo trop lourde reçoit une version allégée « -lg » pour l'affichage en grand.
 *
 * Les miniatures et versions allégées qui manquent sont créées juste après l'envoi d'une page
 * (le visiteur n'attend pas), ou toutes d'un coup avec : php artisan boutique:images
 * Si GD manque ou si une image ne peut pas être traitée, l'image d'origine est simplement utilisée.
 * Les photos déjà en ligne ne sont jamais modifiées : seules des copies allégées sont ajoutées.
 */
class Image
{
    /** Côté le plus long d'une photo affichée en grand (fiche produit, bandeau…). */
    public const MAX = 1600;

    /** Côté le plus long d'une miniature (cartes, listes, logo). */
    public const THUMB = 640;

    /** Au-delà de ce poids, une photo reçoit une version allégée pour l'affichage en grand (voir needsLarge). */
    public const HEAVY = 700 * 1024;

    /** Un PNG plus lourd que ça est presque toujours une photo : sa version allégée peut être un JPEG. */
    private const PNG_PHOTO = 300 * 1024;

    /** Créations différées au plus par page affichée (le reste se fera aux pages suivantes). */
    private const PER_REQUEST = 6;

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /** Variantes à créer après l'envoi de la page : [fichier variante => [fichier source, taille max]]. */
    private static array $queued = [];

    /**
     * Adresse de la meilleure version d'une image envoyée : 'sm' = miniature, 'lg' = grande photo allégée.
     * Repli : l'image d'origine (la variante manquante est alors créée pour les visites suivantes).
     */
    public static function url(?string $path, string $size): ?string
    {
        if (! $path || ! str_starts_with($path, 'uploads/') || static::isVariant($path) || ! static::supported($path)) {
            return media($path);
        }
        $file = public_path($path);
        if (! is_file($file) || ($size === 'lg' && ! static::needsLarge($file))) {
            return media($path); // introuvable, ou déjà assez légère pour être affichée telle quelle
        }
        foreach (static::candidates($path, $size) as $variant) {
            if (is_file(public_path($variant))) {
                return asset($variant);
            }
        }
        static::later($file, public_path(static::variantPath($path, $size)), $size === 'sm' ? static::THUMB : static::MAX);

        return media($path);
    }

    /**
     * Photo qui vient d'être envoyée : allégée sur place, puis sa miniature.
     * Renvoie le chemin final du fichier (un gros PNG sans transparence devient un .jpg).
     */
    public static function optimizeUpload(string $file, int $max = self::MAX): string
    {
        // Logo, icône (petite taille max) : gardés dans leur format, pour des bords nets
        $final = static::resize($file, $file, $max, jpeg: $max >= 1000) ?? $file;
        static::resize($final, static::variantPath($final, 'sm'), static::THUMB);

        return $final;
    }

    /**
     * Cette photo mérite-t-elle une version allégée pour l'affichage en grand ?
     * Oui si elle est lourde, ou très grande en pixels (longue à décoder pour un téléphone).
     */
    public static function needsLarge(string $file): bool
    {
        if (filesize($file) > static::HEAVY) {
            return true;
        }
        $info = @getimagesize($file);

        return $info && max($info[0], $info[1]) > static::MAX * 1.25;
    }

    /** Fichiers d'une image : l'original et ses variantes possibles (pour les supprimer ensemble). */
    public static function files(string $path): array
    {
        return array_merge([$path], static::candidates($path, 'sm'), static::candidates($path, 'lg'));
    }

    /** Noms possibles d'une variante : même format que l'original, ou JPEG pour une photo PNG. */
    public static function candidates(string $path, string $size): array
    {
        $same = static::variantPath($path, $size);

        return static::ext($path) === 'png' ? [$same, static::withExt($same, 'jpg')] : [$same];
    }

    /** uploads/products/abc.jpg → uploads/products/abc-sm.jpg */
    public static function variantPath(string $path, string $suffix): string
    {
        $info = pathinfo($path);
        $ext = isset($info['extension']) ? '.'.$info['extension'] : '';

        return static::dir($path).$info['filename'].'-'.$suffix.$ext;
    }

    /** Est-ce une miniature ou une version allégée (et non une photo d'origine) ? */
    public static function isVariant(string $path): bool
    {
        return (bool) preg_match('/-(sm|lg)\.[a-z0-9]+$/i', $path);
    }

    /** Format que l'on sait alléger (JPEG, PNG, WebP). GIF animés, SVG et ICO restent tels quels. */
    public static function supported(string $path): bool
    {
        return in_array(static::ext($path), static::EXTENSIONS, true);
    }

    /**
     * Réduit $src à $max px (côté le plus long), la recompresse et l'enregistre dans $dest,
     * dans le même format (ou en JPEG si $jpeg et que c'est une photo PNG sans transparence).
     * L'original est gardé (ou copié) si la nouvelle version ne vaut pas la peine :
     * jamais plus lourde, et au moins 10 % plus légère quand la taille en pixels ne change pas.
     * $src et $dest peuvent être le même fichier (photo qui vient d'être envoyée).
     * Renvoie le chemin du fichier obtenu, ou null si l'image n'a pas pu être traitée.
     */
    public static function resize(string $src, string $dest, int $max, bool $jpeg = true): ?string
    {
        $tmp = null;
        try {
            if (! function_exists('imagecreatetruecolor') || ! static::supported($src) || ! is_file($src)) {
                return null;
            }
            $info = @getimagesize($src);
            if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
                return null;
            }
            [$w, $h, $type] = $info;
            if ($w < 1 || $h < 1 || ! static::enoughMemory($w, $h, $max)) {
                return null;
            }

            $img = match ($type) {
                IMAGETYPE_JPEG => @imagecreatefromjpeg($src),
                IMAGETYPE_PNG => @imagecreatefrompng($src),
                default => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false,
            };
            if (! $img) {
                return null;
            }
            if ($type === IMAGETYPE_JPEG) {
                // Photo de téléphone : remise dans le bon sens (sinon elle s'afficherait couchée)
                $img = static::orient($img, $src);
                if ($img === null) {
                    return null; // sens inconnu (extension exif absente) : on garde l'original
                }
            } elseif (! imageistruecolor($img)) {
                imagepalettetotruecolor($img);
            }

            // Photo enregistrée en PNG (lourde, sans transparence) : bien plus légère en JPEG
            $toJpeg = $jpeg && $type === IMAGETYPE_PNG && filesize($src) > static::PNG_PHOTO && static::opaque($img);
            $outType = $toJpeg ? IMAGETYPE_JPEG : $type;
            $target = $toJpeg ? static::withExt($dest, 'jpg') : $dest;

            $w = imagesx($img);
            $h = imagesy($img);
            $scale = min(1, $max / max($w, $h));
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));

            $out = imagecreatetruecolor($nw, $nh);
            if ($outType !== IMAGETYPE_JPEG) { // garde la transparence (logo PNG…)
                imagealphablending($out, false);
                imagesavealpha($out, true);
                imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            } elseif ($type !== IMAGETYPE_JPEG) { // PNG → JPEG : les rares points semi-transparents se posent sur du blanc
                imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
            }
            imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

            $tmp = $target.'.'.bin2hex(random_bytes(4)).'.tmp';
            if ($outType === IMAGETYPE_JPEG) {
                imageinterlace($out, true); // JPEG progressif : s'affiche dès le début du chargement
            }
            $saved = match ($outType) {
                IMAGETYPE_JPEG => imagejpeg($out, $tmp, 82),
                IMAGETYPE_PNG => imagepng($out, $tmp, 9),
                default => imagewebp($out, $tmp, 80),
            };
            if (! $saved || ! is_file($tmp) || filesize($tmp) === 0) {
                return null;
            }

            // Ça ne vaut pas la peine ? On garde l'original (pas de perte de qualité pour rien).
            // (Juste aussi pour une photo de téléphone : les navigateurs lisent son sens dans la balise EXIF.)
            if (filesize($tmp) >= filesize($src) * ($scale < 1 ? 1 : 0.9)) {
                if ($dest === $src) {
                    return $src;
                }
                @unlink($tmp);
                $tmp = $dest.'.'.bin2hex(random_bytes(4)).'.tmp';
                if (! @copy($src, $tmp) || ! @rename($tmp, $dest)) {
                    return null;
                }
                $tmp = null;

                return $dest;
            }
            if (! @rename($tmp, $target)) {
                return null;
            }
            $tmp = null;
            if ($dest === $src && $target !== $src) {
                @unlink($src); // le PNG d'origine est remplacé par sa version JPEG
            }

            return $target;
        } catch (\Throwable) {
            return null;
        } finally {
            if ($tmp && is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    /** Crée la variante après l'envoi de la page : le visiteur n'attend pas. */
    private static function later(string $src, string $dest, int $max): void
    {
        if (isset(static::$queued[$dest]) || count(static::$queued) >= static::PER_REQUEST || app()->runningInConsole()) {
            return;
        }
        if (static::$queued === []) {
            app()->terminating(function () {
                foreach (static::$queued as $variant => [$source, $size]) {
                    static::resize($source, $variant, $size);
                }
                static::$queued = [];
            });
        }
        static::$queued[$dest] = [$src, $max];
    }

    /**
     * Remet droite une photo JPEG d'après sa balise EXIF « Orientation ».
     * Renvoie l'image (tournée si besoin), ou null si le sens ne peut pas être lu.
     */
    private static function orient(\GdImage $img, string $src): ?\GdImage
    {
        if (! function_exists('exif_read_data')) {
            return null;
        }
        $exif = @exif_read_data($src);
        $o = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
        if ($o < 2 || $o > 8) {
            return $img;
        }
        $out = match ($o) {
            3, 4 => imagerotate($img, 180, 0),
            5, 6 => imagerotate($img, -90, 0),
            7, 8 => imagerotate($img, 90, 0),
            default => $img,
        };
        if (! $out) {
            return null;
        }
        if (in_array($o, [2, 4, 5, 7], true)) {
            imageflip($out, IMG_FLIP_HORIZONTAL);
        }

        return $out;
    }

    /**
     * Image pratiquement opaque (une photo) ? Aucun point vraiment transparent sur une grille et
     * sur les bords (là où un logo détouré l'est), et très peu de points semi-transparents
     * (bord d'export…, sans effet visible une fois posés sur du blanc).
     */
    private static function opaque(\GdImage $img): bool
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $alpha = fn (int $x, int $y) => (imagecolorat($img, $x, $y) >> 24) & 0x7F; // 0 opaque … 127 transparent
        $samples = $soft = 0;
        for ($y = 0; $y < $h; $y += max(1, intdiv($h, 64))) {
            for ($x = 0; $x < $w; $x += max(1, intdiv($w, 64))) {
                $a = $alpha($x, $y);
                if ($a === 127) {
                    return false;
                }
                $samples++;
                $soft += $a > 0 ? 1 : 0;
            }
        }
        for ($x = 0; $x < $w; $x += max(1, intdiv($w, 256))) {
            if ($alpha($x, 0) === 127 || $alpha($x, $h - 1) === 127) {
                return false;
            }
        }
        for ($y = 0; $y < $h; $y += max(1, intdiv($h, 256))) {
            if ($alpha(0, $y) === 127 || $alpha($w - 1, $y) === 127) {
                return false;
            }
        }

        return $soft <= $samples * 0.05;
    }

    /** Assez de mémoire pour ouvrir la photo ? Sinon on en demande plus (photos de 48 Mpx…). */
    private static function enoughMemory(int $w, int $h, int $max): bool
    {
        // Photo d'origine + copie tournée + version réduite, en octets (estimation prudente)
        $need = (int) ($w * $h * 9 + $max * $max * 5) + 16 * 1024 * 1024;
        $limit = static::bytes((string) ini_get('memory_limit'));
        if ($limit <= 0) {
            return true; // pas de limite
        }
        $wanted = memory_get_usage(true) + $need;
        if ($wanted <= $limit) {
            return true;
        }
        if ($wanted > 1024 * 1024 * 1024) {
            return false; // photo démesurée : on garde l'original
        }
        @ini_set('memory_limit', (string) $wanted);

        return static::bytes((string) ini_get('memory_limit')) >= $wanted;
    }

    /** « 128M » → 134217728 ; « -1 » → -1 (pas de limite). */
    private static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $n = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private static function ext(string $path): string
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION));
    }

    /** Dossier d'un chemin, avec la barre finale ('' si aucun). */
    private static function dir(string $path): string
    {
        $dir = pathinfo($path, PATHINFO_DIRNAME);

        return ($dir === '.' || $dir === '') ? '' : $dir.'/';
    }

    /** uploads/a/photo.png → uploads/a/photo.jpg */
    private static function withExt(string $path, string $ext): string
    {
        return static::dir($path).pathinfo($path, PATHINFO_FILENAME).'.'.$ext;
    }
}
