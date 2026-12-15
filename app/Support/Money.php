<?php

namespace App\Support;

/**
 * BIL-304 — Montant au format v2 : { amount, currency }.
 * amount est un entier exprimé dans la plus petite unité de la devise (ISO 4217) :
 * le centime pour l'euro, le franc pour le XOF (qui n'a pas de sous-unité).
 */
final class Money
{
    /** Devise des événements quand elle n'est pas connue (catalogue en franc CFA). */
    public const DEFAULT_CURRENCY = 'XOF';

    /** Nombre de décimales de chaque devise (ISO 4217). Par défaut : 2. */
    private const EXPONENTS = [
        'XOF' => 0,
        'XAF' => 0,
        'JPY' => 0,
    ];

    /**
     * @return array{amount: int, currency: string}
     */
    public static function of(int|float|string $price, string $currency = self::DEFAULT_CURRENCY): array
    {
        $currency = strtoupper($currency);
        $exponent = self::EXPONENTS[$currency] ?? 2;

        return [
            'amount' => (int) round((float) $price * (10 ** $exponent)),
            'currency' => $currency,
        ];
    }
}
