@extends('layouts.site', ['pageTitle' => __('Commande')])

@section('content')
@php
    $showPrices = setting('show_prices') === '1';
    $nin = setting('checkout_nin', 'required');
    $daira = setting('checkout_daira', 'required');
    $mode = in_array(old('delivery_mode'), $modes, true) ? old('delivery_mode') : $modes[0];
    $officeMin = $quotes->pluck('amount')->filter(fn ($a) => $a !== null)->min();
    // Prix « bureau » à afficher avant que le client choisisse son bureau
    $officeFrom = $officeMin === null ? null : ($officeMin > 0 ? __('dès :amount', ['amount' => price($officeMin)]) : __('Offerte'));
@endphp
@include('partials.page-hero', [
    'icon' => 'shield-check',
    'badge' => __('Commande sécurisée'),
    'title' => __('Finaliser ma commande'),
    'intro' => setting('checkout_intro'),
    'image' => setting('checkout_banner'),
])

<section class="container section section--tight checkout">
    <form method="post" action="{{ route('checkout.store') }}" class="form-card" data-checkout>
        @csrf
        @if($errors->any())
            <div class="alert alert--ko">{{ icon('info', 18) }}<div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
        @endif
        <div class="hp"><label>{{ __('Site web') }} <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        {{-- 1. Mode de livraison : choisi dès le début, avec les prix --}}
        <h2 class="form-card__title"><span>{{ icon('truck', 18) }}</span>{{ __('Mode de livraison') }}</h2>
        @if(count($modes) > 1)
            <div class="mode-pick" role="radiogroup" aria-label="{{ __('Mode de livraison') }}">
                <label class="mode-card">
                    <input type="radio" name="delivery_mode" value="home" @checked($mode === 'home') data-mode>
                    <span class="mode-card__ico">{{ icon('home', 22) }}</span>
                    <span class="mode-card__txt"><strong>{{ __('À domicile') }}</strong><small>{{ __('Livré à votre porte') }}</small>
                        @if($showPrices)<b class="mode-card__price">{{ $homeQuote['delivery'] }}</b>@endif</span>
                </label>
                <label class="mode-card">
                    <input type="radio" name="delivery_mode" value="office" @checked($mode === 'office') data-mode>
                    <span class="mode-card__ico">{{ icon('store', 22) }}</span>
                    <span class="mode-card__txt"><strong>{{ __('Au bureau de livraison') }}</strong><small>{{ __('Retrait près de chez vous (stop desk)') }}</small>
                        @if($showPrices && $officeFrom)<b class="mode-card__price">{{ $officeFrom }}</b>@endif</span>
                </label>
            </div>
        @else
            <input type="hidden" name="delivery_mode" value="{{ $modes[0] }}">
            <p class="mode-one">{{ icon($modes[0] === 'home' ? 'home' : 'store', 18) }}
                <strong>{{ $modes[0] === 'home' ? __('À domicile') : __('Au bureau de livraison') }}</strong>
                @php $onlyPrice = $modes[0] === 'home' ? ($homeQuote['amount'] !== null ? $homeQuote['delivery'] : null) : $officeFrom; @endphp
                @if($showPrices && $onlyPrice)<span>— {{ $onlyPrice }}</span>@endif
            </p>
        @endif

        {{-- 2. Coordonnées --}}
        <h2 class="form-card__title"><span>{{ icon('user', 18) }}</span>{{ __('Vos coordonnées') }}</h2>
        <div class="fields">
            <label class="field field--full">
                <span>{{ __('Nom complet') }} <b>*</b></span>
                <input type="text" name="customer_name" value="{{ old('customer_name') }}" required maxlength="120" autocomplete="name">
            </label>
            <label class="field">
                <span>{{ __('Téléphone') }} <b>*</b></span>
                <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel" placeholder="0555 12 34 56">
            </label>
            <label class="field">
                <span>{{ __('E-mail') }} <small>{{ __('(facultatif)') }}</small></span>
                <input type="email" name="email" value="{{ old('email') }}" maxlength="150" autocomplete="email">
            </label>
            @if($nin !== 'hidden')
                <label class="field field--full">
                    <span>{{ __('N° d\'identification nationale (NIN)') }} @if($nin === 'required')<b>*</b>@else<small>{{ __('(facultatif)') }}</small>@endif</span>
                    <input type="text" name="national_id" value="{{ old('national_id') }}" inputmode="numeric" maxlength="26" autocomplete="off"
                           placeholder="{{ __('18 chiffres') }}" @if($nin === 'required') required @endif>
                    <small class="field__help">{{ icon('shield-check', 14) }}{{ __('18 chiffres, au dos de votre carte d\'identité biométrique.') }}</small>
                </label>
            @endif
        </div>

        {{-- 3. Wilaya, daïra, adresse ou bureau --}}
        <h2 class="form-card__title"><span>{{ icon('map-pin', 18) }}</span>{{ __('Wilaya & adresse') }}</h2>
        <div class="fields">
            <label @class(['field', 'field--full' => $daira === 'hidden'])>
                <span>{{ __('Wilaya') }} <b>*</b></span>
                <span class="select">
                    <select name="city" required autocomplete="address-level1" data-wilaya>
                        <option value="">{{ __('Choisir votre wilaya') }}</option>
                        @foreach(wilayas() as $i => $w)<option value="{{ $w }}" data-code="{{ $i + 1 }}" @selected(old('city') === $w)>{{ $w }}</option>@endforeach
                    </select>
                    {{ icon('chevron-down', 16) }}
                </span>
            </label>
            @if($daira !== 'hidden')
                <label class="field">
                    <span>{{ __('Daïra') }} @if($daira === 'required')<b data-home-only>*</b>@else<small>{{ __('(facultatif)') }}</small>@endif</span>
                    <input type="text" name="daira" value="{{ old('daira') }}" maxlength="120" autocomplete="address-level2" placeholder="{{ __('Votre daïra') }}"
                           @if($daira === 'required') data-required-home @endif>
                </label>
            @endif

            <label class="field field--full" data-home-only>
                <span>{{ __('Adresse de livraison') }} <b>*</b></span>
                <textarea name="address" rows="2" maxlength="500" autocomplete="street-address" placeholder="{{ __('Commune, quartier, rue…') }}" data-required-home>{{ old('address') }}</textarea>
            </label>

            @if($offices->isNotEmpty())
                <div class="field field--full" data-office-only hidden>
                    <span>{{ __('Bureau de livraison') }} <b>*</b></span>
                    <div class="offices">
                        @foreach($offices as $o)
                            <label class="office" data-wilaya="{{ $o->wilaya }}" data-delivery="{{ $quotes[$o->id]['delivery'] }}" data-total="{{ $quotes[$o->id]['total'] }}" data-amount="{{ $quotes[$o->id]['amount'] }}">
                                <input type="radio" name="office_id" value="{{ $o->id }}" @checked((int) old('office_id') === $o->id)>
                                <span class="office__txt"><strong>{{ $o->name }}</strong>@if($o->address || $o->phone)<small>{{ $o->address }}@if($o->address && $o->phone) · @endif<bdi dir="ltr">{{ $o->phone }}</bdi></small>@endif</span>
                                @if($showPrices)<b>{{ $quotes[$o->id]['delivery'] }}</b>@endif
                            </label>
                        @endforeach
                        <p class="offices__msg" data-offices-hint>{{ icon('info', 16) }}{{ __('Choisissez d\'abord votre wilaya pour voir les bureaux.') }}</p>
                        <p class="offices__msg offices__msg--ko" data-offices-empty hidden>{{ icon('info', 16) }}{{ __('Aucun bureau dans cette wilaya pour le moment : choisissez la livraison à domicile.') }}</p>
                    </div>
                </div>
            @endif

            <label class="field field--full">
                <span>{{ __('Remarque') }} <small>{{ __('(facultatif)') }}</small></span>
                <textarea name="note" rows="3" maxlength="2000" placeholder="{{ __('Taille, couleur, horaire de livraison préféré…') }}">{{ old('note') }}</textarea>
            </label>
        </div>
        <button class="btn btn--lg btn--block">{{ icon('check', 18) }}{{ __('Confirmer la commande') }}</button>
    </form>

    <aside class="sum" data-sum data-home-delivery="{{ $homeQuote['delivery'] }}" data-home-total="{{ $homeQuote['total'] }}"
           data-home-amount="{{ $homeQuote['amount'] }}" data-office-from="{{ $officeFrom }}">
        <h2>{{ __('Votre commande') }}</h2>
        <div class="sum__items">
            @foreach($lines as $line)
                <div class="sum__item">
                    <span><b>{{ $line->qty }} ×</b> {{ $line->product->tr('name') }}</span>
                    @if($showPrices)<span class="nowrap">{{ $line->total !== null ? price($line->total) : __('Sur demande') }}</span>@endif
                </div>
            @endforeach
        </div>
        @include('partials.cart-summary', ['live' => true])
        <a href="{{ route('cart') }}" class="link-arrow">{{ icon('arrow-left', 16) }}{{ __('Modifier le panier') }}</a>
    </aside>
</section>
@endsection
