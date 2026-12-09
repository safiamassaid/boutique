<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Image;
use App\Support\Locales;
use App\Support\RichText;
use App\Support\Upload;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit(string $group = 'general')
    {
        $groups = config('shop.settings');
        abort_unless(isset($groups[$group]), 404);

        return view('admin.settings', [
            'groups' => $groups,
            'group' => $group,
            'fields' => $groups[$group]['fields'],
        ]);
    }

    public function update(Request $request, string $group)
    {
        $groups = config('shop.settings');
        abort_unless(isset($groups[$group]), 404);
        $fields = $groups[$group]['fields'];

        $rules = [];
        $names = collect($fields)->map(fn ($f) => $f['label'])->all();
        foreach ($fields as $key => $f) {
            $rules[$key] = match ($f['type']) {
                'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif,svg,ico|max:5120',
                'email' => 'nullable|email|max:190',
                'url' => 'nullable|url|max:500',
                'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'select' => 'nullable|in:'.implode(',', array_map('strval', array_keys($f['options']))),
                'toggle' => 'nullable',
                'number' => 'nullable|numeric|min:0|max:999999999',
                'textarea' => 'nullable|string|max:10000',
                'richtext' => 'nullable|string|max:20000',
                default => 'nullable|string|max:500',
            };
            // Traductions (anglais, arabe…) d'un texte : mêmes règles que le texte français
            if (isset($f['i18n'])) {
                foreach (Locales::extra() as $locale) {
                    $rules[$key.'_'.$locale] = $rules[$key];
                    $names[$key.'_'.$locale] = $f['label'].' ('.Locales::ADMIN_NAMES[$locale].')';
                }
            }
        }
        $request->validate($rules, [], $names);

        $current = Setting::allValues();
        foreach ($fields as $key => $f) {
            if ($f['type'] === 'image') {
                if ($request->boolean($key.'_remove')) {
                    Upload::delete($current[$key] ?? null);
                    Setting::put($key, null);
                }
                if ($request->hasFile($key)) {
                    Upload::delete($current[$key] ?? null);
                    // Taille adaptée à l'usage : logo 600 px, grandes photos de fond 1920 px…
                    Setting::put($key, Upload::store($request->file($key), 'settings', $f['max'] ?? Image::MAX));
                }
                continue;
            }
            if ($f['type'] === 'toggle') {
                Setting::put($key, $request->boolean($key) ? '1' : '0');
                continue;
            }
            if ($f['type'] === 'richtext') {
                // Texte mis en forme : seules les balises de mise en forme sont gardées
                Setting::put($key, RichText::clean($request->input($key)));
                foreach (isset($f['i18n']) ? Locales::extra() : [] as $locale) {
                    Setting::put($key.'_'.$locale, RichText::clean($request->input($key.'_'.$locale)));
                }
                continue;
            }
            Setting::put($key, $request->input($key));
            if (isset($f['i18n'])) {
                foreach (Locales::extra() as $locale) {
                    Setting::put($key.'_'.$locale, $request->input($key.'_'.$locale));
                }
            }
        }
        Setting::flush();

        return back()->with('success', 'Paramètres enregistrés.');
    }
}
