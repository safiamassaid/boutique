<?php

namespace App\Support;

use App\Models\DeliveryOffice;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Panier du visiteur, gardé en session sous la forme [id du produit => quantité].
 * Les prix sont toujours relus en base : un changement de prix s'applique aussitôt.
 */
class Cart
{
    public const MAX_QTY = 99;

    private const KEY = 'cart';

    public static function enabled(): bool
    {
        return setting('cart_enabled', '1') === '1';
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    /** Quantité d'un produit déjà dans le panier. */
    public static function quantity(int $productId): int
    {
        return (int) (self::raw()[$productId] ?? 0);
    }

    /**
     * Ajoute un produit, sans dépasser le stock disponible.
     * Renvoie la quantité désormais dans le panier.
     */
    public static function add(Product $product, int $quantity = 1): int
    {
        $items = self::raw();
        $items[$product->id] = min($product->max_quantity, ($items[$product->id] ?? 0) + max(1, $quantity));
        self::save($items);

        return $items[$product->id];
    }

    /**
     * Change la quantité d'un article déjà dans le panier (0 = le retirer),
     * sans dépasser le stock disponible. Renvoie la quantité retenue.
     */
    public static function set(int $productId, int $quantity): int
    {
        $items = self::raw();
        if (! isset($items[$productId])) {
            return 0;
        }
        $max = Product::find($productId)?->max_quantity ?? self::MAX_QTY;
        if ($quantity < 1) {
            unset($items[$productId]);
        } else {
            $items[$productId] = max(1, min($max, $quantity));
        }
        self::save($items);

        return $items[$productId] ?? 0;
    }

    public static function remove(int $productId): void
    {
        self::set($productId, 0);
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Lignes du panier : { product, qty, total }.
     * Un produit masqué ou supprimé entre-temps est retiré du panier ;
     * un produit épuisé reste affiché (« plus en stock ») et la quantité ne dépasse jamais le stock.
     */
    public static function lines(): Collection
    {
        $items = self::raw();
        if (! $items) {
            return collect();
        }

        $products = Product::listed()->with('category')->whereIn('id', array_keys($items))->get()->keyBy('id');
        $before = $items;
        $items = array_intersect_key($items, $products->all());
        $adjusted = [];
        foreach ($items as $id => $qty) {
            $max = $products[$id]->max_quantity;
            if ($max > 0 && $qty > $max) {
                $items[$id] = $max;
                $adjusted[$id] = true;
            }
        }
        if ($items !== $before) {
            self::save($items);
        }

        return collect($items)->map(fn ($qty, $id) => (object) [
            'product' => $products[$id],
            'qty' => $qty,
            'adjusted' => isset($adjusted[$id]), // quantité réduite car le stock a baissé
            'total' => $products[$id]->price !== null ? (float) $products[$id]->price * $qty : null,
        ])->values();
    }

    /** Sous-total, livraison et total, d'après les réglages « Panier & commandes ». */
    public static function summary(Collection $lines, string $mode = 'home', ?DeliveryOffice $office = null): array
    {
        $subtotal = (float) $lines->sum(fn ($l) => $l->total ?? 0);

        // Livraison : un seul envoi par commande, au tarif le plus élevé des articles du panier.
        // Un article « livraison incluse » ne coûte rien ; si tous le sont, la livraison est offerte.
        $freeFrom = setting('free_delivery_from');
        $fees = $lines->map(fn ($l) => $l->product->shipping);
        // Retrait au bureau : tarif du bureau (les articles « livraison incluse » restent gratuits)
        if ($mode === 'office' && $office && ($officePrice = $office->price) !== null) {
            $fees = $lines->map(fn ($l) => $l->product->delivery_included ? 0.0 : $officePrice);
        }
        $known = $fees->filter(fn ($f) => $f !== null);
        $delivery = null; // null = frais non communiqués sur le site
        if ($lines->isNotEmpty() && $known->isNotEmpty()) {
            $max = (float) $known->max();
            if ($max > 0 || $known->count() === $fees->count()) {
                $delivery = $max;
            }
        }
        if ($delivery > 0 && is_numeric($freeFrom) && $subtotal >= (float) $freeFrom) {
            $delivery = 0.0;
        }

        return [
            'subtotal' => $subtotal,
            'delivery' => $delivery,
            'total' => $subtotal + ($delivery ?? 0),
            // Montant restant pour avoir la livraison offerte (null si sans objet)
            'free_delivery_missing' => ($delivery > 0 && is_numeric($freeFrom)) ? (float) $freeFrom - $subtotal : null,
            'has_unpriced' => $lines->contains(fn ($l) => $l->total === null),
            'has_unavailable' => $lines->contains(fn ($l) => ! $l->product->available),
            'delivery_included' => $lines->isNotEmpty() && $lines->every(fn ($l) => $l->product->delivery_included),
        ];
    }

    /** Message à afficher si le stock d'un article a baissé depuis son ajout au panier. */
    public static function adjustedMessage(Collection $lines): ?string
    {
        $line = $lines->first(fn ($l) => $l->adjusted);

        return $line ? __('Désolé, le stock de « :name » vient de changer : il en reste :count. Votre panier a été mis à jour.', [
            'name' => $line->product->tr('name'), 'count' => $line->qty,
        ]) : null;
    }

    /** Message pré-rempli pour commander le panier sur WhatsApp. */
    public static function whatsappText(Collection $lines, array $summary): string
    {
        $showPrices = setting('show_prices') === '1';
        $text = __('Bonjour, je souhaite commander :')."\n";
        foreach ($lines as $l) {
            $text .= '• '.$l->qty.' × '.$l->product->tr('name')
                .($showPrices && $l->total !== null ? ' — '.price($l->total) : '')."\n";
        }
        if ($showPrices && $summary['subtotal'] > 0) {
            $text .= __('Total : :amount', ['amount' => price($summary['total'])])
                .($summary['delivery'] === null ? ' '.__('(hors livraison)') : '')."\n";
        }

        return $text;
    }

    private static function raw(): array
    {
        return (array) session(self::KEY, []);
    }

    private static function save(array $items): void
    {
        session([self::KEY => $items]);
    }
}
