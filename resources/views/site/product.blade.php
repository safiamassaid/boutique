@extends('layouts.site', [
    'pageTitle' => $product->tr('name'),
    'metaDescription' => $product->tr('short_description'),
    'ogImage' => $product->image,
])

@section('content')
@php
    $showPrices = setting('show_prices') === '1';
    $wa = whatsapp_link(__('Bonjour, je suis intéressé(e) par : :product', ['product' => $product->tr('name')]).' — '.route('product', $product->slug));
@endphp
<section class="container section section--top">
    <nav class="crumbs" aria-label="{{ __('Fil d\'Ariane') }}">
        <a href="{{ route('home') }}">{{ __('Accueil') }}</a>{{ icon('chevron-right', 14) }}
        <a href="{{ route('products') }}">{{ __('Boutique') }}</a>
        @if($product->category){{ icon('chevron-right', 14) }}<a href="{{ route('products', ['categorie' => $product->category->slug]) }}">{{ $product->category->tr('name') }}</a>@endif
    </nav>

    <div class="pdp">
        <div class="pdp__gallery">
            <div class="pdp__main">
                @if($product->images)
                    <img id="main-img" src="{{ photo($product->images[0]) }}" alt="{{ $product->tr('name') }}" fetchpriority="high">
                @else
                    <span class="ph ph--big" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->tr('name'), 0, 1)) }}</span>
                @endif
                @if($product->discount && $showPrices && $product->available)<span class="badge"><bdi dir="ltr">-{{ $product->discount }}%</bdi></span>@endif
            </div>
            @if(count($product->images) > 1)
                <div class="thumbs">
                    @foreach($product->images as $i => $img)
                        <button type="button" @class(['on' => $i === 0]) data-gallery-src="{{ photo($img) }}" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}"><img src="{{ thumb($img) }}" alt="" decoding="async"></button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="pdp__info">
            @if($product->category)<span class="eyebrow">{{ $product->category->tr('name') }}</span>@endif
            <h1>{{ $product->tr('name') }}</h1>

            <div class="pdp__meta">
                @if($showPrices && $product->price !== null)
                    <div class="price price--big">
                        {{ price($product->price) }}
                        @if($product->discount)<s>{{ price($product->old_price) }}</s>@endif
                    </div>
                @endif
                <span @class(['stock', 'stock--ok' => $product->available && ! $product->low_stock, 'stock--low' => $product->available && $product->low_stock, 'stock--ko' => ! $product->available])>
                    <span class="dot" aria-hidden="true"></span>@if(! $product->available){{ __('Rupture de stock') }}@elseif($product->low_stock){{ __('Plus que :count en stock', ['count' => $product->stock]) }}@else{{ __('En stock') }}@endif
                </span>
                @if(setting('show_views', '1') === '1')
                    <span class="views" title="{{ __(':count vues', ['count' => $product->views]) }}">{{ icon('eye', 15) }}{{ __(':count vues', ['count' => number_format($product->views, 0, ',', "\u{202F}")]) }}</span>
                @endif
            </div>
            @if($product->delivery_included)
                <p class="ship ship--free">{{ icon('truck', 17) }}<span>{{ __('Livraison incluse') }}</span></p>
            @elseif($showPrices)
                @php
                    // Tarifs annoncés dès la fiche produit : à domicile et au bureau (stop desk)
                    $officeFrom = \App\Models\DeliveryOffice::enabled()
                        ? \App\Models\DeliveryOffice::active()->get()->map(fn ($o) => $o->price)->filter(fn ($p) => $p !== null)->min() : null;
                    $shipParts = array_filter([
                        setting('delivery_home', '1') === '1' && $product->shipping > 0 ? __('À domicile : :amount', ['amount' => price($product->shipping)]) : null,
                        $officeFrom !== null ? __('Au bureau : dès :amount', ['amount' => price($officeFrom)]) : null,
                    ]);
                @endphp
                @if($shipParts)<p class="ship">{{ icon('truck', 17) }}<span>{{ __('Livraison') }} — {{ implode(' · ', $shipParts) }}</span></p>@endif
            @endif

            @if($product->tr('short_description'))<p class="lead">{{ $product->tr('short_description') }}</p>@endif

            <div class="buy">
                @if($product->available && \App\Support\Cart::enabled())
                    <form method="post" action="{{ route('cart.add') }}" class="buy__row" data-cart-add>
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="qty qty--lg">
                            <button type="button" data-step="-1" aria-label="{{ __('Retirer un') }}">{{ icon('minus', 16) }}</button>
                            <input type="number" name="quantity" value="1" min="1" max="{{ $product->max_quantity }}" aria-label="{{ __('Quantité') }}">
                            <button type="button" data-step="1" aria-label="{{ __('Ajouter un') }}">{{ icon('plus', 16) }}</button>
                        </div>
                        <button class="btn btn--lg">{{ icon('shopping-bag', 18) }}{{ __('Ajouter au panier') }}</button>
                    </form>
                @endif
                @if($wa)
                    <a href="{{ $wa }}" @class(['btn', 'btn--lg', 'btn--block', 'btn--outline' => \App\Support\Cart::enabled() && $product->available]) target="_blank" rel="noopener">{{ icon('whatsapp', 19) }}{{ __('Commander sur WhatsApp') }}</a>
                @endif
                <div class="buy__links">
                    @if(setting('phone'))
                        <a href="tel:{{ preg_replace('/\s+/', '', setting('phone')) }}">{{ icon('phone', 16) }}{{ __('Appeler') }}</a>
                    @endif
                    @if(setting('contact_form_enabled') === '1')
                        <a href="{{ route('contact', ['produit' => $product->slug]) }}">{{ icon('message-circle', 16) }}{{ __('Demander des infos') }}</a>
                    @endif
                </div>
            </div>

            <ul class="trust">
                @if(setting('feature_2_title'))<li>{{ icon('truck', 18) }}{{ setting('feature_2_title') }}</li>@endif
                @if(setting('feature_3_title'))<li>{{ icon('banknote', 18) }}{{ setting('feature_3_title') }}</li>@endif
                @if(setting('topbar_info_2'))<li>{{ icon('refresh', 18) }}{{ setting('topbar_info_2') }}</li>@endif
            </ul>

            @if($product->tr('description'))
                <div class="desc">
                    <h2>{{ __('Description') }}</h2>
                    <div class="rich">{{ rich_text($product->tr('description')) }}</div>
                </div>
            @endif
        </div>
    </div>
</section>

@if($related->isNotEmpty())
<section class="section container">
    <div class="section-head">
        <div>
            <span class="eyebrow">{{ __('À découvrir') }}</span>
            <h2>{{ __('Vous aimerez aussi') }}</h2>
        </div>
    </div>
    <div class="grid">
        @foreach($related as $product)
            @include('partials.product-card')
        @endforeach
    </div>
</section>
@endif
@endsection
