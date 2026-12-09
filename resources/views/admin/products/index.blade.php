@extends('layouts.admin')
@section('title', 'Produits')
@section('actions')<a href="{{ route('admin.products.create') }}" class="btn btn--acc">{{ icon('plus', 17) }}<span>Ajouter un produit</span></a>@endsection

@section('content')
<form class="filters" method="get">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher un produit…">
    <select name="categorie" onchange="this.form.submit()">
        <option value="">Toutes les catégories</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('categorie') == $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="stock" onchange="this.form.submit()">
        <option value="">Tous les stocks</option>
        <option value="faible" @selected(request('stock') === 'faible')>Stock faible</option>
        <option value="epuise" @selected(request('stock') === 'epuise')>Épuisés / en rupture</option>
        <option value="suivi" @selected(request('stock') === 'suivi')>Stock suivi</option>
    </select>
    <button class="btn btn--ghost">{{ icon('search', 16) }}Filtrer</button>
</form>

<div class="panel">
    @if($products->isEmpty())
        <p class="empty">{{ icon('package', 22) }}Aucun produit ici. <a href="{{ route('admin.products.create') }}">Ajoutez-en un</a>.</p>
    @else
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th></th><th>Produit</th><th>Prix</th><th>Vues</th><th>Stock disponible</th><th>Visible</th><th>Vedette</th><th>En stock</th><th></th></tr></thead>
        <tbody>
        @foreach($products as $p)
            <tr @class(['row--off' => $p->stock === 0])>
                <td class="t-img">@if($p->image)<img src="{{ thumb($p->image) }}" alt="">@else<span class="thumb-ph">{{ mb_substr($p->name, 0, 1) }}</span>@endif</td>
                <td><a href="{{ route('admin.products.edit', $p) }}"><strong>{{ $p->name }}</strong></a><small class="block muted">{{ $p->category?->name ?? 'Sans catégorie' }}
                    @foreach(\App\Support\Locales::extra() as $loc)
                        <span class="tag tag--mini {{ $p->hasTranslation($loc) ? 'tag--ok' : '' }}" title="{{ \App\Support\Locales::ADMIN_NAMES[$loc] }} : {{ $p->hasTranslation($loc) ? 'traduit' : 'à traduire' }}">{{ strtoupper($loc) }}</span>
                    @endforeach
                </small></td>
                <td class="nowrap">{{ $p->price !== null ? price($p->price) : '—' }}
                    <small class="block muted">@if($p->delivery_included)<span class="txt-ok">Livraison incluse</span>@elseif($p->delivery_fee !== null)Livraison {{ price($p->delivery_fee) }}@endif</small>
                </td>
                <td class="nowrap muted">{{ icon('eye', 14) }} {{ number_format($p->views, 0, ',', ' ') }}</td>
                <td>
                    <form method="post" action="{{ route('admin.products.stock', $p) }}" class="qstock" title="Laisser vide pour ne pas suivre le stock">
                        @csrf @method('PATCH')
                        <input type="number" name="stock" min="0" max="999999" value="{{ $p->stock }}" placeholder="∞" aria-label="Stock disponible de {{ $p->name }}">
                        <button aria-label="Enregistrer le stock">{{ icon('check', 15) }}</button>
                    </form>
                    <small class="block muted stock-note">
                        @if($p->stock === 0)<span class="txt-ko">Épuisé · masqué du site</span>
                        @elseif($p->low_stock)<span class="txt-warn">Stock faible</span>
                        @endif
                        {{ (int) $p->sold }} vendu{{ $p->sold > 1 ? 's' : '' }}
                    </small>
                </td>
                @foreach(['is_active', 'is_featured', 'in_stock'] as $flag)
                    <td>
                        <form method="post" action="{{ route('admin.products.toggle', [$p, $flag]) }}">
                            @csrf @method('PATCH')
                            <button class="mini-switch {{ $p->$flag ? 'on' : '' }}" title="Cliquer pour changer"></button>
                        </form>
                    </td>
                @endforeach
                <td class="t-actions">
                    <a href="{{ route('product', $p->slug) }}" target="_blank" class="icon-btn icon-btn--sm" title="Voir sur le site">{{ icon('eye', 15) }}</a>
                    <a href="{{ route('admin.products.edit', $p) }}" class="btn btn--sm btn--ghost">{{ icon('pencil', 14) }}Modifier</a>
                    <form method="post" action="{{ route('admin.products.destroy', $p) }}" data-confirm="Supprimer « {{ $p->name }} » définitivement ?">
                        @csrf @method('DELETE')<button class="btn btn--sm btn--danger" title="Supprimer">{{ icon('trash', 14) }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>
{{ $products->links('partials.pagination') }}
@endsection
