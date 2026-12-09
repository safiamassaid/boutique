@php $shopName = setting('shop_name', 'Ma Boutique'); @endphp
<a href="{{ route('home') }}" class="brand" @if(setting('logo')) aria-label="{{ $shopName }}" @endif>
    @if(setting('logo'))
        <img src="{{ thumb(setting('logo')) }}" alt="{{ $shopName }}">
    @else
        <span class="brand__mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($shopName, 0, 1)) }}</span>
        <span class="brand__text">
            <strong>{{ $shopName }}</strong>
            @if(setting('brand_subtitle'))<small>{{ setting('brand_subtitle') }}</small>@endif
        </span>
    @endif
</a>
