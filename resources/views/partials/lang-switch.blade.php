{{-- Sélecteur de langue : FR | EN | عربي --}}
@php $langs = \App\Support\Locales::enabled(); @endphp
@if(count($langs) > 1)
    <div class="lang {{ $class ?? '' }}" role="group" aria-label="{{ __('Langue') }}">
        @foreach($langs as $l)
            <a href="{{ request()->fullUrlWithQuery(['lang' => $l]) }}" lang="{{ $l }}" hreflang="{{ $l }}" title="{{ \App\Support\Locales::NAMES[$l] }}"
               @class(['on' => $l === app()->getLocale()]) @if($l === app()->getLocale()) aria-current="true" @endif>{{ \App\Support\Locales::SHORT[$l] }}</a>
        @endforeach
    </div>
@endif
