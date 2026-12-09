@extends('layouts.admin')
@section('title', 'Questions fréquentes')
@section('actions')
    <a href="{{ route('contact') }}#faq" target="_blank" class="btn btn--ghost">{{ icon('eye', 16) }}<span>Voir sur le site</span></a>
@endsection

@section('content')
@php $active = $faqs->where('is_active', true)->count(); @endphp
<div class="modes">
    <div @class(['mode', 'mode--on' => setting('show_faq', '1') === '1' && $active])>
        <i>{{ icon('mail', 18) }}</i>
        <div><strong>Page Contact</strong><small>{{ setting('show_faq', '1') === '1' ? 'Questions affichées en bas de la page' : 'Désactivé' }} · <a href="{{ route('admin.settings', 'contact') }}">réglage</a></small></div>
    </div>
    <div @class(['mode', 'mode--on' => setting('about_page', '1') === '1' && setting('about_page_faq', '1') === '1' && $active])>
        <i>{{ icon('info', 18) }}</i>
        <div><strong>Page À propos</strong><small>{{ setting('about_page', '1') === '1' && setting('about_page_faq', '1') === '1' ? 'Questions affichées en bas de la page' : 'Désactivé' }} · <a href="{{ route('admin.settings', 'about') }}">réglage</a></small></div>
    </div>
</div>

<div class="product-form">
    <div class="panel">
        <div class="panel__head"><div><h2>{{ $faqs->count() }} question{{ $faqs->count() > 1 ? 's' : '' }}</h2><p>{{ $active }} affichée{{ $active > 1 ? 's' : '' }} sur le site · utilisez les flèches pour changer l'ordre</p></div></div>
        @forelse($faqs as $i => $f)
            <div @class(['qrow', 'qrow--off' => ! $f->is_active])>
                <div class="qrow__move">
                    <form method="post" action="{{ route('admin.faqs.move', [$f, 'haut']) }}">@csrf @method('PATCH')<button class="icon-btn icon-btn--sm" @disabled($i === 0) title="Monter" aria-label="Monter">{{ icon('chevron-up', 15) }}</button></form>
                    <form method="post" action="{{ route('admin.faqs.move', [$f, 'bas']) }}">@csrf @method('PATCH')<button class="icon-btn icon-btn--sm" @disabled($loop->last) title="Descendre" aria-label="Descendre">{{ icon('chevron-down', 15) }}</button></form>
                </div>
                <a href="{{ route('admin.faqs.edit', $f) }}" class="qrow__txt">
                    <strong>{{ $f->question }}</strong>
                    <small>{{ \Illuminate\Support\Str::limit((string) $f->answer, 140) }}</small>
                    <span>
                        @foreach(\App\Support\Locales::extra() as $loc)
                            <span class="tag tag--mini {{ $f->hasTranslation($loc, 'question') ? 'tag--ok' : '' }}" title="{{ \App\Support\Locales::ADMIN_NAMES[$loc] }} : {{ $f->hasTranslation($loc, 'question') ? 'traduit' : 'à traduire' }}">{{ strtoupper($loc) }}</span>
                        @endforeach
                    </span>
                </a>
                <form method="post" action="{{ route('admin.faqs.toggle', $f) }}" title="Afficher / masquer">
                    @csrf @method('PATCH')<button class="mini-switch {{ $f->is_active ? 'on' : '' }}"></button>
                </form>
                <div class="qrow__act">
                    <a href="{{ route('admin.faqs.edit', $f) }}" class="icon-btn icon-btn--sm" title="Modifier" aria-label="Modifier">{{ icon('pencil', 15) }}</a>
                    <form method="post" action="{{ route('admin.faqs.destroy', $f) }}" data-confirm="Supprimer la question « {{ $f->question }} » ?">
                        @csrf @method('DELETE')<button class="icon-btn icon-btn--sm qrow__del" title="Supprimer" aria-label="Supprimer">{{ icon('trash', 15) }}</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="empty">{{ icon('help-circle', 22) }}Aucune question pour l'instant. Ajoutez-en une avec le formulaire.</p>
        @endforelse
    </div>

    <div class="stack">
        <form method="post" action="{{ route('admin.faqs.store') }}" class="panel form">
            @csrf
            <h3 class="form__title">{{ icon('plus', 17) }} Ajouter une question</h3>
            @include('admin.faqs._form')
            <button class="btn btn--acc btn--block">{{ icon('check', 16) }}Ajouter la question</button>
        </form>
    </div>
</div>
@endsection
