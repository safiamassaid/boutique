@extends('layouts.admin')
@section('title', $product->exists ? 'Modifier : '.$product->name : 'Nouveau produit')
@section('actions')
    @if($product->exists)<a href="{{ route('product', $product->slug) }}" target="_blank" class="btn btn--ghost">{{ icon('eye', 16) }}Voir sur le site</a>@endif
    <a href="{{ route('admin.products.index') }}" class="btn btn--ghost">{{ icon('arrow-left', 16) }}Retour</a>
@endsection

@section('content')
<form method="post" enctype="multipart/form-data" class="product-form"
      action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}">
    @csrf @if($product->exists) @method('PUT') @endif

    <div class="col">
    <div class="panel form">
        <label class="field"><span>Nom du produit *</span><input type="text" name="name" value="{{ old('name', $product->name) }}" required></label>
        <label class="field"><span>Résumé</span><input type="text" name="short_description" maxlength="500" value="{{ old('short_description', $product->short_description) }}"><small>Une phrase affichée sous le prix.</small></label>
        <div class="field">
            <span>Description détaillée</span>
            <textarea name="description" rows="8" data-rich data-placeholder="Matière, tailles, conseils d'entretien…">{{ old('description', $product->description) }}</textarea>
            <small>Sélectionnez un mot puis cliquez sur <b>G</b> (gras), <i>I</i> (italique) ou sur les listes.</small>
        </div>

        <div class="field">
            <span>Image principale</span>
            <div class="img-field">
                <div class="img-prev" data-preview="image">@if($product->image)<img src="{{ thumb($product->image) }}" alt="">@else<em>Aucune image</em>@endif</div>
                <div>
                    <input type="file" name="image" accept="image/*" data-preview-input="image">
                    @if($product->image)<label class="check"><input type="checkbox" name="image_remove" value="1"> Supprimer l'image</label>@endif
                </div>
            </div>
        </div>

        <div class="field">
            <span>Galerie (photos supplémentaires)</span>
            @if($product->gallery)
                <div class="gallery">
                    @foreach($product->gallery as $img)
                        <label class="gallery__item">
                            <img src="{{ thumb($img) }}" alt="">
                            <span><input type="checkbox" name="gallery_remove[]" value="{{ $img }}"> Retirer</span>
                        </label>
                    @endforeach
                </div>
            @endif
            <input type="file" name="gallery_new[]" accept="image/*" multiple>
            <small>Vous pouvez sélectionner plusieurs photos à la fois (5 Mo max chacune).</small>
        </div>
    </div>

    @if(\App\Support\Locales::extra())
        <div class="panel form">
            <div><h3>Traductions</h3><small class="muted">Facultatif. Un champ laissé vide affiche le texte français.</small></div>
            @include('admin.partials.translations', ['model' => $product, 'rich' => ['description'], 'fields' => [
                'name' => ['Nom du produit', 'text'],
                'short_description' => ['Résumé', 'text'],
                'description' => ['Description détaillée', 'textarea'],
            ]])
        </div>
    @endif
    </div>

    <div class="stack">
        <div class="panel form">
            <label class="field"><span>Prix ({{ setting('currency', 'DA') }})</span><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price !== null ? (float) $product->price : '') }}"><small>Laisser vide pour « prix sur demande ».</small></label>
            <label class="field"><span>Ancien prix (promo)</span><input type="number" step="0.01" min="0" name="old_price" value="{{ old('old_price', $product->old_price !== null ? (float) $product->old_price : '') }}"><small>Affiché barré, avec le % de réduction.</small></label>
            <label class="field"><span>Catégorie</span>
                <select name="category_id">
                    <option value="">— Sans catégorie —</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
                </select>
                @if($categories->isEmpty())<small><a href="{{ route('admin.categories.create') }}">Créer une catégorie</a></small>@endif
            </label>
            <label class="field"><span>Ordre d'affichage</span><input type="number" min="0" name="position" value="{{ old('position', $product->position ?? 0) }}"></label>
        </div>
        <div class="panel form">
            <h3 class="form__title">{{ icon('truck', 17) }} Livraison</h3>
            <label class="switch-row">
                <input type="checkbox" name="delivery_included" value="1" @checked(old('delivery_included', $product->delivery_included))><span class="switch"></span>
                <span><strong>Livraison incluse dans le prix</strong><small>Le client ne paie pas de livraison pour ce produit ; « Livraison incluse » est affiché sur le site.</small></span>
            </label>
            <label class="field">
                <span>Frais de livraison de ce produit ({{ setting('currency', 'DA') }})</span>
                <input type="number" step="0.01" min="0" name="delivery_fee" value="{{ old('delivery_fee', $product->delivery_fee !== null ? (float) $product->delivery_fee : '') }}"
                       placeholder="{{ is_numeric(setting('delivery_fee')) ? 'Par défaut : '.price(setting('delivery_fee')) : 'Frais généraux' }}">
                <small>Vide : frais généraux (<a href="{{ route('admin.settings', 'orders') }}">Panier & commandes</a>). Plusieurs produits dans une commande : un seul envoi, au tarif le plus élevé.</small>
            </label>
        </div>
        <div class="panel form">
            <label class="field">
                <span>Stock disponible</span>
                <input type="number" min="0" max="999999" step="1" name="stock" value="{{ old('stock', $product->stock) }}" placeholder="Non suivi">
                <small>Ex. 4 : chaque commande retire les articles commandés. <strong>À 0, le produit n'est plus affiché sur le site.</strong> Laisser vide pour ne pas suivre le stock.</small>
            </label>
            @if($product->exists)
                <div class="stock-info">
                    @if($product->stock === null)
                        <span class="pill"><i></i>Stock non suivi</span>
                    @elseif($product->stock === 0)
                        <span class="pill pill--ko"><i></i>Épuisé · masqué du site</span>
                    @elseif($product->low_stock)
                        <span class="pill pill--warn"><i></i>Stock faible : {{ $product->stock }}</span>
                    @else
                        <span class="pill pill--ok"><i></i>{{ $product->stock }} disponible{{ $product->stock > 1 ? 's' : '' }}</span>
                    @endif
                    <small>{{ $sold ?? 0 }} vendu{{ ($sold ?? 0) > 1 ? 's' : '' }} au total (hors commandes annulées)</small>
                </div>
            @endif
            <label class="field">
                <span>{{ icon('eye', 15) }} Nombre de vues</span>
                <input type="number" min="0" step="1" name="views" value="{{ old('views', $product->views ?? 20) }}">
                <small>Affiché sur la fiche produit (commence à 20) ; augmente tout seul à chaque visiteur.</small>
            </label>
        </div>
        <div class="panel form">
            @foreach(['is_active' => ['Visible sur le site', 'Décochez pour masquer sans supprimer.'], 'is_featured' => ['Produit vedette', 'Affiché sur la page d\'accueil.'], 'in_stock' => ['En stock', 'Décoché : badge « Rupture », le produit reste visible mais ne peut pas être commandé.']] as $flag => [$lbl, $help])
                <label class="switch-row">
                    <input type="checkbox" name="{{ $flag }}" value="1" @checked(old($flag, $product->$flag))><span class="switch"></span>
                    <span><strong>{{ $lbl }}</strong><small>{{ $help }}</small></span>
                </label>
            @endforeach
        </div>
        <button class="btn btn--acc btn--block btn--lg">Enregistrer le produit</button>
    </div>
</form>
@endsection
