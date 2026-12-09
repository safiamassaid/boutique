@extends('layouts.site', ['pageTitle' => $current?->tr('name') ?? __('Nos produits')])

@section('content')
@include('partials.page-hero', [
    'icon' => 'store',
    'badge' => __('Catalogue'),
    'title' => $current?->tr('name') ?? __('Nos produits'),
    'intro' => $current?->tr('description'),
    'image' => $current?->image ?: setting('products_banner'),
])

<section class="container section section--tight">
    <div class="toolbar">
        <div class="chips">
            <a href="{{ route('products', request()->only('q')) }}" @class(['chip', 'on' => ! $current])>{{ __('Tous les produits') }}</a>
            @foreach($categories as $cat)
                <a href="{{ route('products', array_filter(['categorie' => $cat->slug, 'q' => request('q')])) }}" @class(['chip', 'on' => $current?->id === $cat->id])>{{ $cat->tr('name') }}</a>
            @endforeach
        </div>
        <form class="search" method="get" action="{{ route('products') }}" role="search">
            @if($current)<input type="hidden" name="categorie" value="{{ $current->slug }}">@endif
            {{ icon('search', 18, 'search__ico') }}
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Rechercher un produit…') }}" aria-label="{{ __('Rechercher un produit…') }}">
            <button class="btn btn--sm">{{ __('Rechercher') }}</button>
        </form>
    </div>

    @if($products->isEmpty())
        <div class="empty">
            <span class="empty__ico">{{ icon('search', 26) }}</span>
            <p>{{ request('q') ? __('Aucun produit trouvé pour « :q ».', ['q' => request('q')]) : __('Aucun produit trouvé.') }}</p>
            @if(request('q') || $current)<a href="{{ route('products') }}" class="btn btn--outline">{{ __('Voir tous les produits') }}</a>@endif
        </div>
    @else
        <div class="grid">
            @foreach($products as $product)
                @include('partials.product-card')
            @endforeach
        </div>
        {{ $products->links() }}
    @endif
</section>
@endsection
