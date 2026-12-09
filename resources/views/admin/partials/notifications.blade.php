{{-- Contenu de la cloche de notifications (aussi renvoyé par /admin/notifications) --}}
@forelse($items as $n)
    <a href="{{ $n['url'] }}" class="notif__item notif__item--{{ $n['type'] }}">
        <span class="notif__ico">{{ icon($n['icon'], 16) }}</span>
        <span class="notif__txt">
            <strong>{{ $n['title'] }}</strong>
            <small>{{ $n['text'] }}</small>
            <em>{{ $n['at']->diffForHumans() }}</em>
        </span>
    </a>
@empty
    <p class="notif__empty">{{ icon('check-circle', 18) }} Tout est à jour : aucune nouvelle commande ni message non lu.</p>
@endforelse
@if($stock->isNotEmpty())
    <div class="notif__sep">Stock</div>
    @foreach($stock as $n)
        <a href="{{ $n['url'] }}" class="notif__item notif__item--{{ $n['type'] }}">
            <span class="notif__ico">{{ icon($n['icon'], 16) }}</span>
            <span class="notif__txt"><strong>{{ $n['title'] }}</strong><small>{{ $n['text'] }}</small></span>
        </a>
    @endforeach
@endif
