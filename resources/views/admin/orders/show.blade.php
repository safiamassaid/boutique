@extends('layouts.admin')
@section('title', 'Commande n° '.$order->number)
@section('actions')<a href="{{ route('admin.orders.index') }}" class="btn btn--ghost">{{ icon('arrow-left', 16) }}Retour</a>@endsection

@section('content')
<div class="split">
    <div>
        <section class="panel">
            <div class="panel__head">
                <h2>Articles commandés</h2>
                <span class="tag tag--{{ $order->status }}">{{ $order->status_label }}</span>
            </div>
            <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Produit</th><th class="t-num">Prix</th><th class="t-num">Qté</th><th class="t-num">Total</th></tr></thead>
                <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td>
                            @if($item->product)
                                <a href="{{ route('admin.products.edit', $item->product) }}"><strong>{{ $item->product_name }}</strong></a>
                            @else
                                <strong>{{ $item->product_name }}</strong> <small class="muted">(produit supprimé)</small>
                            @endif
                        </td>
                        <td class="t-num">{{ $item->unit_price !== null ? price($item->unit_price) : 'Sur demande' }}</td>
                        <td class="t-num">{{ $item->quantity }}</td>
                        <td class="t-num">{{ $item->total !== null ? price($item->total) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            </div>
            <dl class="totals">
                <dt>Sous-total</dt><dd>{{ price($order->subtotal) }}</dd>
                <dt>Livraison</dt><dd>{{ $order->delivery_fee === null ? 'Non indiquée sur le site' : ((float) $order->delivery_fee > 0 ? price($order->delivery_fee) : 'Offerte') }}</dd>
                <dt class="totals__big">Total</dt><dd class="totals__big">{{ price($order->total) }}</dd>
            </dl>
            @if($order->has_unpriced_items)
                <p class="muted small totals__note">Certains articles sont « prix sur demande » : ils ne sont pas comptés dans le total.</p>
            @endif
        </section>

        @if($order->note)
            <section class="panel pad">
                <h2 class="panel__title">Remarque du client</h2>
                <div class="message__body message__body--flush" dir="auto">{!! nl2br(e($order->note)) !!}</div>
            </section>
        @endif
    </div>

    <div class="stack">
        <section class="panel pad message">
            <dl class="meta">
                <dt>Reçue le</dt><dd>{{ $order->created_at->format('d/m/Y à H:i') }}</dd>
                <dt>Client</dt><dd><strong>{{ $order->customer_name }}</strong></dd>
                <dt>Téléphone</dt><dd><a href="tel:{{ preg_replace('/\s+/', '', $order->phone) }}">{{ $order->phone }}</a></dd>
                @if($order->national_id)<dt>N° identité</dt><dd class="nowrap" title="Numéro d'identification nationale">{{ trim(chunk_split($order->national_id, 6, ' ')) }}</dd>@endif
                @if($order->email)<dt>E-mail</dt><dd><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd>@endif
                <dt>Livraison</dt><dd><span @class(['tag', 'tag--shipped' => $order->is_office, 'tag--ok' => ! $order->is_office])>{{ $order->is_office ? 'Au bureau (stop desk)' : 'À domicile' }}</span></dd>
                <dt>Wilaya</dt><dd dir="auto">{{ $order->city }}</dd>
                @if($order->daira)<dt>Daïra</dt><dd dir="auto">{{ $order->daira }}</dd>@endif
                @if($order->is_office)
                    <dt>Bureau</dt><dd dir="auto">{{ $order->delivery_office }}</dd>
                @else
                    <dt>Adresse</dt><dd dir="auto">{!! nl2br(e($order->address)) !!}</dd>
                @endif
                <dt>Langue</dt><dd>{{ \App\Support\Locales::ADMIN_NAMES[$order->locale] ?? $order->locale }}</dd>
            </dl>
            <div class="row-actions">
                <a class="btn" href="tel:{{ preg_replace('/\s+/', '', $order->phone) }}">Appeler</a>
                @if($wa = customer_whatsapp_link($order->phone, __('Bonjour :name, nous avons bien reçu votre commande n° :number chez :shop.', ['name' => $order->customer_name, 'number' => $order->number, 'shop' => setting('shop_name')], $order->locale).' '))
                    <a class="btn btn--wa" href="{{ $wa }}" target="_blank" rel="noopener">WhatsApp</a>
                @endif
                @if($order->email)
                    <a class="btn btn--ghost" href="mailto:{{ $order->email }}?subject={{ rawurlencode('Votre commande n° '.$order->number.' — '.setting('shop_name')) }}">E-mail</a>
                @endif
            </div>
        </section>

        <form method="post" action="{{ route('admin.orders.status', $order) }}" class="panel form">
            @csrf @method('PATCH')
            <label class="field">
                <span>Statut de la commande</span>
                <select name="status">
                    @foreach(\App\Models\Order::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <small>« Annulée » remet les articles en stock (et les produits épuisés réapparaissent sur le site).</small>
            </label>
            <button class="btn btn--acc btn--block">Enregistrer le statut</button>
        </form>

        <form method="post" action="{{ route('admin.orders.destroy', $order) }}" data-confirm="Supprimer définitivement la commande n° {{ $order->number }} ?{{ in_array($order->status, ['new', 'confirmed']) ? ' Les articles seront remis en stock.' : '' }}">
            @csrf @method('DELETE')
            <button class="btn btn--danger btn--block">Supprimer la commande</button>
        </form>
    </div>
</div>
@endsection
