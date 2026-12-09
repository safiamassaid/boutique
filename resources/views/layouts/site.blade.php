@use('App\Support\Locales')
@php
    $locale = app()->getLocale();
    $locales = Locales::enabled();
    $rtl = Locales::isRtl();
    $shop = setting('shop_name', 'Ma Boutique');
    // En arabe, une police qui contient les lettres arabes est utilisée pour tout le texte.
    $bodyFont = $rtl ? setting('arabic_font', 'Cairo') : setting('body_font', 'Plus Jakarta Sans');
    $headFont = $rtl ? $bodyFont : setting('heading_font', 'Playfair Display');
    $fontsUrl = 'https://fonts.googleapis.com/css2?'.google_fonts_query($bodyFont, $headFont, ! $rtl).'&display=swap';
    // Listes déroulantes avec recherche (wilayas…) : chargées seulement sur les pages qui en ont
    $combo = request()->routeIs('checkout', 'contact');
    $title = trim(($pageTitle ?? null) ? $pageTitle.' — '.$shop : (setting('meta_title') ?: $shop.' — '.setting('tagline')), ' —');
    $socials = collect(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'])
        ->filter(fn ($l, $k) => setting($k));
    $cartOn = \App\Support\Cart::enabled();
    $cartCount = $cartOn ? \App\Support\Cart::count() : 0;
    $phone = setting('phone');
    $tel = preg_replace('/\s+/', '', (string) $phone);
    $radius = (int) setting('radius', 14);
    $nav = array_filter([
        ['url' => route('home'), 'label' => __('Accueil'), 'on' => request()->routeIs('home')],
        ['url' => route('products'), 'label' => __('Boutique'), 'on' => request()->routeIs('products', 'product')],
        setting('show_featured') === '1' ? ['url' => route('home').'#coups-de-coeur', 'label' => __('Coups de cœur'), 'on' => false] : null,
        setting('about_page', '1') === '1' ? ['url' => route('about'), 'label' => __('À propos'), 'on' => request()->routeIs('about')] : null,
        ['url' => route('contact'), 'label' => __('Contact'), 'on' => request()->routeIs('contact')],
    ]);
    // Lien WhatsApp : bulle flottante sur ordinateur, onglet de la barre du bas sur mobile
    $wa = setting('show_whatsapp_button') === '1' ? whatsapp_link(setting('whatsapp_message')) : null;
    // Barre d'onglets du bas (mobile) : une icône + un mot, toujours visible, à la place du menu ☰
    $tabs = array_filter([
        ['url' => route('home'), 'label' => __('Accueil'), 'icon' => 'home', 'on' => request()->routeIs('home')],
        ['url' => route('products'), 'label' => __('Boutique'), 'icon' => 'store', 'on' => request()->routeIs('products', 'product')],
        $cartOn ? ['url' => route('cart'), 'label' => __('Panier'), 'icon' => 'shopping-bag', 'on' => request()->routeIs('cart', 'checkout*'), 'cart' => true] : null,
        $wa ? ['url' => $wa, 'label' => __('WhatsApp'), 'icon' => 'whatsapp', 'on' => false, 'wa' => true] : null,
        ['url' => route('contact'), 'label' => __('Contact'), 'icon' => 'phone', 'on' => request()->routeIs('contact')],
    ]);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $metaDescription ?? setting('meta_description') }}">
    <meta name="theme-color" content="{{ setting('primary_color', '#2f5d50') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $metaDescription ?? setting('meta_description') }}">
    @if($ogImage = ($ogImage ?? null) ?: setting('hero_image'))<meta property="og:image" content="{{ photo($ogImage) }}">@endif
    @if(setting('favicon'))<link rel="icon" href="{{ media(setting('favicon')) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Polices chargées sans bloquer l'affichage : le texte apparaît tout de suite --}}
    <link rel="preload" as="style" href="{{ $fontsUrl }}" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ $fontsUrl }}"></noscript>
    {{-- ?v= = date du fichier : le navigateur garde le CSS en cache et le recharge dès qu'il change --}}
    <link rel="stylesheet" href="{{ asset_v('css/site.css') }}">
    @if($combo)<link rel="stylesheet" href="{{ asset_v('css/combo.css') }}">@endif
    @stack('head')
    @if(count($locales) > 1)
        @foreach($locales as $l)<link rel="alternate" hreflang="{{ $l }}" href="{{ request()->fullUrlWithQuery(['lang' => $l]) }}">
        @endforeach
    @endif
    <style>
        :root{
            --primary: {{ setting('primary_color', '#2f5d50') }};
            --dark: {{ setting('dark_color', '#1b2430') }};
            --bg: {{ setting('background_color', '#ffffff') }};
            --radius: {{ $radius }}px;
            --radius-btn: {{ $radius >= 14 ? '999px' : $radius.'px' }};
            --font-body: '{{ $bodyFont }}', system-ui, sans-serif;
            --font-head: '{{ $headFont }}', {{ $rtl ? 'system-ui, sans-serif' : 'Georgia, serif' }};
            --cols: {{ (int) setting('products_per_row', 4) }};
        }
    </style>
</head>
<body>
@php
    // Bandeau du haut (Paramètres → Bandeau du haut)
    $tbInfos = collect([1, 2, 3])->map(fn ($i) => ['icon' => setting("topbar_info_{$i}_icon", ['shield-check', 'refresh', 'truck'][$i - 1]), 'text' => setting("topbar_info_{$i}")])
        ->filter(fn ($x) => filled($x['text']) && isset(\App\Support\Icons::PATHS[$x['icon']]));
    $tbLink = trim((string) setting('topbar_link'));
    $tbLink = preg_match('~^(/(?!/)|https?://)~i', $tbLink) ? $tbLink : null; // seulement /page ou http(s)://
    $tbExternal = $tbLink && preg_match('~^https?://~i', $tbLink) && parse_url($tbLink, PHP_URL_HOST) !== request()->getHost();
    $tbStyle = in_array(setting('topbar_style'), ['soft', 'primary', 'dark', 'custom'], true) ? setting('topbar_style') : 'soft';
@endphp
@if(setting('show_announcement') === '1' && (setting('announcement_text') || $tbInfos->isNotEmpty()))
    <div class="topbar topbar--{{ $tbStyle }}" @if($tbStyle === 'custom') style="--tb-bg: {{ setting('topbar_bg', '#1b2430') }}; --tb-color: {{ setting('topbar_color', '#ffffff') }}" @endif>
        <div class="container topbar__in">
            @if(setting('announcement_text'))
                @if($tbLink)
                    <a href="{{ $tbLink }}" class="topbar__msg topbar__msg--link" @if($tbExternal) target="_blank" rel="noopener" @endif>
                        @if(setting('topbar_dot', '1') === '1')<span class="dot" aria-hidden="true"></span>@endif<span>{{ setting('announcement_text') }}</span>{{ icon('arrow-right', 14, 'topbar__arrow') }}
                    </a>
                @else
                    <p class="topbar__msg">@if(setting('topbar_dot', '1') === '1')<span class="dot" aria-hidden="true"></span>@endif{{ setting('announcement_text') }}</p>
                @endif
            @endif
            @if($tbInfos->isNotEmpty())
                <ul class="topbar__info">
                    @foreach($tbInfos as $info)<li>{{ icon($info['icon'], 15) }}{{ $info['text'] }}</li>@endforeach
                </ul>
            @endif
        </div>
    </div>
@endif

<header class="header">
    <div class="container header__in">
        @include('partials.brand')

        {{-- Menu du haut : ordinateur uniquement (sur mobile, c'est la barre d'onglets du bas) --}}
        <nav class="nav" aria-label="{{ __('Menu') }}">
            @foreach($nav as $item)
                <a href="{{ $item['url'] }}" @class(['nav__link', 'on' => $item['on']]) @if($item['on']) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="header__actions">
            @include('partials.lang-switch', ['class' => 'lang--header'])
            @if($phone)
                <a href="tel:{{ $tel }}" class="phone-pill"><span class="phone-pill__ico">{{ icon('phone', 15) }}</span><bdi dir="ltr">{{ $phone }}</bdi></a>
            @endif
            @if($cartOn)
                <a href="{{ route('cart') }}" @class(['icon-btn', 'cart-btn', 'on' => request()->routeIs('cart', 'checkout*')]) aria-label="{{ __('Mon panier') }}" title="{{ __('Mon panier') }}">
                    {{ icon('shopping-bag', 20) }}
                    <span class="cart-btn__count" data-cart-count @if(! $cartCount) hidden @endif>{{ $cartCount }}</span>
                </a>
            @endif
        </div>
    </div>
</header>

@auth
    <a href="{{ route('admin.dashboard') }}" class="admin-pill" lang="fr" dir="ltr">{{ icon('pencil', 15) }} Tableau de bord</a>
@endauth

<main>
    @yield('content')
</main>

<footer class="footer">
    <div class="container footer__grid">
        <div class="footer__about">
            @include('partials.brand')
            @if(setting('footer_text'))<p>{!! nl2br(e(setting('footer_text'))) !!}</p>@endif
            @if($socials->isNotEmpty())
                <div class="socials">
                    @foreach($socials as $key => $label)
                        <a href="{{ setting($key) }}" target="_blank" rel="noopener" aria-label="{{ $label }}" title="{{ $label }}">{{ icon($key, 18) }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <div>
            <h2 class="footer__title">{{ __('Navigation') }}</h2>
            <ul class="footer__links">
                <li><a href="{{ route('home') }}">{{ __('Accueil') }}</a></li>
                <li><a href="{{ route('products') }}">{{ __('Boutique') }}</a></li>
                @if(setting('show_featured') === '1')<li><a href="{{ route('home') }}#coups-de-coeur">{{ __('Coups de cœur') }}</a></li>@endif
                @if(setting('show_features') === '1')<li><a href="{{ route('home') }}#garanties">{{ __('Livraison & garanties') }}</a></li>@endif
                @if(setting('about_page', '1') === '1')<li><a href="{{ route('about') }}">{{ __('À propos') }}</a></li>@endif
                @if(setting('show_faq', '1') === '1' && \App\Models\Faq::active()->exists())<li><a href="{{ route('contact') }}#faq">{{ __('Questions fréquentes') }}</a></li>@endif
                <li><a href="{{ route('contact') }}">{{ __('Contact') }}</a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer__title">{{ __('Contact') }}</h2>
            <ul class="footer__contact">
                @if($phone)<li>{{ icon('phone', 17) }}<a href="tel:{{ $tel }}"><bdi dir="ltr">{{ $phone }}</bdi></a></li>@endif
                @if(setting('email'))<li>{{ icon('mail', 17) }}<a href="mailto:{{ setting('email') }}"><bdi>{{ setting('email') }}</bdi></a></li>@endif
                @if(setting('address'))<li>{{ icon('map-pin', 17) }}<span>{!! nl2br(e(setting('address'))) !!}</span></li>@endif
                @if(setting('opening_hours'))<li>{{ icon('clock', 17) }}<span>{!! nl2br(e(setting('opening_hours'))) !!}</span></li>@endif
            </ul>
        </div>
    </div>
    <div class="container footer__bottom">
        <span>{{ __('© :year :shop. Tous droits réservés.', ['year' => date('Y'), 'shop' => $shop]) }}</span>
        {{-- Mention fixe (non modifiable depuis le tableau de bord) --}}
        <span class="footer__credit">{!! __('Créé par :name', ['name' => '<a href="https://massaid-safia.netlify.app/" target="_blank" rel="noopener">Massaid Safia</a>']) !!}</span>
    </div>
</footer>

{{-- Barre d'onglets du bas : mobile uniquement (masquée sur ordinateur par site.css) --}}
<nav class="tabbar" aria-label="{{ __('Menu') }}">
    @foreach($tabs as $tab)
        <a href="{{ $tab['url'] }}" @class(['tabbar__item', 'tabbar__item--wa' => $tab['wa'] ?? false, 'on' => $tab['on']])
           @if($tab['on']) aria-current="page" @endif @if($tab['wa'] ?? false) target="_blank" rel="noopener" @endif>
            <span @class(['tabbar__ico', 'tabbar__ico--cart' => $tab['cart'] ?? false])>
                {{ icon($tab['icon'], 22) }}
                @if($tab['cart'] ?? false)<span class="tabbar__count" data-cart-count @if(! $cartCount) hidden @endif>{{ $cartCount }}</span>@endif
            </span>
            <span class="tabbar__label">{{ $tab['label'] }}</span>
        </a>
    @endforeach
</nav>

@if($wa)
    <a href="{{ $wa }}" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp">{{ icon('whatsapp', 26) }}</a>
@endif

@if($cartOn)
    {{-- Fenêtre « Ajouté à votre panier » (remplie par site.js) --}}
    <div class="cart-modal" id="cart-modal" role="dialog" aria-modal="true" aria-labelledby="cart-modal-title" hidden>
        <div class="cart-modal__veil" data-modal-close></div>
        <div class="cart-modal__box" tabindex="-1">
            <button type="button" class="cart-modal__x" data-modal-close aria-label="{{ __('Fermer') }}">{{ icon('x', 20) }}</button>
            <div class="cart-modal__head">
                <span class="cart-modal__ok">{{ icon('check', 26) }}</span>
                <h2 id="cart-modal-title">{{ __('Ajouté à votre panier !') }}</h2>
                <p class="cart-modal__msg" data-m-msg hidden></p>
            </div>
            <div class="cart-modal__item">
                <span class="cart-modal__img" data-m-img></span>
                <div class="cart-modal__info">
                    <strong data-m-name></strong>
                    <small data-m-qty></small>
                    <span class="card__ship" data-m-ship hidden>{{ icon('truck', 14) }}<span></span></span>
                </div>
                <b class="cart-modal__price" data-m-price></b>
            </div>
            <div class="cart-modal__sum">
                <span>{{ icon('shopping-bag', 17) }}<span data-m-count></span></span>
                <strong data-m-subtotal></strong>
            </div>
            <div class="cart-modal__actions">
                <a href="{{ route('cart') }}" class="btn btn--lg btn--block">{{ icon('shopping-bag', 18) }}{{ __('Voir mon panier') }}</a>
                <a href="{{ route('checkout') }}" class="btn btn--lg btn--block btn--outline">{{ __('Commander maintenant') }}{{ icon('arrow-right', 17) }}</a>
                <button type="button" class="link-btn" data-modal-close>{{ __('Continuer mes achats') }}</button>
            </div>
        </div>
    </div>
@endif

{{-- Notifications (ajout au panier…) --}}
<div class="toasts" id="toasts" aria-live="polite" @if($cartOn) data-cart-url="{{ route('cart') }}" @endif
     data-label-cart="{{ __('Voir le panier') }}" data-label-error="{{ __('Une erreur est survenue.') }}" data-label-expired="{{ __('La page a expiré, rechargez-la puis réessayez.') }}">
    @if(session('cart_success'))
        <div class="toast"><span>{{ icon('check-circle', 18) }}{{ session('cart_success') }}</span>@if($cartOn && ! request()->routeIs('cart'))<a href="{{ route('cart') }}">{{ __('Voir le panier') }}</a>@endif</div>
    @endif
    @if(session('cart_error'))
        <div class="toast toast--ko"><span>{{ icon('info', 18) }}{{ session('cart_error') }}</span></div>
    @endif
</div>
<template id="toast-icon-ok">{{ icon('check-circle', 18) }}</template>
<template id="toast-icon-ko">{{ icon('info', 18) }}</template>
@if($combo)<script src="{{ asset_v('js/combo.js') }}" defer></script>@endif
<script src="{{ asset_v('js/site.js') }}" defer></script>
</body>
</html>
