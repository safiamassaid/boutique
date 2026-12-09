<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Locales::dir() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ setting('shop_name') }} — {{ __('Bientôt de retour') }}</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:system-ui,Tahoma,sans-serif;background:{{ setting('background_color', '#faf7f2') }};color:{{ setting('dark_color', '#1f1a17') }};text-align:center;padding:24px}
        h1{font-size:2rem;margin:0 0 .5rem} p{opacity:.7} a{color:{{ setting('primary_color', '#b45309') }}}
        img{max-height:80px;margin-bottom:1.5rem}
    </style>
</head>
<body>
<div>
    @if(setting('logo'))<img src="{{ thumb(setting('logo')) }}" alt="">@endif
    <h1>{{ setting('shop_name') }}</h1>
    <p>{{ __('Notre site est en cours de mise à jour. Revenez très bientôt !') }}</p>
    @if(setting('phone'))<p class="phone">{{ icon('phone', 16) }} <a href="tel:{{ preg_replace('/\s+/', '', setting('phone')) }}"><bdi dir="ltr">{{ setting('phone') }}</bdi></a></p>@endif
</div>
</body>
</html>
