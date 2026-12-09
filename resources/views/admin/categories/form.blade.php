@extends('layouts.admin')
@section('title', $category->exists ? 'Modifier la catégorie' : 'Nouvelle catégorie')
@section('actions')<a href="{{ route('admin.categories.index') }}" class="btn btn--ghost">{{ icon('arrow-left', 16) }}Retour</a>@endsection

@section('content')
<form method="post" enctype="multipart/form-data" class="panel form"
      action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if($category->exists) @method('PUT') @endif
    <label class="field"><span>Nom *</span><input type="text" name="name" value="{{ old('name', $category->name) }}" required></label>
    <label class="field"><span>Description</span><textarea name="description" rows="3">{{ old('description', $category->description) }}</textarea><small>Affichée en haut de la page de la catégorie.</small></label>
    <div class="field">
        <span>Image</span>
        <div class="img-field">
            <div class="img-prev" data-preview="image">@if($category->image)<img src="{{ thumb($category->image) }}" alt="">@else<em>Aucune image</em>@endif</div>
            <div>
                <input type="file" name="image" accept="image/*" data-preview-input="image">
                @if($category->image)<label class="check"><input type="checkbox" name="image_remove" value="1"> Supprimer l'image</label>@endif
            </div>
        </div>
    </div>
    <label class="field field--short"><span>Ordre d'affichage</span><input type="number" name="position" min="0" value="{{ old('position', $category->position ?? 0) }}"><small>Les plus petits nombres s'affichent en premier.</small></label>
    <label class="switch-row">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))><span class="switch"></span>
        <span><strong>Visible sur le site</strong></span>
    </label>
    @if(\App\Support\Locales::extra())
        <div><h3>Traductions</h3><small class="muted">Facultatif. Un champ laissé vide affiche le texte français.</small></div>
        @include('admin.partials.translations', ['model' => $category, 'fields' => [
            'name' => ['Nom', 'text'],
            'description' => ['Description', 'textarea'],
        ]])
    @endif
    <div class="form__foot"><button class="btn btn--acc">Enregistrer</button></div>
</form>
@endsection
