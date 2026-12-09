@extends('layouts.admin')
@section('title', 'Catégories')
@section('actions')<a href="{{ route('admin.categories.create') }}" class="btn btn--acc">{{ icon('plus', 17) }}<span>Nouvelle catégorie</span></a>@endsection

@section('content')
<div class="panel">
    @if($categories->isEmpty())
        <p class="muted pad">Aucune catégorie. <a href="{{ route('admin.categories.create') }}">Créez la première</a>.</p>
    @else
    <table class="table">
        <thead><tr><th></th><th>Nom</th><th>Produits</th><th>Ordre</th><th>Visible</th><th></th></tr></thead>
        <tbody>
        @foreach($categories as $c)
            <tr>
                <td class="t-img">@if($c->image)<img src="{{ thumb($c->image) }}" alt="">@else<span class="thumb-ph">{{ mb_substr($c->name, 0, 1) }}</span>@endif</td>
                <td><a href="{{ route('admin.categories.edit', $c) }}"><strong>{{ $c->name }}</strong></a></td>
                <td>{{ $c->products_count }}</td>
                <td>{{ $c->position }}</td>
                <td>{!! $c->is_active ? '<span class="tag tag--ok">Oui</span>' : '<span class="tag">Non</span>' !!}</td>
                <td class="t-actions">
                    <a href="{{ route('admin.categories.edit', $c) }}" class="btn btn--sm btn--ghost">Modifier</a>
                    <form method="post" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="Supprimer la catégorie « {{ $c->name }} » ? Ses produits seront conservés.">
                        @csrf @method('DELETE')<button class="btn btn--sm btn--danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @endif
</div>
@endsection
