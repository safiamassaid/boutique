<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasTranslations;

    /** Champs traduisibles depuis le tableau de bord. */
    public const TRANSLATABLE = ['name', 'description'];

    protected $fillable = ['name', 'slug', 'description', 'image', 'position', 'is_active', 'translations'];

    protected $casts = ['is_active' => 'boolean', 'translations' => 'array'];

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('position')->orderBy('name');
    }
}
