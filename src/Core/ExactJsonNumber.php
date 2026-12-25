<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

/**
 * Decimal magnitude of an already validated JSON number.
 * The decimal position is saturated outside any native integer bound.
 *
 * Preconditions: the lexeme has already passed strict JSON validation.
 * Thread-safety: immutable value, no shared state.
 * Side effects: none.
 * Example: ExactJsonNumber::fromLexeme('1.00')->isInteger(); // true
 * References: ADR-011 J-7; RFC 8259 §6.
 *
 * @internal
 */
final readonly class ExactJsonNumber
{
    private function __construct(
        private int $sign,
        private string $digits,
        private int $position,
    ) {}

    /**
     * Precondition: the strict reader has validated the original token.
     * No exponent-sized allocation.
     */
    public static function fromLexeme(string $lexeme): self
    {
        $negative = str_starts_with($lexeme, '-');
        $unsigned = $negative ? substr($lexeme, 1) : $lexeme;
        $end = strcspn($unsigned, 'eE');
        $coefficient = substr(string: $unsigned, offset: 0, length: $end);
        $point = strpos($coefficient, '.');
        $fractionLength = false === $point ? 0 : strlen($coefficient) - $point - 1;
        $digits = ltrim(str_replace(search: '.', replace: '', subject: $coefficient), '0');

        if ('' === $digits) {
            return new self(sign: 0, digits: '', position: 0);
        }

        $exponent = substr($unsigned, $end + 1);
        $shift = self::boundedExponent($exponent, strlen($lexeme) + 32);

        return new self(sign: $negative ? -1 : 1, digits: $digits, position: strlen($digits) - $fractionLength + $shift);
    }

    private static function boundedExponent(string $exponent, int $cap): int
    {
        $magnitude = ltrim(ltrim($exponent, '+-'), '0');
        $limit = (string) $cap;
        $width = strlen($magnitude) <=> strlen($limit);
        $outside = $width > 0 || (0 === $width && strcmp($magnitude, $limit) > 0);
        $shift = $outside ? $cap : (int) $magnitude;

        return str_starts_with($exponent, '-') ? -$shift : $shift;
    }

    public function isInteger(): bool
    {
        return 0 === $this->sign || ($this->position > 0 && $this->zeroTail($this->position));
    }

    public function compareToInteger(int $bound): int
    {
        $sign = $bound <=> 0;
        if ($this->sign !== $sign) {
            return $this->sign <=> $sign;
        }
        if (0 === $sign) {
            return 0;
        }

        $absolute = ltrim((string) $bound, '-');
        $width = strlen($absolute);
        if ($this->position !== $width) {
            return ($this->position <=> $width) * $sign;
        }

        $head = str_pad(string: substr(string: $this->digits, offset: 0, length: $width), length: $width, pad_string: '0');
        $order = strcmp($head, $absolute) <=> 0;

        return (0 === $order && !$this->zeroTail($width) ? 1 : $order) * $sign;
    }

    private function zeroTail(int $offset): bool
    {
        $length = strlen($this->digits);

        return $offset >= $length || strspn(string: $this->digits, characters: '0', offset: $offset) === $length - $offset;
    }
}
