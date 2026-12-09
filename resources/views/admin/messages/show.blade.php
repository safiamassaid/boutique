@extends('layouts.admin')
@section('title', 'Message de '.$message->name)
@section('actions')<a href="{{ route('admin.messages.index') }}" class="btn btn--ghost">{{ icon('arrow-left', 16) }}Retour</a>@endsection

@section('content')
<div class="panel pad message">
    <dl class="meta">
        <dt>Reçu le</dt><dd>{{ $message->created_at->format('d/m/Y à H:i') }}</dd>
        @if($message->phone)<dt>Téléphone</dt><dd><a href="tel:{{ $message->phone }}">{{ $message->phone }}</a></dd>@endif
        @if($message->email)<dt>E-mail</dt><dd><a href="mailto:{{ $message->email }}">{{ $message->email }}</a></dd>@endif
        @if($message->city)<dt>Wilaya</dt><dd dir="auto">{{ $message->city }}</dd>@endif
        @if($message->subject)<dt>Sujet</dt><dd>{{ $message->subject }}</dd>@endif
        @if($message->product)<dt>Produit</dt><dd><a href="{{ route('admin.products.edit', $message->product) }}">{{ $message->product->name }}</a></dd>@endif
    </dl>
    <div class="message__body">{!! nl2br(e($message->body)) !!}</div>
    <div class="row-actions">
        @if($message->email)<a class="btn" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: setting('shop_name'))) }}">Répondre par e-mail</a>@endif
        @if($message->phone)
            @php $num = preg_replace('/\D+/', '', $message->phone); if (str_starts_with($num, '0')) $num = '213'.substr($num, 1); @endphp
            <a class="btn btn--wa" href="https://wa.me/{{ $num }}" target="_blank" rel="noopener">Répondre sur WhatsApp</a>
        @endif
        <form method="post" action="{{ route('admin.messages.unread', $message) }}">@csrf @method('PATCH')<button class="btn btn--ghost">Marquer non lu</button></form>
        <form method="post" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Supprimer ce message ?">@csrf @method('DELETE')<button class="btn btn--danger">Supprimer</button></form>
    </div>
</div>
@endsection
