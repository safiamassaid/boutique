@extends('layouts.site', ['pageTitle' => __('Contact')])

@section('content')
@php
    $wa = whatsapp_link(setting('whatsapp_message'));
    $phone = setting('phone');
    $faq = setting('show_faq', '1') === '1' ? faq_items() : [];
    $subjects = config('shop.contact_subjects', []);
    $map = map_src(setting('map_embed'));
@endphp

@include('partials.page-hero', [
    'icon' => 'message-circle',
    'badge' => __('À votre écoute'),
    'title' => setting('contact_title', __('Contactez-nous')),
    'accent' => setting('contact_title_accent'),
    'intro' => setting('contact_intro'),
    'image' => setting('contact_banner'),
])

<section class="container section contact">
    <div class="contact__side">
        @if($wa)
            <div class="info-card info-card--wa">
                <div class="info-card__head">
                    <span class="info-card__ico info-card__ico--solid">{{ icon('whatsapp', 20) }}</span>
                    <div>
                        @if(setting('whatsapp_reply_time'))<span class="eyebrow">{{ setting('whatsapp_reply_time') }}</span>@endif
                        <h2>{{ __('Discussion WhatsApp') }}</h2>
                    </div>
                </div>
                <p>{{ __('Le moyen le plus rapide pour demander des photos réelles d\'un produit ou valider votre commande directement avec un conseiller.') }}</p>
                <a href="{{ $wa }}" class="btn btn--block" target="_blank" rel="noopener">{{ __('Démarrer le chat WhatsApp') }}{{ icon('arrow-up-right', 17) }}</a>
            </div>
        @endif

        @if($phone)
            <div class="info-card">
                <div class="info-card__head">
                    <span class="info-card__ico">{{ icon('phone', 19) }}</span>
                    <div>
                        <h2>{{ __('Service client téléphonique') }}</h2>
                        @if(setting('opening_hours'))<p class="info-card__sub">{!! nl2br(e(setting('opening_hours'))) !!}</p>@endif
                    </div>
                </div>
                <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="info-card__big"><bdi dir="ltr">{{ $phone }}</bdi></a>
            </div>
        @endif

        @if(setting('shipping_text'))
            <div class="info-card">
                <div class="info-card__head">
                    <span class="info-card__ico">{{ icon('truck', 19) }}</span>
                    <div>
                        <h2>{{ __('Expédition & retours') }}</h2>
                        <p class="info-card__sub">{{ setting('shipping_text') }}</p>
                    </div>
                </div>
            </div>
        @endif

        @if(setting('address') || setting('email'))
            <div class="info-card">
                @if(setting('address'))
                    <div class="info-card__head">
                        <span class="info-card__ico">{{ icon('map-pin', 19) }}</span>
                        <div>
                            <h2>{{ __('Adresse') }}</h2>
                            <p class="info-card__sub">{!! nl2br(e(setting('address'))) !!}</p>
                        </div>
                    </div>
                @endif
                @if(setting('email'))
                    <div class="info-card__head">
                        <span class="info-card__ico">{{ icon('mail', 19) }}</span>
                        <div>
                            <h2>{{ __('E-mail') }}</h2>
                            <p class="info-card__sub"><a href="mailto:{{ setting('email') }}"><bdi>{{ setting('email') }}</bdi></a></p>
                        </div>
                    </div>
                @endif
                @if($map)
                    <div class="map"><iframe src="{{ $map }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen title="{{ __('Adresse') }}"></iframe></div>
                @endif
            </div>
        @endif
    </div>

    @if(setting('contact_form_enabled') === '1')
    <form method="post" action="{{ route('contact.send') }}" class="form-card">
        @csrf
        <div class="form-card__head">
            <h2>{{ __('Envoyez-nous un message') }}</h2>
            <p>{{ __('Remplissez ce formulaire et nous vous recontacterons dans les plus brefs délais.') }}</p>
        </div>

        @if(session('success'))<div class="alert alert--ok">{{ icon('check-circle', 18) }}<span>{{ session('success') }}</span></div>@endif
        @if($errors->any())
            <div class="alert alert--ko">{{ icon('info', 18) }}<div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
        @endif
        @if($product)
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <div class="alert">{{ icon('tag', 18) }}<span>{{ __('Demande concernant :') }} <strong>{{ $product->tr('name') }}</strong></span></div>
        @endif

        <div class="hp"><label>{{ __('Site web') }} <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <div class="fields">
            <label class="field">
                <span>{{ __('Nom & prénom') }} <b>*</b></span>
                <input type="text" name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name" placeholder="{{ __('Ex. : Amine Benali') }}">
            </label>
            <label class="field">
                <span>{{ __('Numéro de téléphone') }} <b>*</b></span>
                <input type="tel" name="phone" value="{{ old('phone') }}" required maxlength="40" autocomplete="tel" placeholder="0555 00 00 00">
            </label>
            <label class="field">
                <span>{{ __('Wilaya') }}</span>
                <span class="select">
                    <select name="city" autocomplete="address-level1">
                        <option value="">{{ __('Choisir votre wilaya') }}</option>
                        @foreach(wilayas() as $w)<option value="{{ $w }}" @selected(old('city') === $w)>{{ $w }}</option>@endforeach
                    </select>
                    {{ icon('chevron-down', 16) }}
                </span>
            </label>
            <label class="field">
                <span>{{ __('Sujet de votre demande') }}</span>
                <span class="select">
                    <select name="subject">
                        @foreach($subjects as $key => $label)
                            <option value="{{ $key }}" @selected(old('subject', 'product') === $key)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    {{ icon('chevron-down', 16) }}
                </span>
            </label>
            <label class="field field--full">
                <span>{{ __('Votre message') }} <b>*</b></span>
                <textarea name="body" rows="5" required maxlength="5000" placeholder="{{ __('Précisez le nom de l\'article, la taille souhaitée ou votre question…') }}">{{ old('body') }}</textarea>
            </label>
        </div>

        <div class="form-card__actions">
            @if(setting('whatsapp'))
                <button class="btn btn--lg" name="via" value="whatsapp">{{ icon('send', 18) }}{{ __('Envoyer via WhatsApp') }}</button>
                <button class="btn btn--lg btn--outline" name="via" value="site">{{ __('Envoyer sur le site') }}</button>
            @else
                <button class="btn btn--lg" name="via" value="site">{{ icon('send', 18) }}{{ __('Envoyer le message') }}</button>
            @endif
        </div>
    </form>
    @endif
</section>

@include('partials.faq', ['faq' => $faq])
@endsection
