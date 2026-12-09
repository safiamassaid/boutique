@extends('layouts.site', ['pageTitle' => __('Commande enregistrée')])

@section('content')
@php
    $showPrices = setting('show_prices') === '1';
    $shop = setting('shop_name', 'Ma Boutique');
    $locale = app()->getLocale();
    $date = $order->created_at->locale($locale)->isoFormat('LL');
    $time = $order->created_at->format('H:i');
    $allIncluded = $order->items->isNotEmpty() && $order->items->every(fn ($i) => $i->product?->delivery_included);
    $wa = setting('order_whatsapp') === '1' ? whatsapp_link($order->whatsappText()) : null;
    $steps = [
        ['check', __('Commande reçue'), __('Nous avons bien reçu votre commande.')],
        ['phone', __('Appel de confirmation'), __('Nous vous appelons pour valider les détails.')],
        ['package', __('Préparation et expédition'), __('Votre colis est préparé avec soin.')],
        ['banknote', __('Livraison et paiement'), __('Vous payez à la réception du colis.')],
    ];
@endphp

<section class="success">
    <div class="success__confetti" aria-hidden="true">@for($i = 0; $i < 18; $i++)<i></i>@endfor</div>
    <div class="container success__in">
        <div class="success__badge" aria-hidden="true"><span></span>{{ icon('check', 42) }}</div>
        <span class="eyebrow">{{ __('Commande n° :number', ['number' => $order->number]) }}</span>
        <h1>{{ __('Bravo et merci, :name !', ['name' => $order->customer_name]) }}</h1>
        <p class="lead">{!! nl2br(e(setting('order_success_text', __('Votre commande a bien été enregistrée.')))) !!}</p>
        <div class="success__actions">
            <button type="button" class="btn btn--lg" data-pdf="#receipt" data-pdf-name="{{ __('bon-de-commande') }}-{{ $order->number }}.pdf"
                    data-pdf-busy="{{ __('Préparation du PDF…') }}" data-pdf-fail="{{ __('Le téléchargement n\'a pas fonctionné : choisissez « Enregistrer au format PDF » dans la fenêtre d\'impression.') }}">
                {{ icon('download', 19) }}<span>{{ __('Télécharger le bon de commande (PDF)') }}</span>
            </button>
            @if($wa)
                <a href="{{ $wa }}" class="btn btn--lg btn--outline" target="_blank" rel="noopener">{{ icon('whatsapp', 19) }}{{ __('Envoyer aussi ma commande sur WhatsApp') }}</a>
            @endif
        </div>
    </div>
</section>

<section class="container section section--tight success__body">
    <ol class="steps">
        @foreach($steps as $i => [$ico, $title, $text])
            <li @class(['steps__item', 'is-done' => $i === 0, 'is-next' => $i === 1])>
                <span class="steps__ico">{{ icon($ico, 20) }}</span>
                <strong>{{ $title }}</strong>
                <small>{{ $text }}</small>
            </li>
        @endforeach
    </ol>

    {{-- Bon de commande : affiché ici et transformé en PDF --}}
    <article class="receipt" id="receipt">
        <header class="receipt__head">
            <div class="receipt__brand">
                @if(setting('logo'))
                    <img src="{{ thumb(setting('logo')) }}" alt="{{ $shop }}" class="receipt__logo">
                @else
                    <span class="receipt__mark">{{ mb_strtoupper(mb_substr($shop, 0, 1)) }}</span>
                @endif
                <div>
                    <strong>{{ $shop }}</strong>
                    @if(setting('tagline'))<small>{{ setting('tagline') }}</small>@endif
                </div>
            </div>
            <div class="receipt__meta">
                <h2>{{ __('Bon de commande') }}</h2>
                <p><span>{{ __('N° de commande') }}</span><strong dir="ltr">{{ $order->number }}</strong></p>
                <p><span>{{ __('Date') }}</span><strong>{{ $date }} · <bdi dir="ltr">{{ $time }}</bdi></strong></p>
            </div>
        </header>

        <div class="receipt__grid">
            <div class="receipt__box">
                <h3>{{ icon('user', 16) }}{{ __('Client') }}</h3>
                <p class="receipt__name">{{ $order->customer_name }}</p>
                <dl>
                    <dt>{{ __('Téléphone') }}</dt><dd><bdi dir="ltr">{{ $order->phone }}</bdi></dd>
                    @if($order->national_id)<dt>{{ __('N° d\'identité') }}</dt><dd><bdi dir="ltr">{{ trim(chunk_split($order->national_id, 6, ' ')) }}</bdi></dd>@endif
                    @if($order->email)<dt>{{ __('E-mail') }}</dt><dd><bdi>{{ $order->email }}</bdi></dd>@endif
                </dl>
            </div>
            <div class="receipt__box">
                <h3>{{ icon($order->is_office ? 'store' : 'map-pin', 16) }}{{ $order->delivery_mode_label }}</h3>
                <p class="receipt__name">{{ $order->city }}@if($order->daira) · {{ $order->daira }}@endif</p>
                @if($order->is_office)
                    <p dir="auto"><b>{{ __('Bureau de livraison') }} :</b> {{ $order->delivery_office }}</p>
                @else
                    <p dir="auto">{!! nl2br(e($order->address)) !!}</p>
                @endif
                @if($order->note)<p class="receipt__note" dir="auto"><b>{{ __('Remarque') }} :</b> {{ $order->note }}</p>@endif
            </div>
        </div>

        <table class="receipt__table">
            <thead>
                <tr>
                    <th>{{ __('Produit') }}</th>
                    <th class="num">{{ __('Qté') }}</th>
                    @if($showPrices)<th class="num">{{ __('Prix unitaire') }}</th><th class="num">{{ __('Total') }}</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->product?->tr('name') ?? $item->product_name }}</strong>
                            @if($item->product?->delivery_included)<small>{{ __('Livraison incluse') }}</small>@endif
                        </td>
                        <td class="num">{{ $item->quantity }}</td>
                        @if($showPrices)
                            <td class="num">{{ $item->unit_price !== null ? price($item->unit_price) : __('Sur demande') }}</td>
                            <td class="num"><strong>{{ $item->total !== null ? price($item->total) : '—' }}</strong></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="receipt__foot">
            <div class="receipt__pay">
                <span>{{ __('Mode de paiement') }}</span>
                <strong>{{ icon('banknote', 18) }}{{ __('Paiement à la livraison') }}</strong>
                <p>{{ __('Gardez ce bon de commande : il récapitule votre achat.') }}</p>
            </div>
            @if($showPrices)
                <dl class="receipt__totals">
                    <dt>{{ __('Sous-total') }}</dt><dd>{{ price($order->subtotal) }}</dd>
                    <dt>{{ __('Livraison') }}</dt>
                    <dd>
                        @if($order->delivery_fee === null){{ __('À confirmer') }}
                        @elseif((float) $order->delivery_fee > 0){{ price($order->delivery_fee) }}
                        @else{{ $allIncluded ? __('Incluse') : __('Offerte') }}@endif
                    </dd>
                    <dt class="receipt__total">{{ __('Total à payer') }}</dt><dd class="receipt__total">{{ price($order->total) }}</dd>
                </dl>
            @endif
        </div>

        <footer class="receipt__bottom">
            <strong>{{ __('Merci pour votre confiance !') }}</strong>
            <span>
                @if(setting('phone')){{ icon('phone', 14) }}<bdi dir="ltr">{{ setting('phone') }}</bdi>@endif
                @if(setting('email')){{ icon('mail', 14) }}<bdi>{{ setting('email') }}</bdi>@endif
                @if(request()->getHost()){{ icon('globe', 14) }}<bdi dir="ltr">{{ request()->getHost() }}</bdi>@endif
            </span>
        </footer>
    </article>

    <div class="success__more">
        <a href="{{ route('products') }}" class="btn btn--outline">{{ icon('arrow-left', 17) }}{{ __('Retour à la boutique') }}</a>
    </div>
</section>
@endsection
