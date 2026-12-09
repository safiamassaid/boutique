@extends('layouts.admin')
@section('title', 'Recherche : '.$q)

@section('content')
@php $total = $orders->count() + $products->count() + $messages->count(); @endphp
<p class="muted search-sum">{{ $total }} résultat{{ $total > 1 ? 's' : '' }} pour « <strong>{{ $q }}</strong> »</p>

@if($orders->isNotEmpty())
<section class="panel">
    <div class="panel__head"><div class="panel__title-ico"><i>{{ icon('receipt', 17) }}</i><h2>Commandes ({{ $orders->count() }})</h2></div></div>
    <div class="olist">
        @foreach($orders as $o)
            <div class="orow">
                <a href="{{ route('admin.orders.show', $o) }}" class="orow__main">
                    <span class="orow__num">#{{ str_pad((string) $o->id, 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="orow__txt">
                        <span class="orow__title"><strong>N° {{ $o->number }} — {{ $o->customer_name }}</strong><span class="tag tag--{{ $o->status }}">{{ $o->status_label }}</span></span>
                        <small dir="auto">{{ $o->phone }} • {{ $o->city }} • {{ $o->items_summary }} • {{ $o->created_at->format('d/m/Y') }}</small>
                    </span>
                </a>
                <strong class="orow__total">{{ price($o->total) }}</strong>
            </div>
        @endforeach
    </div>
</section>
@endif

@if($products->isNotEmpty())
<section class="panel">
    <div class="panel__head"><div class="panel__title-ico"><i>{{ icon('package', 17) }}</i><h2>Produits ({{ $products->count() }})</h2></div></div>
    <div class="plist">
        @foreach($products as $p)
            <div class="prow">
                <a href="{{ route('admin.products.edit', $p) }}" class="prow__main">
                    @if($p->image)<img src="{{ thumb($p->image) }}" alt="" class="prow__img">@else<span class="prow__img prow__img--ph">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>@endif
                    <span class="prow__txt"><strong>{{ $p->name }}</strong><small>{{ $p->category?->name ?? 'Sans catégorie' }}</small></span>
                </a>
                <span class="muted small">{{ $p->stock === null ? 'Stock non suivi' : $p->stock.' en stock' }}</span>
                <strong class="prow__price">{{ $p->price !== null ? price($p->price) : '—' }}</strong>
                <a href="{{ route('admin.products.edit', $p) }}" class="icon-btn icon-btn--sm" title="Modifier">{{ icon('pencil', 15) }}</a>
            </div>
        @endforeach
    </div>
</section>
@endif

@if($messages->isNotEmpty())
<section class="panel">
    <div class="panel__head"><div class="panel__title-ico"><i>{{ icon('mail', 17) }}</i><h2>Messages ({{ $messages->count() }})</h2></div></div>
    @foreach($messages as $m)
        <a href="{{ route('admin.messages.show', $m) }}" @class(['mrow', 'mrow--new' => ! $m->is_read])>
            <span class="mrow__av">{{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}</span>
            <span class="mrow__txt"><strong>{{ $m->name }}</strong><small dir="auto">{{ \Illuminate\Support\Str::limit($m->body, 90) }}</small></span>
            <em>{{ $m->created_at->format('d/m/Y') }}</em>
        </a>
    @endforeach
</section>
@endif

@if($total === 0)
    <div class="panel"><p class="empty">{{ icon('search', 22) }}Aucun résultat. Essayez un numéro de commande (ex. 12), un nom de client, un téléphone ou un nom de produit.</p></div>
@endif
@endsection
