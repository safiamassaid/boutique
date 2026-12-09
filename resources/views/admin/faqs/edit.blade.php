@extends('layouts.admin')
@section('title', 'Modifier la question')
@section('actions')<a href="{{ route('admin.faqs.index') }}" class="btn btn--ghost">{{ icon('arrow-left', 16) }}Retour</a>@endsection

@section('content')
<form method="post" action="{{ route('admin.faqs.update', $faq) }}" class="panel form narrow">
    @csrf @method('PUT')
    @include('admin.faqs._form')
    <div class="form__foot"><button class="btn btn--acc">Enregistrer</button></div>
</form>
@endsection
