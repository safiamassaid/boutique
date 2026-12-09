@extends('layouts.admin')
@section('title', $groups[$group]['label'])
@section('actions')
    <a href="{{ route('home') }}" target="_blank" class="btn btn--ghost">{{ icon('eye', 16) }}Voir le résultat</a>
@endsection

@use('App\Support\Locales')

@section('content')
@php
    $extra = Locales::extra();
    $values = \App\Models\Setting::allValues();
@endphp
<div class="tabs">
    @foreach($groups as $key => $g)
        <a href="{{ route('admin.settings', $key) }}" @class(['on' => $key === $group])>{{ $g['label'] }}</a>
    @endforeach
</div>

@isset($groups[$group]['intro'])<div class="flash flash--info">{{ $groups[$group]['intro'] }}</div>@endisset

<form method="post" action="{{ route('admin.settings.update', $group) }}" enctype="multipart/form-data" class="panel form">
    @csrf @method('PUT')
    @foreach($fields as $key => $f)
        @php $val = old($key, setting($key, $f['default'] ?? null)); @endphp
        @if(isset($f['i18n']) && in_array($f['type'], ['text', 'textarea', 'richtext']) && $extra)
            {{-- Texte traduisible : français + une ligne par langue activée --}}
            <div class="field">
                <span>{{ $f['label'] }}</span>
                <div class="i18n">
                    @foreach([Locales::BASE, ...$extra] as $loc)
                        @php
                            $name = $loc === Locales::BASE ? $key : $key.'_'.$loc;
                            $v = $loc === Locales::BASE ? $val : old($name, \App\Models\Setting::translation($key, $loc, $values));
                        @endphp
                        <label class="i18n__row">
                            <b title="{{ Locales::ADMIN_NAMES[$loc] }}">{{ strtoupper($loc) }}</b>
                            @if(in_array($f['type'], ['textarea', 'richtext']))
                                <textarea name="{{ $name }}" rows="{{ $f['rows'] ?? 3 }}" dir="{{ Locales::dir($loc) }}" @if($f['type'] === 'richtext') data-rich @endif @if($loc !== Locales::BASE) placeholder="Vide : le texte français est affiché" data-placeholder="Vide : le texte français est affiché" @endif>{{ $v }}</textarea>
                            @else
                                <input type="text" name="{{ $name }}" value="{{ $v }}" dir="{{ Locales::dir($loc) }}" @if($loc !== Locales::BASE) placeholder="Vide : le texte français est affiché" @endif>
                            @endif
                        </label>
                    @endforeach
                </div>
                @isset($f['help'])<small>{{ $f['help'] }}</small>@endisset
            </div>
            @continue
        @endif
        @switch($f['type'])
            @case('toggle')
                <label class="switch-row">
                    <input type="hidden" name="{{ $key }}" value="0">
                    <input type="checkbox" name="{{ $key }}" value="1" @checked($val === '1' || $val === 1 || $val === true)>
                    <span class="switch"></span>
                    <span><strong>{{ $f['label'] }}</strong>@isset($f['help'])<small>{{ $f['help'] }}</small>@endisset</span>
                </label>
                @break
            @case('image')
                <div class="field">
                    <span>{{ $f['label'] }}</span>
                    <div class="img-field">
                        <div class="img-prev" data-preview="{{ $key }}">
                            @if(setting($key))<img src="{{ thumb(setting($key)) }}" alt="">@else<em>Aucune image</em>@endif
                        </div>
                        <div>
                            <input type="file" name="{{ $key }}" accept="image/*" data-preview-input="{{ $key }}">
                            @if(setting($key))<label class="check"><input type="checkbox" name="{{ $key }}_remove" value="1"> Supprimer l'image</label>@endif
                            @isset($f['help'])<small>{{ $f['help'] }}</small>@endisset
                        </div>
                    </div>
                </div>
                @break
            @default
                <label class="field">
                    <span>{{ $f['label'] }}</span>
                    @if(in_array($f['type'], ['textarea', 'richtext']))
                        <textarea name="{{ $key }}" rows="{{ $f['rows'] ?? ($key === 'map_embed' ? 4 : 3) }}" @if($f['type'] === 'richtext') data-rich @endif>{{ $val }}</textarea>
                    @elseif($f['type'] === 'select')
                        <select name="{{ $key }}">
                            @foreach($f['options'] as $ov => $ol)
                                <option value="{{ $ov }}" @selected((string) $val === (string) $ov)>{{ $ol }}</option>
                            @endforeach
                        </select>
                    @elseif($f['type'] === 'color')
                        <div class="color-field">
                            <input type="color" value="{{ $val }}" oninput="this.nextElementSibling.value=this.value">
                            <input type="text" name="{{ $key }}" value="{{ $val }}" pattern="#[0-9a-fA-F]{6}" oninput="if(/^#[0-9a-f]{6}$/i.test(this.value))this.previousElementSibling.value=this.value">
                        </div>
                    @elseif($f['type'] === 'number')
                        <input type="number" name="{{ $key }}" value="{{ $val }}" min="0" step="any" class="field--short">
                    @else
                        <input type="{{ in_array($f['type'], ['email', 'url']) ? $f['type'] : 'text' }}" name="{{ $key }}" value="{{ $val }}">
                    @endif
                    @isset($f['help'])<small>{{ $f['help'] }}</small>@endisset
                </label>
        @endswitch
    @endforeach
    <div class="form__foot"><button class="btn btn--acc">Enregistrer</button></div>
</form>
@endsection
