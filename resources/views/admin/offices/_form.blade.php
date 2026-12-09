{{-- Champs d'un bureau de livraison (ajout et modification) --}}
<label class="field">
    <span>Wilaya *</span>
    <select name="wilaya" required>
        <option value="">— Choisir —</option>
        @foreach(config('shop.wilayas') as $i => $name)
            <option value="{{ $i + 1 }}" @selected((int) old('wilaya', $office->wilaya) === $i + 1)>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }} - {{ $name }}</option>
        @endforeach
    </select>
</label>
<label class="field">
    <span>Nom du bureau *</span>
    <input type="text" name="name" value="{{ old('name', $office->name) }}" required maxlength="190" placeholder="Ex. Bureau Yalidine Bab Ezzouar">
</label>
<label class="field">
    <span>Adresse</span>
    <input type="text" name="address" value="{{ old('address', $office->address) }}" maxlength="500" placeholder="Rue, quartier, repère…">
</label>
<label class="field">
    <span>Téléphone du bureau</span>
    <input type="text" name="phone" value="{{ old('phone', $office->phone) }}" maxlength="40" placeholder="Facultatif">
</label>
<label class="field">
    <span>Tarif de livraison vers ce bureau ({{ setting('currency', 'DA') }})</span>
    <input type="number" name="fee" step="0.01" min="0" value="{{ old('fee', $office->fee !== null ? (float) $office->fee : '') }}"
           placeholder="{{ is_numeric(setting('office_fee')) ? 'Par défaut : '.price(setting('office_fee')) : 'Tarif « bureau » par défaut' }}">
    <small>Vide : tarif « bureau » par défaut (<a href="{{ route('admin.settings', 'delivery') }}">Paramètres → Livraison</a>).</small>
</label>
<label class="switch-row">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $office->is_active))><span class="switch"></span>
    <span><strong>Proposé aux clients</strong><small>Décochez pour le masquer sans le supprimer.</small></span>
</label>
