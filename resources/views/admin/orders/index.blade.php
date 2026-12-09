@extends('layouts.admin')
@section('title', 'Commandes')
@section('actions')
    <a href="{{ route('admin.orders.export', array_filter(['statut' => $status])) }}" class="btn btn--ghost" title="Fichier lisible avec Excel">{{ icon('download', 16) }}<span>Exporter CSV</span></a>
@endsection

@section('content')
<div class="tabs">
    <a href="{{ route('admin.orders.index') }}" @class(['on' => ! $status])>Toutes ({{ $counts->sum() }})</a>
    @foreach(\App\Models\Order::STATUSES as $key => $label)
        <a href="{{ route('admin.orders.index', ['statut' => $key]) }}" @class(['on' => $status === $key])>{{ $label }}@if($n = $counts[$key] ?? 0) ({{ $n }})@endif</a>
    @endforeach
</div>

<div class="panel">
    @if($orders->isEmpty())
        <p class="muted pad">
            @if($status)
                Aucune commande « {{ mb_strtolower(\App\Models\Order::STATUSES[$status]) }} ».
            @else
                Aucune commande pour l'instant. Elles apparaîtront ici dès qu'un client validera son panier sur le site.
                @if(setting('cart_enabled', '1') !== '1')<br>Le panier est actuellement <a href="{{ route('admin.settings', 'orders') }}">désactivé</a>.@endif
            @endif
        </p>
    @else
    <div class="table-wrap">
    <table class="table">
        <thead><tr><th>N°</th><th>Date</th><th>Client</th><th>Wilaya / ville</th><th class="t-num">Articles</th><th class="t-num">Total</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        @foreach($orders as $o)
            <tr @class(['row--new' => $o->status === 'new'])>
                <td><a href="{{ route('admin.orders.show', $o) }}"><strong>{{ $o->number }}</strong></a></td>
                <td class="nowrap">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                <td><strong dir="auto">{{ $o->customer_name }}</strong>@if($o->locale !== 'fr')<span class="tag tag--mini" title="Commande passée en {{ mb_strtolower(\App\Support\Locales::ADMIN_NAMES[$o->locale] ?? $o->locale) }}">{{ strtoupper($o->locale) }}</span>@endif<small class="block muted">{{ $o->phone }}</small></td>
                <td dir="auto">{{ $o->city }}@if($o->daira)<small class="block muted">{{ $o->daira }}</small>@endif @if($o->is_office)<span class="tag tag--shipped tag--mini" title="Retrait au bureau de livraison">Bureau</span>@endif</td>
                <td class="t-num">{{ (int) $o->items_sum_quantity }}</td>
                <td class="t-num">{{ price($o->total) }}</td>
                <td><span class="tag tag--{{ $o->status }}">{{ $o->status_label }}</span></td>
                <td class="t-actions"><a href="{{ route('admin.orders.show', $o) }}" class="btn btn--sm btn--ghost">Ouvrir</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    @endif
</div>
{{ $orders->links('partials.pagination') }}
@endsection
