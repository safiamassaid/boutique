@extends('layouts.admin')
@section('title', 'Mon compte')

@section('content')
<form method="post" action="{{ route('admin.account.update') }}" class="panel form narrow">
    @csrf @method('PUT')
    <label class="field"><span>Nom</span><input type="text" name="name" value="{{ old('name', $user->name) }}" required></label>
    <label class="field"><span>E-mail de connexion</span><input type="email" name="email" value="{{ old('email', $user->email) }}" required></label>
    <h3>Changer le mot de passe</h3>
    <p class="muted small">Laissez vide pour garder le mot de passe actuel.</p>
    <label class="field"><span>Mot de passe actuel</span><input type="password" name="current_password" autocomplete="current-password"></label>
    <label class="field"><span>Nouveau mot de passe (8 caractères min.)</span><input type="password" name="password" autocomplete="new-password"></label>
    <label class="field"><span>Confirmer le nouveau mot de passe</span><input type="password" name="password_confirmation" autocomplete="new-password"></label>
    <div class="form__foot"><button class="btn btn--acc">Enregistrer</button></div>
</form>
@endsection
