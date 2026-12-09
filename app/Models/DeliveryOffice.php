<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Bureau de livraison (« stop desk ») : le client y retire son colis. */
class DeliveryOffice extends Model
{
    protected $fillable = ['wilaya', 'name', 'address', 'phone', 'fee', 'is_active', 'position'];

    protected $casts = [
        'wilaya' => 'integer',
        'fee' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('wilaya')->orderBy('position')->orderBy('name');
    }

    /** « 16 - Alger » dans la langue du visiteur. */
    public function getWilayaLabelAttribute(): string
    {
        return wilayas()[$this->wilaya - 1] ?? (string) $this->wilaya;
    }

    /** Frais de ce bureau : son propre tarif, sinon le tarif « bureau » général. null = non communiqué. */
    public function getPriceAttribute(): ?float
    {
        if ($this->fee !== null) {
            return (float) $this->fee;
        }
        $default = setting('office_fee');

        return is_numeric($default) ? (float) $default : null;
    }

    /** Texte gardé dans la commande : « Bureau Yalidine Bab Ezzouar — Cité 5 Juillet (16 - Alger) ». */
    public function snapshot(): string
    {
        return trim($this->name.($this->address ? ' — '.$this->address : '').($this->phone ? ' · '.$this->phone : ''));
    }

    public static function enabled(): bool
    {
        return setting('delivery_office', '1') === '1' && static::active()->exists();
    }

    public static function homeEnabled(): bool
    {
        return setting('delivery_home', '1') === '1' || ! static::enabled();
    }
}
