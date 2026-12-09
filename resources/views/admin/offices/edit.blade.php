@extends('layouts.admin')
@section('title', 'Modifier : '.$office->name)
@section('actions')<a href="{{ route('admin.offices.index') }}" class="btn btn--ghost">{{ icon('arrow-left', 16) }}Retour</a>@endsection

@section('content')
<form method="post" action="{{ route('admin.offices.update', $office) }}" class="panel form narrow">
    @csrf @method('PUT')
    @include('admin.offices._form')
    <div class="form__foot"><button class="btn btn--acc">Enregistrer</button></div>
</form>
@endsection
