@extends('layouts.admin')
@section('title', 'Tableau de bord')

@php
    $currency = setting('currency', 'DA');
    $amount = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $plural = ['new' => 'Nouvelles', 'confirmed' => 'Confirmées', 'shipped' => 'Expédiées', 'delivered' => 'Livrées', 'cancelled' => 'Annulées'];
    $pending = $orders->where('status', 'new');
@endphp

@section('heading')
    <div class="hello">
        <h1>Bonjour {{ auth()->user()->name }} <span aria-hidden="true">👋</span></h1>
        @if(setting('maintenance') === '1')
            <span class="live live--off"><i></i>Site en maintenance</span>
        @else
            <span class="live"><i></i>Boutique en ligne • 58 wilayas</span>
        @endif
        <p>{{ ucfirst(now()->locale('fr')->isoFormat('dddd D MMMM YYYY')) }} • Espace administration</p>
    </div>
@endsection

@section('actions')
    <a href="{{ route('admin.products.create') }}" class="btn btn--acc">{{ icon('plus', 17) }}<span>Ajouter un produit</span></a>
@endsection

@section('content')
{{-- Chiffres clés --}}
<div class="kpis">
    <a href="{{ route('admin.orders.index', ['statut' => 'new']) }}" @class(['kpi', 'kpi--hot' => $kpi['new_orders']])>
        <div class="kpi__top"><span>Commandes à traiter</span><i class="kpi__ico kpi__ico--acc">{{ icon('bell', 16) }}</i></div>
        <div class="kpi__val"><strong>{{ $kpi['new_orders'] }}</strong>
            @if($kpi['new_orders'])<span class="pill pill--acc">Action requise</span>@else<span class="pill pill--ok">À jour</span>@endif
        </div>
        <small>Nouvelles, pas encore confirmées</small>
    </a>

    <a href="{{ route('admin.orders.index') }}" class="kpi">
        <div class="kpi__top"><span>Ventes (7 jours)</span><i class="kpi__ico kpi__ico--ok">{{ icon('trending-up', 16) }}</i></div>
        <div class="kpi__val"><strong>{{ $amount($kpi['week']) }}</strong><em>{{ $currency }}</em></div>
        @if($kpi['trend'] !== null)
            <small @class(['trend', 'trend--up' => $kpi['trend'] >= 0, 'trend--down' => $kpi['trend'] < 0])>
                {{ icon($kpi['trend'] >= 0 ? 'trending-up' : 'trending-down', 14) }}{{ $kpi['trend'] >= 0 ? '+' : '' }}{{ $kpi['trend'] }} % vs sem. dernière
            </small>
        @else
            <small>{{ $kpi['week_orders'] }} commande{{ $kpi['week_orders'] > 1 ? 's' : '' }} cette semaine</small>
        @endif
        @if($kpi['goal'])
            <div class="goal" title="Objectif : {{ $amount($kpi['goal']) }} {{ $currency }}">
                <div class="goal__bar"><i style="width:{{ $kpi['goal_pct'] }}%"></i></div>
                <span>Obj. {{ \App\Support\Chart::short($kpi['goal']) }}</span>
            </div>
        @endif
    </a>

    <a href="{{ route('admin.products.index') }}" class="kpi">
        <div class="kpi__top"><span>Produits actifs</span><i class="kpi__ico kpi__ico--blue">{{ icon('package', 16) }}</i></div>
        <div class="kpi__val"><strong>{{ $kpi['visible'] }}</strong><span class="pill">en ligne</span></div>
        <small>sur {{ $kpi['products'] }} produit{{ $kpi['products'] > 1 ? 's' : '' }} · {{ $kpi['active_categories'] }} catégorie{{ $kpi['active_categories'] > 1 ? 's' : '' }}</small>
    </a>

    <a href="{{ route('admin.messages.index') }}" @class(['kpi', 'kpi--hot' => $kpi['unread']])>
        <div class="kpi__top"><span>Messages non lus</span><i class="kpi__ico kpi__ico--violet">{{ icon('mail', 16) }}</i></div>
        <div class="kpi__val"><strong>{{ $kpi['unread'] }}</strong>
            @if($kpi['unread'])<span class="pill pill--acc">à lire</span>@else<span class="pill pill--ok">à jour</span>@endif
        </div>
        <small>Formulaire de contact</small>
    </a>

    <a href="{{ route('admin.products.index', ['stock' => $kpi['sold_out'] ? 'epuise' : 'faible']) }}" @class(['kpi', 'kpi--danger' => $kpi['sold_out']])>
        <div class="kpi__top"><span>Rupture de stock</span><i @class(['kpi__ico', 'kpi__ico--ko' => $kpi['sold_out'] || $kpi['low_stock'], 'kpi__ico--ok' => ! $kpi['sold_out'] && ! $kpi['low_stock']])>{{ icon($kpi['sold_out'] || $kpi['low_stock'] ? 'alert-triangle' : 'check-circle', 16) }}</i></div>
        <div class="kpi__val"><strong>{{ $kpi['sold_out'] }}</strong>
            @if($kpi['sold_out'])<span class="pill pill--ko">À réapprovisionner</span>@elseif($kpi['low_stock'])<span class="pill pill--warn">Stock faible</span>@else<span class="pill pill--ok">Stock sain</span>@endif
        </div>
        <small>
            @if($kpi['low_stock']){{ $kpi['low_stock'] }} produit{{ $kpi['low_stock'] > 1 ? 's' : '' }} bientôt épuisé{{ $kpi['low_stock'] > 1 ? 's' : '' }}
            @elseif($kpi['sold_out'])Masqués du site en attendant
            @else Tous les produits sont disponibles @endif
        </small>
    </a>
</div>

<div class="dash">
    {{-- Chiffre d'affaires des 7 derniers jours --}}
    <section class="panel">
        <div class="panel__head">
            <div><h2>Évolution du chiffre d'affaires ({{ $currency }})</h2><p>Ventes des 7 derniers jours, commandes annulées exclues</p></div>
            <span class="badge-live"><i></i>Temps réel</span>
        </div>
        <div class="rchart">
            <div class="rchart__y" aria-hidden="true">
                @foreach($revenue['ticks'] as $i => $t)
                    <span style="top:{{ $i * 25 }}%">{{ $amount($t) }} {{ $currency }}</span>
                @endforeach
            </div>
            <div class="rchart__plot">
                <div class="rchart__grid" aria-hidden="true">@foreach($revenue['ticks'] as $t)<i></i>@endforeach</div>
                <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <defs>
                        <linearGradient id="rfill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" style="stop-color:var(--acc);stop-opacity:.28"/>
                            <stop offset="1" style="stop-color:var(--acc);stop-opacity:0"/>
                        </linearGradient>
                    </defs>
                    <path d="{{ $revenue['area'] }}" fill="url(#rfill)"/>
                    <path d="{{ $revenue['line'] }}" class="rchart__line" vector-effect="non-scaling-stroke"/>
                </svg>
                @foreach($revenue['days'] as $d)
                    <span @class(['rchart__dot', 'rchart__dot--today' => $d['today']]) style="left:{{ $d['x'] }}%;top:{{ $d['y'] }}%" tabindex="0"
                          aria-label="{{ $d['title'] }} : {{ $amount($d['total']) }} {{ $currency }}, {{ $d['count'] }} commande(s)">
                        <b class="rchart__tip">{{ $d['title'] }}<br><strong>{{ $amount($d['total']) }} {{ $currency }}</strong> · {{ $d['count'] }} cde{{ $d['count'] > 1 ? 's' : '' }}</b>
                    </span>
                @endforeach
                @if($revenue['empty'])<p class="rchart__empty">Pas encore de vente sur les 7 derniers jours.</p>@endif
            </div>
            <div class="rchart__x" aria-hidden="true">
                @foreach($revenue['days'] as $d)<span style="left:{{ $d['x'] }}%" @class(['on' => $d['today']])>{{ $d['label'] }}</span>@endforeach
            </div>
        </div>
    </section>

    {{-- Ventes par catégorie --}}
    <section class="panel">
        <div class="panel__head"><div><h2>Ventes par catégorie</h2><p>Part de chaque catégorie dans {{ $byCategory['by_amount'] ? 'le chiffre d\'affaires' : 'les articles vendus' }}</p></div></div>
        <div class="donut-wrap">
            <div class="donut">
                <svg viewBox="0 0 42 42" aria-hidden="true">
                    <circle class="donut__track" cx="21" cy="21" r="15.915" />
                    @foreach($byCategory['slices'] as $s)
                        @php $len = count($byCategory['slices']) > 1 ? max(0.01, $s['pct'] - 0.8) : 100; @endphp
                        <circle cx="21" cy="21" r="15.915" stroke="{{ $s['color'] }}" stroke-dasharray="{{ round($len, 3) }} {{ round(100 - $len, 3) }}" stroke-dashoffset="{{ round(25 - $s['offset'], 3) }}"><title>{{ $s['label'] }} : {{ round($s['pct']) }} %</title></circle>
                    @endforeach
                </svg>
                <div class="donut__center">
                    @if($byCategory['total'] > 0)
                        <strong>{{ $byCategory['by_amount'] ? \App\Support\Chart::short($byCategory['total']) : (int) $byCategory['total'] }}</strong>
                        <small>{{ $byCategory['by_amount'] ? $currency.' vendus' : 'articles' }}</small>
                    @else
                        <small>Aucune vente</small>
                    @endif
                </div>
            </div>
            @if($byCategory['slices'])
                <ul class="legend">
                    @foreach($byCategory['slices'] as $s)
                        <li><i style="background:{{ $s['color'] }}"></i><span>{{ $s['label'] }}</span><b>{{ round($s['pct']) }} %</b></li>
                    @endforeach
                </ul>
            @else
                <p class="muted small center">Le graphique se remplira avec vos premières commandes.</p>
            @endif
        </div>
    </section>

    {{-- Dernières commandes --}}
    <section class="panel" data-tabs>
        <div class="panel__head">
            <div class="panel__title-ico"><i>{{ icon('receipt', 17) }}</i><div><h2>Dernières commandes</h2><p>Confirmez en 1 clic et contactez le client sur WhatsApp</p></div></div>
            <div class="seg" role="tablist">
                <button type="button" class="on" data-tab="all">Toutes ({{ $orderCounts['all'] }})</button>
                <button type="button" data-tab="new">À traiter ({{ $orderCounts['new'] }})</button>
            </div>
        </div>
        <div class="olist">
            @forelse($orders as $o)
                @php $wa = customer_whatsapp_link($o->phone, __('Bonjour :name, nous avons bien reçu votre commande n° :number chez :shop.', ['name' => $o->customer_name, 'number' => $o->number, 'shop' => setting('shop_name')], $o->locale).' '); @endphp
                <div class="orow" data-status="{{ $o->status }}">
                    <a href="{{ route('admin.orders.show', $o) }}" class="orow__main">
                        <span class="orow__num">#{{ str_pad((string) $o->id, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="orow__txt">
                            <span class="orow__title"><strong>N° {{ $o->number }} — {{ $o->customer_name }}</strong><span class="tag tag--{{ $o->status }}">{{ $o->status_label }}</span></span>
                            <small dir="auto">{{ $o->city }} • {{ $o->items_summary }} • {{ $o->created_at->diffForHumans() }}</small>
                        </span>
                    </a>
                    <strong class="orow__total">{{ price($o->total) }}</strong>
                    <div class="orow__act">
                        @if($o->status === 'new')
                            <form method="post" action="{{ route('admin.orders.status', $o) }}">
                                @csrf @method('PATCH')<input type="hidden" name="status" value="confirmed">
                                <button class="btn btn--sm btn--acc">{{ icon('check', 15) }}Confirmer</button>
                            </form>
                        @endif
                        @if($wa)<a href="{{ $wa }}" class="btn btn--sm btn--wa-soft" target="_blank" rel="noopener">{{ icon('whatsapp', 15) }}WhatsApp</a>@endif
                    </div>
                </div>
            @empty
                <p class="empty">{{ icon('receipt', 22) }}Aucune commande pour l'instant. Elles apparaîtront ici dès qu'un client commandera sur le site.</p>
            @endforelse
            @if($orders->isNotEmpty())
                <p class="empty" data-tab-empty="new" @if($pending->isNotEmpty()) hidden @endif>{{ icon('check-circle', 22) }}Aucune commande à traiter : tout est confirmé.</p>
            @endif
        </div>
        <a href="{{ route('admin.orders.index') }}" class="panel__more">Voir toutes les commandes {{ icon('arrow-right', 15) }}</a>
    </section>

    {{-- Statut des commandes --}}
    <section class="panel">
        <div class="panel__head"><div><h2>Statut des commandes</h2><p>Suivi du traitement, de la réception à la livraison</p></div></div>
        <div class="sbars">
            @foreach($statuses as $s)
                <a href="{{ route('admin.orders.index', ['statut' => $s['key']]) }}" class="sbar" title="{{ $s['count'] }} commande(s) {{ mb_strtolower($s['label']) }}">
                    <b>{{ $s['count'] }}</b>
                    <span class="sbar__track"><i class="sbar__fill sbar__fill--{{ $s['key'] }}" style="height:{{ max($s['count'] ? 4 : 0, $s['pct']) }}%"></i></span>
                    <small>{{ $plural[$s['key']] ?? $s['label'] }}</small>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Catalogue & stock --}}
    <section class="panel" data-chips>
        <div class="panel__head">
            <div class="panel__title-ico"><i>{{ icon('package', 17) }}</i><div><h2>Catalogue & gestion du stock</h2><p>Modifiez le stock disponible directement ici (vide = non suivi)</p></div></div>
            <div class="chips">
                <button type="button" class="on" data-chip="all">Toutes ({{ $catalogue->count() }})</button>
                @foreach($categories as $c)
                    @php $n = $catalogue->where('category_id', $c->id)->count(); @endphp
                    @if($n)<button type="button" data-chip="{{ $c->id }}">{{ $c->name }}</button>@endif
                @endforeach
            </div>
        </div>
        <div class="plist">
            @forelse($catalogue as $p)
                @php
                    $state = match (true) {
                        ! $p->in_stock => ['ko', 'Rupture'],
                        $p->stock === 0 => ['ko', 'Épuisé · masqué'],
                        $p->low_stock => ['warn', 'Stock faible'],
                        default => ['ok', 'En stock'],
                    };
                @endphp
                <div class="prow" data-category="{{ $p->category_id ?? 0 }}">
                    <a href="{{ route('admin.products.edit', $p) }}" class="prow__main">
                        @if($p->image)<img src="{{ thumb($p->image) }}" alt="" class="prow__img">@else<span class="prow__img prow__img--ph">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span>@endif
                        <span class="prow__txt"><strong>{{ $p->name }}</strong><small>{{ $p->category?->name ?? 'Sans catégorie' }}@unless($p->is_active) · <em>masqué</em>@endunless</small></span>
                    </a>
                    <span class="pill pill--{{ $state[0] }} prow__state"><i></i>{{ $state[1] }}</span>
                    <form method="post" action="{{ route('admin.products.stock', $p) }}" class="qstock" title="Stock disponible">
                        @csrf @method('PATCH')
                        <input type="number" name="stock" min="0" max="999999" value="{{ $p->stock }}" placeholder="∞" aria-label="Stock disponible de {{ $p->name }}">
                        <button aria-label="Enregistrer le stock">{{ icon('check', 15) }}</button>
                    </form>
                    <strong class="prow__price">{{ $p->price !== null ? price($p->price) : '—' }}</strong>
                    <a href="{{ route('admin.products.edit', $p) }}" class="icon-btn icon-btn--sm" title="Modifier" aria-label="Modifier {{ $p->name }}">{{ icon('pencil', 15) }}</a>
                </div>
            @empty
                <p class="empty">{{ icon('package', 22) }}Aucun produit. <a href="{{ route('admin.products.create') }}">Ajoutez le premier</a>.</p>
            @endforelse
        </div>
        <a href="{{ route('admin.products.index') }}" class="panel__more">Gérer les {{ $productCount }} produits {{ icon('arrow-right', 15) }}</a>
    </section>

    <div class="col">
        {{-- Actions rapides --}}
        <section class="panel">
            <div class="panel__head"><div><h2>Actions rapides</h2></div></div>
            <div class="quick">
                <a href="{{ route('admin.products.create') }}"><i class="q--acc">{{ icon('plus', 18) }}</i><strong>Ajouter un article</strong><small>Nouveau produit</small></a>
                <a href="{{ route('admin.orders.export') }}"><i class="q--ok">{{ icon('download', 18) }}</i><strong>Exporter CSV</strong><small>Rapport des commandes</small></a>
                <a href="{{ route('admin.categories.create') }}"><i class="q--blue">{{ icon('folder-plus', 18) }}</i><strong>Nouvelle catégorie</strong><small>Organiser le catalogue</small></a>
                <a href="{{ route('admin.settings', 'home') }}"><i class="q--violet">{{ icon('palette', 18) }}</i><strong>Personnaliser</strong><small>Textes, images, couleurs</small></a>
            </div>
        </section>

        {{-- Derniers messages --}}
        <section class="panel">
            <div class="panel__head"><div><h2>Derniers messages</h2></div><a href="{{ route('admin.messages.index') }}" class="link-sm">Tout voir</a></div>
            @forelse($messages as $m)
                <a href="{{ route('admin.messages.show', $m) }}" @class(['mrow', 'mrow--new' => ! $m->is_read])>
                    <span class="mrow__av">{{ mb_strtoupper(mb_substr($m->name, 0, 1)) }}</span>
                    <span class="mrow__txt"><strong>{{ $m->name }}</strong><small dir="auto">{{ \Illuminate\Support\Str::limit($m->body, 60) }}</small></span>
                    <em>{{ $m->created_at->diffForHumans(['short' => true]) }}</em>
                </a>
            @empty
                <p class="empty empty--sm">{{ icon('mail', 20) }}Aucun message pour l'instant.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
