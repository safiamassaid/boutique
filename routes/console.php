<?php

use App\Support\Image;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Mot de passe oublié ? En SSH sur l'hébergeur :
|   php artisan boutique:admin votre@email.com NouveauMotDePasse
*/
Artisan::command('boutique:admin {email} {password}', function (string $email, string $password) {
    $user = \App\Models\User::updateOrCreate(
        ['email' => $email],
        ['name' => 'Admin', 'password' => \Illuminate\Support\Facades\Hash::make($password)]
    );
    $this->info("Compte administrateur prêt : {$user->email}");
})->purpose('Créer un administrateur ou réinitialiser son mot de passe');

/*
| Site plus rapide : miniatures et versions allégées des photos déjà envoyées.
| Elles se créent aussi toutes seules au fil des visites ; cette commande fait tout d'un coup :
|   php artisan boutique:images
| Les photos d'origine ne sont pas modifiées.
*/
Artisan::command('boutique:images', function () {
    $dir = public_path('uploads');
    if (! is_dir($dir)) {
        $this->info('Aucune photo envoyée pour le moment.');

        return;
    }
    $count = $made = $failed = 0;
    $big = ['before' => 0, 'after' => 0];   // photos affichées en grand
    $small = ['before' => 0, 'after' => 0]; // cartes, listes, logo
    foreach (File::allFiles($dir) as $file) {
        $path = 'uploads/'.str_replace('\\', '/', $file->getRelativePathname());
        if (Image::isVariant($path) || ! Image::supported($path)) {
            continue;
        }
        $count++;
        $full = $file->getPathname();
        $size = filesize($full);
        // Poids de la variante déjà créée (même format, ou .jpg pour une photo PNG), sinon null
        $existing = function (string $suffix) use ($path) {
            foreach (Image::candidates($path, $suffix) as $variant) {
                if (is_file(public_path($variant))) {
                    return filesize(public_path($variant));
                }
            }

            return null;
        };
        $wanted = ['sm' => Image::THUMB] + (Image::needsLarge($full) ? ['lg' => Image::MAX] : []);
        foreach ($wanted as $suffix => $max) {
            if ($existing($suffix) === null) {
                Image::resize($full, public_path(Image::variantPath($path, $suffix)), $max) !== null ? $made++ : $failed++;
            }
        }
        $big['before'] += $size;
        $big['after'] += $existing('lg') ?? $size;
        $small['before'] += $size;
        $small['after'] += $existing('sm') ?? $size;
    }
    $mb = fn (int $bytes) => number_format($bytes / 1048576, 1, ',', ' ').' Mo';
    $this->info("{$count} photo(s) vérifiée(s), {$made} version(s) légère(s) créée(s).");
    $this->line('Photos en grand : '.$mb($big['before']).' → '.$mb($big['after']));
    $this->line('Cartes, listes et logo : '.$mb($small['before']).' → '.$mb($small['after']));
    if ($failed) {
        $this->warn("{$failed} image(s) n'ont pas pu être allégées : leur version d'origine reste utilisée.");
    }
})->purpose('Crée les miniatures et versions allégées des photos déjà envoyées (site plus rapide)');
