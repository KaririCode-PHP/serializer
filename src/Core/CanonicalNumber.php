<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

// ── Core: CanonicalNumber ────────────────────────────────────────────
// The text RFC 8785 gives a float, and the integers a float keeps.
// ─────────────────────────────────────────────────────────────────────

/**
 * Writes a float as ECMAScript's Number::toString() does, which RFC 8785
 * adopts: the shortest digits that read back as the same float, in full
 * from 1e-6 to below 1e21 and with an exponent outside, no fraction when
 * integral, and 0 for minus zero. The digits come from sprintf() with
 * precision -1, which does not depend on serialize_precision or on the
 * locale.
 *
 * Preconditions: the float is finite; the integer has no leading zeros and
 * is within the range of a float.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     CanonicalNumber::of(2.0);  // '2'
 *     CanonicalNumber::of(1e21); // '1e+21'
 *     CanonicalNumber::keeps('9007199254740993'); // false
 *
 * References: RFC 8785 §3.2.2.3; ECMA-262, Number::toString; ADR-010.
 *
 * @internal
 */
final class CanonicalNumber
{
    public static function of(float $number): string
    {
        $scientific = explode('E', sprintf('%.*H', -1, abs($number)));
        $decimal = explode('.', $scientific[0]);
        $written = implode('', $decimal);
        $digits = trim($written, '0');

        if ($digits === '') {
            return '0';
        }

        $point = strlen($decimal[0]) - strspn($written, '0') + (int) ($scientific[1] ?? 0);

        return ($number < 0.0 ? '-' : '') . self::placed($digits, $point);
    }

    /**
     * Whether a float has the digits of an integer written in decimal:
     * 9007199254740992 is kept, 9007199254740993 is rounded to it.
     */
    public static function keeps(string $integer): bool
    {
        $digits = ltrim($integer, '-');

        return self::of((float) $digits) === self::placed(rtrim($digits, '0'), strlen($digits));
    }

    /**
     * Writes 0.DIGITS × 10^$point.
     */
    private static function placed(string $digits, int $point): string
    {
        return match (true) {
            $point < -5, $point > 21 => self::scientific($digits, $point - 1),
            $point <= 0 => '0.' . str_repeat('0', -$point) . $digits,
            $point >= strlen($digits) => str_pad(string: $digits, length: $point, pad_string: '0'),
            default => substr(string: $digits, offset: 0, length: $point) . '.' . substr($digits, $point),
        };
    }

    private static function scientific(string $digits, int $exponent): string
    {
        $fraction = substr($digits, 1);

        return $digits[0] . ($fraction === '' ? '' : '.' . $fraction) . ($exponent < 0 ? 'e' : 'e+') . $exponent;
    }
}
