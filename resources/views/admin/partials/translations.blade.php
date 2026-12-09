{{--
    Champs de traduction d'un produit ou d'une catégorie.
    $model  : le modèle (avec sa colonne « translations »)
    $fields : ['champ' => ['Libellé', 'text|textarea'], …]
--}}
@use('App\Support\Locales')
@foreach(Locales::extra() as $loc)
    @php $first = array_key_first($fields); $done = filled(old("translations.$loc.$first", $model->translations[$loc][$first] ?? null)); @endphp
    <details class="tr-block" @if($done || $errors->has("translations.$loc.*")) open @endif>
        <summary>
            <b class="lang-tag">{{ strtoupper($loc) }}</b> {{ Locales::ADMIN_NAMES[$loc] }}
            @if($done)<span class="tag tag--ok">traduit</span>@else<span class="tag">à traduire</span>@endif
        </summary>
        <div class="tr-block__body">
            @foreach($fields as $field => [$label, $type])
                @php $value = old("translations.$loc.$field", $model->translations[$loc][$field] ?? ''); @endphp
                <label class="field">
                    <span>{{ $label }} ({{ Locales::ADMIN_NAMES[$loc] }})</span>
                    @if($type === 'textarea')
                        <textarea name="translations[{{ $loc }}][{{ $field }}]" rows="{{ $field === 'description' ? 6 : 3 }}" dir="{{ Locales::dir($loc) }}" @if(! empty($rich) && in_array($field, $rich, true)) data-rich @endif>{{ $value }}</textarea>
                    @else
                        <input type="text" name="translations[{{ $loc }}][{{ $field }}]" value="{{ $value }}" dir="{{ Locales::dir($loc) }}">
                    @endif
                </label>
            @endforeach
        </div>
    </details>
@endforeach
