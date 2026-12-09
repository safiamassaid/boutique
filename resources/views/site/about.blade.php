@extends('layouts.site', ['pageTitle' => __('À propos'), 'metaDescription' => setting('about_page_intro'), 'ogImage' => setting('about_page_image') ?: setting('about_page_banner')])

@section('content')
@php
    $stats = collect([1, 2, 3])->map(fn ($i) => ['value' => setting("about_stat_{$i}_value"), 'label' => setting("about_stat_{$i}_label")])
        ->filter(fn ($s) => filled($s['value']))->values();
    $values = collect([1, 2, 3])->map(fn ($i) => [
        'icon' => setting("about_value_{$i}_icon", 'sparkles'),
        'title' => setting("about_value_{$i}_title"),
        'text' => setting("about_value_{$i}_text"),
    ])->filter(fn ($v) => filled($v['title']))->values();
    $story = setting('about_page_story');
    $wa = whatsapp_link(setting('whatsapp_message'));
    $phone = setting('phone');
@endphp

@include('partials.page-hero', [
    'icon' => 'heart',
    'badge' => __('À propos'),
    'title' => setting('about_page_title', __('À propos')),
    'accent' => setting('about_page_accent'),
    'intro' => setting('about_page_intro'),
    'image' => setting('about_page_banner'),
])

{{-- Notre histoire --}}
@if(setting('about_page_story_title') || filled(strip_tags((string) $story)))
<section class="section container">
    <div @class(['about', 'about--page', 'about--solo' => ! setting('about_page_image')])>
        @if(setting('about_page_image'))
            <div class="about__img"><img src="{{ photo(setting('about_page_image')) }}" alt="{{ setting('shop_name') }}" loading="lazy"></div>
        @endif
        <div class="about__txt">
            <span class="eyebrow">{{ __('Notre histoire') }}</span>
            @if(setting('about_page_story_title'))<h2>{{ setting('about_page_story_title') }}</h2>@endif
            <div class="rich">{{ rich_text($story) }}</div>
        </div>
    </div>
</section>
@endif

{{-- Chiffres clés --}}
@if($stats->isNotEmpty())
<section class="container stats-wrap">
    <div class="stats-band" style="--n: {{ $stats->count() }}">
        @foreach($stats as $s)
            <div class="stats-band__item">
                <strong dir="ltr">{{ $s['value'] }}</strong>
                @if($s['label'])<span>{{ $s['label'] }}</span>@endif
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Nos valeurs --}}
@if($values->isNotEmpty())
<section class="section container">
    <div class="section-head section-head--center">
        <div>
            <span class="eyebrow">{{ __('Nos valeurs') }}</span>
            @if(setting('about_values_title'))<h2>{{ setting('about_values_title') }}</h2>@endif
        </div>
    </div>
    <div class="values" style="--n: {{ $values->count() }}">
        @foreach($values as $v)
            <div class="value">
                <span class="value__ico">{{ icon($v['icon'], 24) }}</span>
                <h3>{{ $v['title'] }}</h3>
                @if($v['text'])<p>{{ $v['text'] }}</p>@endif
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Une question ? --}}
@if(setting('about_page_cta', '1') === '1' && ($wa || $phone || setting('contact_form_enabled') === '1'))
<section class="section container">
    <div class="cta">
        <span class="cta__ico">{{ icon('message-circle', 24) }}</span>
        <h2>{{ __('Une question ? Parlons-en.') }}</h2>
        <p>{{ __('Notre équipe vous répond par téléphone, sur WhatsApp ou via le formulaire de contact.') }}</p>
        <div class="cta__actions">
            @if($wa)<a href="{{ $wa }}" class="btn btn--lg" target="_blank" rel="noopener">{{ icon('whatsapp', 19) }}{{ __('Écrire sur WhatsApp') }}</a>@endif
            <a href="{{ route('contact') }}" class="btn btn--lg btn--outline">{{ icon('mail', 18) }}{{ __('Nous contacter') }}</a>
        </div>
    </div>
</section>
@endif

@include('partials.faq', ['faq' => $faq])
@endsection
