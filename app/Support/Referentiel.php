<?php

namespace App\Support;

/**
 * Valeurs métier partagées (validation, formulaires, libellés).
 */
final class Referentiel
{
    public const MODES_PAIEMENT = [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'virement' => 'Virement',
        'cheque' => 'Chèque',
        'autre' => 'Autre',
    ];

    public const TYPES_BIEN = [
        'villa' => 'Villa',
        'appartement' => 'Appartement',
        'studio' => 'Studio',
        'magasin' => 'Magasin',
        'bureau' => 'Bureau',
        'terrain' => 'Terrain',
    ];

    public const STATUTS_BIEN = [
        'disponible' => 'Disponible',
        'occupe' => 'Occupé',
        'maintenance' => 'En maintenance',
        'reserve' => 'Réservé',
    ];

    public const STATUTS_CONTRAT = [
        'brouillon' => 'Brouillon',
        'actif' => 'Actif',
        'expire' => 'Expiré',
        'resilie' => 'Résilié',
        'archive' => 'Archivé',
    ];

    public const CATEGORIES_INCIDENT = [
        'plomberie' => 'Plomberie',
        'electricite' => 'Électricité',
        'climatisation' => 'Climatisation',
        'menuiserie' => 'Menuiserie',
        'peinture' => 'Peinture',
        'toiture' => 'Toiture',
        'portail' => 'Portail / clôture',
        'jardin' => 'Jardin',
        'autre' => 'Autre',
    ];

    public const PRIORITES_INCIDENT = [
        'basse' => 'Basse',
        'moyenne' => 'Moyenne',
        'haute' => 'Haute',
        'urgente' => 'Urgente',
    ];

    public const STATUTS_INCIDENT = [
        'nouveau' => 'Nouveau',
        'en_attente' => 'En attente',
        'en_cours' => 'En cours',
        'resolu' => 'Résolu',
        'annule' => 'Annulé',
        'reporte' => 'Reporté',
    ];

    /**
     * Libellé « Mars 2026 » à partir de « 2026-03 », d'une date ou d'un libellé existant.
     */
    public static function moisFr(?string $mois): string
    {
        $mois = trim((string) $mois);

        if ($mois === '' || preg_match('/^\p{L}+\s+\d{4}$/u', $mois)) {
            return mb_convert_case(mb_substr($mois, 0, 1), MB_CASE_UPPER) . mb_substr($mois, 1);
        }

        try {
            $date = preg_match('/^\d{4}-\d{2}$/', $mois)
                ? \Carbon\Carbon::createFromFormat('Y-m', $mois)->startOfMonth()
                : \Carbon\Carbon::parse($mois);

            return ucfirst($date->locale('fr')->translatedFormat('F Y'));
        } catch (\Throwable) {
            return $mois;
        }
    }

    public static function keys(array $list): string
    {
        return implode(',', array_keys($list));
    }
}
