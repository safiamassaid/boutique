<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = [
        'new' => 'Nouvelle',
        'confirmed' => 'Confirmée',
        'shipped' => 'Expédiée',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];

    protected $fillable = [
        'customer_name', 'phone', 'national_id', 'email', 'city', 'daira', 'delivery_mode', 'delivery_office', 'address', 'note',
        'subtotal', 'delivery_fee', 'total', 'status', 'locale',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Numéro affiché au client et dans le tableau de bord (ex. 00012). */
    public function getNumberAttribute(): string
    {
        return str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** « 2 × Bougie parfumée + 1 autre » : résumé court pour les listes. */
    public function getItemsSummaryAttribute(): string
    {
        $first = $this->items->first();
        if (! $first) {
            return '';
        }
        $others = $this->items->count() - 1;

        return $first->quantity.'× '.$first->product_name.($others > 0 ? ' + '.$others.' autre'.($others > 1 ? 's' : '') : '');
    }

    /**
     * Stock : les articles d'une commande sont retirés du stock dès qu'elle est passée.
     * Annulée (ou supprimée avant l'envoi) : ils sont remis en stock.
     */
    public function releaseStock(): void
    {
        foreach ($this->items as $item) {
            if ($item->product_id) {
                Product::giveBackStock($item->product_id, $item->quantity);
            }
        }
    }

    /** Commande annulée puis remise en cours : les articles sont de nouveau retirés du stock. */
    public function retakeStock(): void
    {
        foreach ($this->items as $item) {
            if ($item->product_id) {
                Product::forceTakeStock($item->product_id, $item->quantity);
            }
        }
    }

    public function getHasUnpricedItemsAttribute(): bool
    {
        return $this->items->contains(fn ($i) => $i->unit_price === null);
    }

    /** Récapitulatif envoyé par le client sur WhatsApp après sa commande (dans sa langue). */
    public function whatsappText(): string
    {
        $showPrices = setting('show_prices') === '1';
        $text = __('Bonjour, je viens de passer la commande n° :number :', ['number' => $this->number])."\n";
        foreach ($this->items as $item) {
            $text .= '• '.$item->quantity.' × '.($item->product?->tr('name') ?? $item->product_name)
                .($showPrices && $item->total !== null ? ' — '.price($item->total) : '')."\n";
        }
        if ($showPrices) {
            if ($this->delivery_fee !== null) {
                $text .= __('Livraison : :amount', ['amount' => (float) $this->delivery_fee > 0 ? price($this->delivery_fee) : __('offerte')])."\n";
            }
            $text .= __('Total : :amount', ['amount' => price($this->total)])."\n";
        }

        return $text."\n".__('Nom : :name', ['name' => $this->customer_name])
            ."\n".__('Téléphone : :phone', ['phone' => $this->phone])
            ."\n".__('Adresse : :address', ['address' => $this->full_address]);
    }

    /**
     * Adresse complète, avec la virgule de la langue du visiteur (« ، » en arabe) :
     * « adresse, daïra, wilaya » ou « Bureau de livraison : … (daïra, wilaya) ».
     */
    public function getFullAddressAttribute(): string
    {
        $place = $this->daira ? __(':address, :city', ['address' => $this->daira, 'city' => $this->city]) : $this->city;
        if ($this->is_office) {
            return __('Bureau de livraison : :office', ['office' => $this->delivery_office]).' ('.$place.')';
        }

        return __(':address, :city', ['address' => $this->address, 'city' => $place]);
    }

    public function getIsOfficeAttribute(): bool
    {
        return $this->delivery_mode === 'office';
    }

    /** « À domicile » ou « Au bureau de livraison (stop desk) », dans la langue en cours. */
    public function getDeliveryModeLabelAttribute(): string
    {
        return $this->is_office ? __('Au bureau de livraison (stop desk)') : __('À domicile');
    }
}
