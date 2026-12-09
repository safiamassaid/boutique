{{--
    Totaux du panier ou d'une commande : $summary = [subtotal, delivery, total, free_delivery_missing, has_unpriced]
    $live = true (page de commande) : la ligne Livraison est toujours affichée et mise à jour par site.js.
--}}
@php
    $deliveryText = $summary['delivery'] === null ? __('À confirmer')
        : ($summary['delivery'] > 0 ? price($summary['delivery']) : (($summary['delivery_included'] ?? false) ? __('Incluse') : __('Offerte')));
@endphp
@if(setting('show_prices') === '1')
    <div class="sum__rows">
        <div class="sum__row"><span>{{ __('Sous-total') }}</span><span>{{ price($summary['subtotal']) }}</span></div>
        @if($summary['delivery'] !== null || ! empty($live))
            <div class="sum__row"><span>{{ __('Livraison') }}</span><span data-sum-delivery>{{ $deliveryText }}</span></div>
        @endif
        <div class="sum__row sum__row--total"><span>{{ __('Total') }}</span><span data-sum-total>{{ price($summary['total']) }}</span></div>
    </div>
    @if(($summary['free_delivery_missing'] ?? 0) > 0)
        <div class="free-hint">{{ icon('truck', 17) }}<span>{!! __('Plus que :amount pour profiter de la livraison offerte.', ['amount' => '<strong>'.e(price($summary['free_delivery_missing'])).'</strong>']) !!}</span></div>
    @endif
    @if($summary['delivery'] === null || ! empty($live))
        <p class="sum__note" data-sum-note @if($summary['delivery'] !== null) hidden @endif>{{ __('Les frais de livraison vous sont communiqués lors de la confirmation.') }}</p>
    @endif
    @if($summary['has_unpriced'])
        <p class="sum__note">{{ __('Certains articles sont au prix sur demande : le montant exact vous sera confirmé.') }}</p>
    @endif
@else
    <p class="sum__note">{{ __('Les prix et les frais de livraison vous sont communiqués lors de la confirmation de la commande.') }}</p>
@endif
