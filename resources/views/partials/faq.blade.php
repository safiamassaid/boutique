{{-- Questions fréquentes (gérées dans le tableau de bord) : $faq = faq_items() --}}
@if(! empty($faq))
<section class="section section--soft" id="faq">
    <div class="container faq">
        <div class="section-head section-head--center">
            <div>
                <span class="eyebrow">{{ __('Aide & informations') }}</span>
                <h2>{{ __('Questions fréquentes') }}</h2>
            </div>
        </div>
        @foreach($faq as $i => $item)
            <details class="faq__item" @if($i === 0) open @endif>
                <summary>
                    <span class="faq__ico">{{ icon('help-circle', 18) }}</span>
                    <span class="faq__q">{{ $item['q'] }}</span>
                    {{ icon('chevron-down', 18, 'faq__chev') }}
                </summary>
                @if($item['a'] !== '')<div class="faq__a">{!! nl2br(e($item['a'])) !!}</div>@endif
            </details>
        @endforeach
    </div>
</section>
@endif
