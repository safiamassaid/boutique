@extends('layouts.admin')
@section('title', 'Messages')

@section('content')
<div class="panel">
    @forelse($messages as $m)
        <a href="{{ route('admin.messages.show', $m) }}" class="line {{ $m->is_read ? '' : 'line--new' }}">
            <div>
                <strong>{{ $m->name }}</strong> <span class="muted small">{{ $m->phone }} {{ $m->email }}</span>
                <small>{{ $m->subject ? $m->subject.' — ' : '' }}{{ \Illuminate\Support\Str::limit($m->body, 90) }}</small>
            </div>
            <small class="nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</small>
        </a>
    @empty
        <p class="muted pad">Aucun message reçu pour l'instant. Ils apparaîtront ici quand un visiteur utilisera le formulaire de contact.</p>
    @endforelse
</div>
{{ $messages->links('partials.pagination') }}
@endsection
