{{-- Champs d'une question fréquente (ajout et modification) --}}
<label class="field">
    <span>Question *</span>
    <input type="text" name="question" value="{{ old('question', $faq->question) }}" required maxlength="500" placeholder="Ex. Quels sont les délais de livraison ?">
</label>
<label class="field">
    <span>Réponse</span>
    <textarea name="answer" rows="4" maxlength="5000" placeholder="Votre réponse, en quelques phrases.">{{ old('answer', $faq->answer) }}</textarea>
</label>
@if(\App\Support\Locales::extra())
    <div class="field">
        <span>Traductions <small class="muted">(facultatif : vide = texte français)</small></span>
        @include('admin.partials.translations', ['model' => $faq, 'fields' => [
            'question' => ['Question', 'text'],
            'answer' => ['Réponse', 'textarea'],
        ]])
    </div>
@endif
<label class="switch-row">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $faq->is_active))><span class="switch"></span>
    <span><strong>Affichée sur le site</strong><small>Décochez pour la masquer sans la supprimer.</small></span>
</label>
