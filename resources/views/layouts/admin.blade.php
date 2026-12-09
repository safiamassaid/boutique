@php
    $alerts = \App\Support\AdminAlerts::data();
    $groups = config('shop.settings');
    $onSettings = request()->routeIs('admin.settings');
    $currentGroup = request()->route('group', 'general');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Tableau de bord') — {{ setting('shop_name') }}</title>
    @if(setting('favicon'))<link rel="icon" href="{{ media(setting('favicon')) }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset_v('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/combo.css') }}">
</head>
<body>
<aside class="side" id="side">
    <div class="side__brand">
        <span class="side__logo">{{ mb_strtoupper(mb_substr(setting('shop_name', 'B'), 0, 1)) }}</span>
        <div><strong>{{ setting('shop_name') }}</strong><small>Espace administration</small></div>
    </div>

    <nav class="side__nav" aria-label="Menu du tableau de bord">
        <div class="side__sep">Gestion</div>
        <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])><i>{{ icon('layout-dashboard', 18) }}</i> Accueil</a>
        <a href="{{ route('admin.orders.index') }}" @class(['on' => request()->routeIs('admin.orders.*')])><i>{{ icon('receipt', 18) }}</i> Commandes <b class="count" data-count-orders @if(! $alerts['new_orders']) hidden @endif>{{ $alerts['new_orders'] }}</b></a>
        <a href="{{ route('admin.products.index') }}" @class(['on' => request()->routeIs('admin.products.*')])><i>{{ icon('shopping-bag', 18) }}</i> Produits @if($alerts['stock']->isNotEmpty())<b class="count count--warn" title="Alertes de stock">{{ $alerts['stock']->count() }}</b>@endif</a>
        <a href="{{ route('admin.categories.index') }}" @class(['on' => request()->routeIs('admin.categories.*')])><i>{{ icon('folder', 18) }}</i> Catégories</a>
        <a href="{{ route('admin.offices.index') }}" @class(['on' => request()->routeIs('admin.offices.*')])><i>{{ icon('truck', 18) }}</i> Bureaux de livraison</a>
        <a href="{{ route('admin.faqs.index') }}" @class(['on' => request()->routeIs('admin.faqs.*')])><i>{{ icon('help-circle', 18) }}</i> Questions fréquentes</a>
        <a href="{{ route('admin.messages.index') }}" @class(['on' => request()->routeIs('admin.messages.*')])><i>{{ icon('mail', 18) }}</i> Messages <b class="count" data-count-messages @if(! $alerts['unread']) hidden @endif>{{ $alerts['unread'] }}</b></a>

        <details class="side__group" data-side-group @if($onSettings) open data-force-open @endif>
            <summary @class(['on' => $onSettings])><i>{{ icon('settings', 18) }}</i> Paramètres du site {{ icon('chevron-down', 16, 'side__chev') }}</summary>
            <div class="side__sub">
                @foreach($groups as $key => $g)
                    <a href="{{ route('admin.settings', $key) }}" @class(['on' => $onSettings && $currentGroup === $key])><i>{{ icon($g['icon'], 16) }}</i> {{ $g['label'] }}</a>
                @endforeach
            </div>
        </details>

        <div class="side__sep">Compte</div>
        <a href="{{ route('admin.account') }}" @class(['on' => request()->routeIs('admin.account')])><i>{{ icon('user', 18) }}</i> Mon compte</a>
        <form method="post" action="{{ route('admin.logout') }}">@csrf<button><i>{{ icon('log-out', 18) }}</i> Déconnexion</button></form>
    </nav>

    <a href="{{ route('home') }}" target="_blank" rel="noopener" class="side__visit">{{ icon('external-link', 16) }} Visiter le site</a>
</aside>

<div class="main">
    <header class="top">
        <button type="button" class="burger" data-side-toggle aria-controls="side" aria-label="Ouvrir le menu">{{ icon('menu', 20) }}</button>
        <div class="top__title">
            @hasSection('heading')
                @yield('heading')
            @else
                <h1>@yield('title', 'Tableau de bord')</h1>
            @endif
        </div>

        <form class="top__search" method="get" action="{{ route('admin.search') }}" role="search">
            {{ icon('search', 17) }}
            <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="Rechercher commande, produit…" aria-label="Rechercher">
        </form>

        <div class="top__actions">@yield('actions')</div>

        <div class="notif" data-notif data-url="{{ route('admin.notifications') }}"
             data-last-order="{{ $alerts['last_order_id'] }}" data-last-message="{{ $alerts['last_message_id'] }}" data-count="{{ $alerts['count'] }}">
            <button type="button" class="icon-btn notif__btn" data-notif-toggle aria-expanded="false" aria-label="Notifications" title="Notifications">
                {{ icon('bell', 19) }}
                <b class="notif__badge" data-notif-badge @if(! $alerts['count']) hidden @endif>{{ $alerts['count'] }}</b>
            </button>
            <div class="notif__panel" data-notif-panel hidden>
                <div class="notif__head">
                    <strong>Notifications</strong>
                    <button type="button" class="notif__push" data-push-toggle hidden>{{ icon('bell', 14) }} <span>Alertes sur cet appareil</span></button>
                </div>
                <div class="notif__list" data-notif-list>
                    @include('admin.partials.notifications', $alerts)
                </div>
                <div class="notif__foot">
                    <a href="{{ route('admin.orders.index', ['statut' => 'new']) }}">Commandes à traiter</a>
                    <a href="{{ route('admin.messages.index') }}">Messages</a>
                </div>
            </div>
        </div>

        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="visit" title="Ouvrir le site dans un nouvel onglet">
            <span class="visit__dot" aria-hidden="true"></span><span class="visit__txt">Visiter le site</span>{{ icon('arrow-up-right', 16) }}
        </a>
    </header>

    <div class="content">
        @if(session('success'))<div class="flash flash--ok">{{ icon('check-circle', 18) }}<span>{{ session('success') }}</span></div>@endif
        @if($errors->any())
            <div class="flash flash--ko">
                {{ icon('info', 18) }}
                <div>
                    <strong>Merci de corriger :</strong>
                    <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            </div>
        @endif
        @yield('content')
    </div>
</div>
<div class="veil" data-side-close></div>
<div class="toasts" id="toasts" aria-live="polite"></div>

{{-- Barre d'outils de l'éditeur de description (copiée par admin.js) --}}
<template id="rte-toolbar">
    <div class="rte__bar" role="toolbar" aria-label="Mise en forme">
        <button type="button" data-cmd="bold" title="Gras (Ctrl+B)">{{ icon('bold', 16) }}</button>
        <button type="button" data-cmd="italic" title="Italique (Ctrl+I)">{{ icon('italic', 16) }}</button>
        <button type="button" data-cmd="underline" title="Souligné (Ctrl+U)">{{ icon('underline', 16) }}</button>
        <span class="rte__sep"></span>
        <button type="button" data-cmd="heading" title="Intertitre">{{ icon('heading', 16) }}</button>
        <button type="button" data-cmd="insertUnorderedList" title="Liste à puces">{{ icon('list', 16) }}</button>
        <button type="button" data-cmd="insertOrderedList" title="Liste numérotée">{{ icon('list-ordered', 16) }}</button>
        <span class="rte__sep"></span>
        <button type="button" data-cmd="clear" title="Effacer la mise en forme">{{ icon('remove-formatting', 16) }}</button>
    </div>
</template>
<script src="{{ asset_v('js/combo.js') }}"></script>
<script src="{{ asset_v('js/admin.js') }}"></script>
</body>
</html>
