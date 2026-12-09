<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Question fréquente (page Contact et page À propos), traduisible en anglais et en arabe. */
class Faq extends Model
{
    use HasTranslations;

    public const TRANSLATABLE = ['question', 'answer'];

    protected $fillable = ['question', 'answer', 'translations', 'is_active', 'position'];

    protected $casts = [
        'translations' => 'array',
        'is_active' => 'boolean',
    ];

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('position')->orderBy('id');
    }
}
