@extends('layouts.site')

@section('content')
@php
    // Cadre à droite du titre : une photo et un court texte, réglables dans Paramètres → Page d'accueil
    $heroImage = setting('hero_image');
    $heroBg = setting('hero_background') ? photo(setting('hero_background')) : null;
    $capLabel = setting('hero_image_label');
    $capTitle = setting('hero_image_title');
    $capLink = trim((string) setting('hero_image_link'));
    $capLink = preg_match('~^(/(?!/)|https?://)~i', $capLink) ? $capLink : null; // seulement /page ou http(s)://
    $capExternal = $capLink && preg_match('~^https?://~i', $capLink) && parse_url($capLink, PHP_URL_HOST) !== request()->getHost();
    $wa = whatsapp_link(setting('whatsapp_message'));
    $phone = setting('phone');
@endphp
{{-- La grande photo de fond est demandée dès le début du chargement --}}
@if($heroBg)
    @push('head')<link rel="preload" as="image" href="{{ $heroBg }}" fetchpriority="high">@endpush
@endif

{{-- ===== Bandeau principal ===== --}}
<section @class(['hero', 'hero--photo' => setting('hero_background'), 'hero--fade-'.setting('hero_background_fade', 'medium')])>
    @if($heroBg)
        <div class="hero__bg" style="background-image:url('{{ $heroBg }}')" aria-hidden="true"></div>
    @endif
    <div class="container hero__in">
        <div class="hero__text">
            @if(setting('hero_badge'))<span class="pill">{{ icon('sparkles', 15) }}{{ setting('hero_badge') }}</span>@endif
            <h1>
                {{ setting('hero_title') }}
                @if(setting('hero_title_accent'))<em class="accent">{{ setting('hero_title_accent') }}</em>@endif
            </h1>
            @if(setting('hero_subtitle'))<p class="lead">{!! nl2br(e(setting('hero_subtitle'))) !!}</p>@endif
            <div class="hero__actions">
                @if(setting('hero_button_text'))
                    <a href="{{ setting('hero_button_link', route('products')) }}" class="btn btn--lg">{{ setting('hero_button_text') }}{{ icon('arrow-right', 18) }}</a>
                @endif
                @if($wa)
                    <a href="{{ $wa }}" class="btn btn--lg btn--outline" target="_blank" rel="noopener"><span class="dot" aria-hidden="true"></span>{{ __('Nous écrire sur WhatsApp') }}</a>
                @endif
            </div>
            @if(setting('hero_proof'))
                <div class="proof">
                    <span class="proof__faces" aria-hidden="true"><span>{{ icon('user', 14) }}</span><span>{{ icon('user', 14) }}</span><span>{{ icon('user', 14) }}</span></span>
                    <span>{{ setting('hero_proof') }}</span>
                </div>
            @endif
        </div>

        <div class="hero__visual">
            <div class="hero__frame">
                @if($heroImage)
                    <img src="{{ photo($heroImage) }}" alt="{{ $capTitle ?: setting('hero_title') }}" fetchpriority="high">
                @else
                    <div class="hero__ph" aria-hidden="true"><span>{{ mb_strtoupper(mb_substr(setting('shop_name', 'M'), 0, 1)) }}</span></div>
                @endif
                @if($capLabel || $capTitle)
                    @if($capLink)<a href="{{ $capLink }}" class="hero__spot" @if($capExternal) target="_blank" rel="noopener" @endif>@else<div class="hero__spot">@endif
                        <span>
                            @if($capLabel)<small>{{ $capLabel }}</small>@endif
                            @if($capTitle)<strong>{{ $capTitle }}</strong>@endif
                        </span>
                        @if($capLink){{ icon('arrow-right', 18, 'hero__spot-go') }}@endif
                    @if($capLink)</a>@else</div>@endif
                @endif
            </div>
            @if(setting('hero_card_title'))
                <div class="hero__badge">
                    <span class="hero__badge-ico">{{ icon('banknote', 18) }}</span>
                    <span><strong>{{ setting('hero_card_title') }}</strong>@if(setting('hero_card_text'))<small>{{ setting('hero_card_text') }}</small>@endif</span>
                </div>
            @endif
        </div>
    </div>
</section>

{{-- ===== Points forts ===== --}}
@if(setting('show_features') === '1')
<section class="section section--features" id="garanties">
    <div class="container features">
        @foreach([1, 2, 3] as $i)
            @if(setting("feature_{$i}_title"))
                <div class="feature">
                    <span class="feature__num">0{{ $i }}</span>
                    <div>
                        <h3>{{ setting("feature_{$i}_title") }}</h3>
                        <p>{{ setting("feature_{$i}_text") }}</p>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
</section>
@endif

{{-- ===== Catégories ===== --}}
@if(setting('show_categories') === '1' && $categories->isNotEmpty())
<section class="section container" id="categories">
    <div class="section-head">
        <div>
            <span class="eyebrow">{{ __('Explorer par univers') }}</span>
            <h2>{{ setting('categories_title') }}</h2>
        </div>
        <a href="{{ route('products') }}" class="link-arrow">{{ __('Voir tout le catalogue') }}{{ icon('arrow-up-right', 16) }}</a>
    </div>
    <div class="cats">
        @foreach($categories as $cat)
            <a href="{{ route('products', ['categorie' => $cat->slug]) }}" class="cat">
                @if($cat->image)
                    <img src="{{ thumb($cat->image) }}" alt="" loading="lazy" decoding="async">
                @else
                    <span class="ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($cat->tr('name'), 0, 1)) }}</span>
                @endif
                <span class="cat__label">
                    <strong>{{ $cat->tr('name') }}</strong>
                    <small>{{ trans_choice('{0} Aucun produit|{1} :count produit|[2,*] :count produits', $cat->products_count) }}</small>
                </span>
                <span class="cat__go" aria-hidden="true">{{ icon('arrow-up-right', 18) }}</span>
            </a>
        @endforeach
    </div>
</section>
@endif

{{-- ===== Coups de cœur ===== --}}
@if(setting('show_featured') === '1' && $featured->isNotEmpty())
@php $featuredCats = $featured->pluck('category')->filter()->unique('id')->values(); @endphp
<section class="section container" id="coups-de-coeur">
    <div class="section-head">
        <div>
            <span class="eyebrow">{{ __('Sélection du moment') }}</span>
            <h2>{{ setting('featured_title') }}</h2>
        </div>
        @if($featuredCats->count() > 1)
            {{-- Filtres (affichés seulement si JavaScript est actif) --}}
            <div class="chips" data-filter-for="featured-grid" hidden>
                <button type="button" class="chip on" data-filter-value="">{{ __('Tous les produits') }}</button>
                @foreach($featuredCats as $c)
                    <button type="button" class="chip" data-filter-value="{{ $c->id }}">{{ $c->tr('name') }}</button>
                @endforeach
            </div>
        @endif
    </div>
    <div class="grid" id="featured-grid">
        @foreach($featured as $product)
            @include('partials.product-card')
        @endforeach
    </div>
    <div class="section-foot">
        <a href="{{ route('products') }}" class="btn btn--outline">{{ __('Voir tous les produits') }}{{ icon('arrow-right', 17) }}</a>
    </div>
</section>
@endif

{{-- ===== À propos ===== --}}
@if(setting('show_about') === '1')
<section class="section container">
    <div @class(['about', 'about--solo' => ! setting('about_image')])>
        @if(setting('about_image'))
            <div class="about__img"><img src="{{ photo(setting('about_image')) }}" alt="" loading="lazy" decoding="async"></div>
        @endif
        <div class="about__txt">
            <span class="eyebrow">{{ __('Notre histoire') }}</span>
            <h2>{{ setting('about_title') }}</h2>
            <p>{!! nl2br(e(setting('about_text'))) !!}</p>
            @if(setting('about_page', '1') === '1')
                <a href="{{ route('about') }}" class="btn btn--outline">{{ __('En savoir plus') }}{{ icon('arrow-right', 17) }}</a>
            @else
                <a href="{{ route('contact') }}" class="btn btn--outline">{{ __('Nous contacter') }}{{ icon('arrow-right', 17) }}</a>
            @endif
        </div>
    </div>
</section>
@endif

{{-- ===== Besoin d'un conseil ? ===== --}}
@if(setting('show_contact_block') === '1' && setting('cta_title') && ($wa || $phone))
<section class="section container">
    <div class="cta">
        <span class="cta__ico">{{ icon('message-circle', 24) }}</span>
        <h2>{{ setting('cta_title') }}</h2>
        @if(setting('cta_text'))<p>{{ setting('cta_text') }}</p>@endif
        <div class="cta__actions">
            @if($wa)<a href="{{ $wa }}" class="btn btn--lg" target="_blank" rel="noopener">{{ icon('whatsapp', 19) }}{{ __('Commander sur WhatsApp') }}</a>@endif
            @if($phone)<a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="btn btn--lg btn--outline">{{ icon('phone', 18) }}<span>{!! __('Appeler le :phone', ['phone' => '<bdi dir="ltr">'.e($phone).'</bdi>']) !!}</span></a>@endif
        </div>
    </div>
</section>
@endif
@endsection
