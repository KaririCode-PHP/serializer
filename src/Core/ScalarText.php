<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

// ── Core: ScalarText ─────────────────────────────────────────────────
// Writes a scalar as text the same way in every text format.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives the text XML, CSV and query strings write for a scalar: null as
 * the empty string, booleans as true and false, integers in decimal,
 * floats in the shortest form that reads back as the same float (with
 * ".0" when integral, so 1.0 stays apart from 1), strings unchanged.
 * PHP's own cast would write false as "" and round floats to 14 digits.
 *
 * Preconditions: floats are finite (PlainData refuses the rest).
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\ScalarText;
 * assert(ScalarText::of(false) === 'false');
 * assert(ScalarText::of(2.0) === '2.0');
 * ```
 *
 * References: ADR-002; SPEC-002.
 *
 * @api
 */
final class ScalarText
{
    public static function of(bool|int|float|string|null $value): string
    {
        return match (true) {
            is_bool($value) => $value ? 'true' : 'false',
            is_float($value) => var_export($value, true),
            default => (string) $value, // null casts to ''
        };
    }
}
