{{--
    En-tête des pages intérieures.
    $icon, $badge : petite étiquette (facultatif) — $title, $accent (italique, facultatif) — $intro (facultatif)
    $image : photo de fond (facultatif, réglable dans Paramètres → Images des pages)
--}}
@php $bg = ! empty($image) ? photo($image) : null; @endphp
@if($bg)
    {{-- Photo de fond demandée dès le début du chargement --}}
    @push('head')<link rel="preload" as="image" href="{{ $bg }}" fetchpriority="high">@endpush
@endif
<section @class(['page-hero', 'page-hero--photo' => ! empty($image), 'page-hero--fade-'.setting('banner_fade', 'medium') => ! empty($image)])>
    @if($bg)
        <div class="page-hero__bg" style="background-image:url('{{ $bg }}')" aria-hidden="true"></div>
    @endif
    <div class="container page-hero__in">
        @if(! empty($badge))<span class="pill">{{ icon($icon ?? 'sparkles', 15) }}{{ $badge }}</span>@endif
        <h1>{{ $title }} @if(! empty($accent))<em class="accent">{{ $accent }}</em>@endif</h1>
        @if(! empty($intro))<p>{!! nl2br(e($intro)) !!}</p>@endif
    </div>
</section>
