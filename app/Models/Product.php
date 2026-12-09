<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use App\Support\Cart;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasTranslations;

    /** Champs traduisibles depuis le tableau de bord. */
    public const TRANSLATABLE = ['name', 'short_description', 'description'];

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description', 'price', 'old_price',
        'image', 'gallery', 'is_featured', 'is_active', 'in_stock', 'stock', 'position', 'translations',
        'views', 'delivery_fee', 'delivery_included',
    ];

    protected $casts = [
        'translations' => 'array',
        'gallery' => 'array',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
        'in_stock' => 'boolean',
        'stock' => 'integer',
        'views' => 'integer',
        'delivery_fee' => 'decimal:2',
        'delivery_included' => 'boolean',
        'price' => 'decimal:2',
        'old_price' => 'decimal:2',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /**
     * Produit affiché sur le site : actif, dans une catégorie active (s'il en a une)
     * et pas épuisé (stock vide = non suivi, 0 = tout est vendu).
     */
    public function scopeVisible(Builder $q): Builder
    {
        return $q->listed()->where(fn ($w) => $w->whereNull('stock')->orWhere('stock', '>', 0));
    }

    /** Actif et dans une catégorie active, même épuisé (utile pour le panier). */
    public function scopeListed(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('category_id')->orWhereHas('category', fn ($c) => $c->where('is_active', true)));
    }

    /** Stock suivi et à 0 : le produit est masqué du site. */
    public function scopeSoldOut(Builder $q): Builder
    {
        return $q->whereNotNull('stock')->where('stock', '<=', 0);
    }

    /** Seuil « stock faible » (réglage Panier & commandes). */
    public static function lowStockThreshold(): int
    {
        return max(0, (int) setting('low_stock', 3));
    }

    public function getTracksStockAttribute(): bool
    {
        return $this->stock !== null;
    }

    /** Peut être commandé : coché « En stock » et pas épuisé. */
    public function getAvailableAttribute(): bool
    {
        return $this->in_stock && ($this->stock === null || $this->stock > 0);
    }

    /** Quantité maximale qu'un client peut mettre dans son panier. */
    public function getMaxQuantityAttribute(): int
    {
        return $this->stock === null ? Cart::MAX_QTY : max(0, min(Cart::MAX_QTY, $this->stock));
    }

    /**
     * Frais de livraison de ce produit : 0 si la livraison est incluse, ses propres frais s'il en a,
     * sinon les frais généraux (Paramètres → Panier & commandes). null = frais non communiqués.
     */
    public function getShippingAttribute(): ?float
    {
        if ($this->delivery_included) {
            return 0.0;
        }
        if ($this->delivery_fee !== null) {
            return (float) $this->delivery_fee;
        }
        $default = setting('delivery_fee');

        return is_numeric($default) ? (float) $default : null;
    }

    /** Stock suivi et bas (mais pas à 0). */
    public function getLowStockAttribute(): bool
    {
        return $this->stock !== null && $this->stock > 0 && $this->stock <= self::lowStockThreshold();
    }

    /** Diminue le stock seulement s'il en reste assez (sûr même si deux clients commandent en même temps). */
    public static function takeStock(int $id, int $quantity): bool
    {
        $product = static::find($id);
        if (! $product || $product->stock === null) {
            return true; // stock non suivi (ou produit supprimé) : rien à vérifier
        }

        return static::whereKey($id)->where('stock', '>=', $quantity)->decrement('stock', $quantity) === 1;
    }

    /** Diminue le stock sans descendre sous 0 (commande annulée puis remise en cours). */
    public static function forceTakeStock(int $id, int $quantity): void
    {
        static::whereKey($id)->whereNotNull('stock')->update([
            'stock' => DB::raw('CASE WHEN stock > '.$quantity.' THEN stock - '.$quantity.' ELSE 0 END'),
        ]);
    }

    /** Remet des articles en stock (commande annulée ou supprimée). */
    public static function giveBackStock(int $id, int $quantity): void
    {
        static::whereKey($id)->whereNotNull('stock')->increment('stock', $quantity);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('position')->latest('id');
    }

    public function getImagesAttribute(): array
    {
        return array_values(array_filter(array_merge([$this->image], $this->gallery ?? [])));
    }

    public function getDiscountAttribute(): ?int
    {
        if ($this->old_price && $this->price && $this->old_price > $this->price) {
            return (int) round(100 - ($this->price / $this->old_price) * 100);
        }

        return null;
    }
}
