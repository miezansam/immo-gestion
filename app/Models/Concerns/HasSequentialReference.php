<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Génère des références lisibles et annuelles : PREFIXE-AAAA-0001.
 *
 * La séquence est calculée sur le plus grand numéro existant de l'année
 * (enregistrements archivés compris), ce qui évite les doublons après une
 * suppression, contrairement à un calcul basé sur le dernier identifiant.
 */
trait HasSequentialReference
{
    public static function nextReference(string $column, string $prefix, int $padding = 4): string
    {
        $base = $prefix . '-' . now()->year . '-';

        $query = in_array(SoftDeletes::class, class_uses_recursive(static::class), true)
            ? static::withTrashed()
            : static::query();

        $last = $query->where($column, 'like', $base . '%')
            ->pluck($column)
            ->map(fn (?string $value) => (int) substr((string) $value, strlen($base)))
            ->max() ?? 0;

        return $base . str_pad((string) ($last + 1), $padding, '0', STR_PAD_LEFT);
    }
}
