@extends('layouts.admin')
@section('title', 'Bureaux de livraison')
@section('actions')
    <a href="{{ route('admin.settings', 'delivery') }}" class="btn btn--ghost">{{ icon('settings', 16) }}<span>Réglages de livraison</span></a>
@endsection

@section('content')
@php
    $officeOn = setting('delivery_office', '1') === '1';
    $homeOn = setting('delivery_home', '1') === '1';
@endphp
<div class="modes">
    <div @class(['mode', 'mode--on' => $homeOn])>
        <i>{{ icon('home', 18) }}</i>
        <div><strong>Livraison à domicile</strong><small>{{ $homeOn ? 'Proposée' : 'Désactivée' }} · {{ is_numeric(setting('delivery_fee')) ? price(setting('delivery_fee')) : 'tarif communiqué par téléphone' }} par défaut</small></div>
    </div>
    <div @class(['mode', 'mode--on' => $officeOn && $covered])>
        <i>{{ icon('store', 18) }}</i>
        <div><strong>Livraison au bureau (stop desk)</strong><small>
            @if(! $officeOn)Désactivée dans les réglages
            @elseif(! $covered)Ajoutez un bureau pour la proposer
            @else Proposée dans {{ $covered }} wilaya{{ $covered > 1 ? 's' : '' }} · {{ is_numeric(setting('office_fee')) ? price(setting('office_fee')) : 'même tarif qu\'à domicile' }} par défaut @endif
        </small></div>
    </div>
</div>

<div class="product-form">
    <div class="col">
        <form class="filters" method="get">
            <select name="wilaya" onchange="this.form.submit()">
                <option value="">Toutes les wilayas</option>
                @foreach(config('shop.wilayas') as $i => $name)
                    <option value="{{ $i + 1 }}" @selected($wilaya === $i + 1)>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }} - {{ $name }}</option>
                @endforeach
            </select>
        </form>

        <div class="panel">
            @if($offices->isEmpty())
                <p class="empty">{{ icon('map-pin', 22) }}Aucun bureau pour l'instant.<br>Ajoutez vos bureaux (Yalidine, ZR Express, Maystro…) avec le formulaire : le client pourra choisir « Au bureau » en commandant.</p>
            @else
                <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Wilaya</th><th>Bureau</th><th class="t-num">Tarif</th><th>Proposé</th><th></th></tr></thead>
                    <tbody>
                    @foreach($offices as $o)
                        <tr @class(['row--off' => ! $o->is_active])>
                            <td class="nowrap"><strong>{{ $o->wilaya_label }}</strong></td>
                            <td>
                                <a href="{{ route('admin.offices.edit', $o) }}"><strong>{{ $o->name }}</strong></a>
                                <small class="block muted">{{ $o->address }}@if($o->address && $o->phone) · @endif{{ $o->phone }}</small>
                            </td>
                            <td class="t-num">{{ $o->price !== null ? price($o->price) : '—' }}@if($o->fee === null)<small class="block muted">par défaut</small>@endif</td>
                            <td>
                                <form method="post" action="{{ route('admin.offices.toggle', $o) }}">
                                    @csrf @method('PATCH')
                                    <button class="mini-switch {{ $o->is_active ? 'on' : '' }}" title="Cliquer pour changer"></button>
                                </form>
                            </td>
                            <td class="t-actions">
                                <a href="{{ route('admin.offices.edit', $o) }}" class="btn btn--sm btn--ghost">{{ icon('pencil', 14) }}Modifier</a>
                                <form method="post" action="{{ route('admin.offices.destroy', $o) }}" data-confirm="Supprimer le bureau « {{ $o->name }} » ?">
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
    </div>

    <div class="stack">
        <form method="post" action="{{ route('admin.offices.store') }}" class="panel form">
            @csrf
            <h3 class="form__title">{{ icon('plus', 17) }} Ajouter un bureau</h3>
            @include('admin.offices._form')
            <button class="btn btn--acc btn--block">{{ icon('check', 16) }}Ajouter le bureau</button>
        </form>
    </div>
</div>
@endsection
