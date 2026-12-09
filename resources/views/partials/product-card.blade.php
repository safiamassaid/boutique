<article class="card" data-category="{{ $product->category_id }}">
    <a href="{{ route('product', $product->slug) }}" class="card__link">
        <div class="card__img">
            @if($product->image)
                <img src="{{ thumb($product->image) }}" alt="{{ $product->tr('name') }}" loading="lazy" decoding="async">
            @else
                <span class="ph" aria-hidden="true">{{ mb_strtoupper(mb_substr($product->tr('name'), 0, 1)) }}</span>
            @endif
            @if(! $product->available)
                <span class="badge badge--muted">{{ __('Rupture') }}</span>
            @elseif($product->discount && setting('show_prices') === '1')
                <span class="badge"><bdi dir="ltr">-{{ $product->discount }}%</bdi></span>
            @endif
        </div>
        <div class="card__body">
            @if($product->category)<span class="card__cat">{{ $product->category->tr('name') }}</span>@endif
            <h3 class="card__name">{{ $product->tr('name') }}</h3>
            @if(setting('show_prices') === '1' && $product->price !== null)
                <div class="price">
                    {{ price($product->price) }}
                    @if($product->discount)<s>{{ price($product->old_price) }}</s>@endif
                </div>
            @endif
            @if($product->delivery_included)<span class="card__ship">{{ icon('truck', 14) }}{{ __('Livraison incluse') }}</span>@endif
        </div>
    </a>
    @if($product->available && \App\Support\Cart::enabled())
        <form method="post" action="{{ route('cart.add') }}" class="card__cart" data-cart-add>
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button class="btn btn--outline btn--sm btn--block">{{ icon('shopping-bag', 16) }}{{ __('Ajouter au panier') }}</button>
        </form>
    @endif
</article>
