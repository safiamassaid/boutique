@extends('layouts.site', ['pageTitle' => __('Mon panier')])

@section('content')
@php $showPrices = setting('show_prices') === '1'; @endphp
@include('partials.page-hero', ['icon' => 'shopping-bag', 'badge' => __('Votre sélection'), 'title' => __('Mon panier'), 'image' => setting('cart_banner')])

<section class="container section section--tight">
    @if($lines->isEmpty())
        <div class="empty">
            <span class="empty__ico">{{ icon('shopping-bag', 26) }}</span>
            <p>{{ __('Votre panier est vide pour le moment.') }}</p>
            <a href="{{ route('products') }}" class="btn">{{ __('Découvrir nos produits') }}{{ icon('arrow-right', 17) }}</a>
        </div>
    @else
        <div class="cart">
            <div class="cart__box">
                <div class="cart__lines">
                    @foreach($lines as $line)
                        @php $p = $line->product; @endphp
                        <div @class(['cart-line', 'cart-line--ko' => ! $p->available])>
                            <a href="{{ route('product', $p->slug) }}" class="cart-line__img">
                                @if($p->image)
                                    <img src="{{ thumb($p->image) }}" alt="">
                                @else
                                    <span class="ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($p->tr('name'), 0, 1)) }}</span>
                                @endif
                            </a>
                            <div class="cart-line__info">
                                @if($p->category)<span class="card__cat">{{ $p->category->tr('name') }}</span>@endif
                                <a href="{{ route('product', $p->slug) }}" class="cart-line__name">{{ $p->tr('name') }}</a>
                                @if($showPrices)
                                    <div class="cart-line__unit">{{ $p->price !== null ? price($p->price) : __('Prix sur demande') }}</div>
                                @endif
                                @if($p->delivery_included)<span class="card__ship">{{ icon('truck', 14) }}{{ __('Livraison incluse') }}</span>@endif
                                @if(! $p->available)
                                    <div class="stock stock--ko"><span class="dot" aria-hidden="true"></span>{{ __('Plus en stock : retirez cet article pour commander') }}</div>
                                @elseif($p->low_stock)
                                    <div class="stock stock--low"><span class="dot" aria-hidden="true"></span>{{ __('Plus que :count en stock', ['count' => $p->stock]) }}</div>
                                @endif
                            </div>
                            <form method="post" action="{{ route('cart.update', $p->id) }}" class="qty cart-line__qty">
                                @csrf @method('PATCH')
                                <button type="button" data-step="-1" aria-label="{{ __('Retirer un') }}">{{ icon('minus', 15) }}</button>
                                <input type="number" name="quantity" value="{{ $line->qty }}" min="1" max="{{ max(1, $p->max_quantity) }}" aria-label="{{ __('Quantité') }}" data-autosubmit>
                                <button type="button" data-step="1" aria-label="{{ __('Ajouter un') }}">{{ icon('plus', 15) }}</button>
                                <noscript><button class="btn btn--sm">{{ __('OK') }}</button></noscript>
                            </form>
                            @if($showPrices)
                                <div class="cart-line__total">{{ $line->total !== null ? price($line->total) : '—' }}</div>
                            @endif
                            <form method="post" action="{{ route('cart.remove', $p->id) }}" class="cart-line__rm">
                                @csrf @method('DELETE')
                                <button aria-label="{{ __('Retirer :name', ['name' => $p->tr('name')]) }}" title="{{ __('Retirer') }}">{{ icon('trash', 17) }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>
                <div class="cart__foot">
                    <a href="{{ route('products') }}" class="link-arrow">{{ icon('arrow-left', 16) }}{{ __('Continuer mes achats') }}</a>
                    <form method="post" action="{{ route('cart.clear') }}">
                        @csrf @method('DELETE')
                        <button class="link-btn">{{ __('Vider le panier') }}</button>
                    </form>
                </div>
            </div>

            <aside class="sum">
                <h2>{{ __('Récapitulatif') }}</h2>
                @include('partials.cart-summary')
                @if($summary['has_unavailable'])
                    <div class="alert alert--ko">{{ icon('info', 18) }}<span>{{ __('Retirez les articles qui ne sont plus en stock pour pouvoir commander.') }}</span></div>
                @else
                    <a href="{{ route('checkout') }}" class="btn btn--lg btn--block">{{ __('Passer la commande') }}{{ icon('arrow-right', 18) }}</a>
                @endif
                @if(setting('order_whatsapp') === '1' && ($wa = whatsapp_link(\App\Support\Cart::whatsappText($lines, $summary))))
                    <a href="{{ $wa }}" class="btn btn--lg btn--block btn--outline" target="_blank" rel="noopener">{{ icon('whatsapp', 19) }}{{ __('Commander sur WhatsApp') }}</a>
                @endif
                <ul class="trust trust--compact">
                    @if(setting('feature_3_title'))<li>{{ icon('banknote', 17) }}{{ setting('feature_3_title') }}</li>@endif
                    @if(setting('feature_2_title'))<li>{{ icon('truck', 17) }}{{ setting('feature_2_title') }}</li>@endif
                </ul>
            </aside>
        </div>
    @endif
</section>
@endsection
