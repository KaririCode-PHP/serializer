<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

use KaririCode\Serializer\Core\ExactJsonNumber;

/**
 * Original number token in a successful strict read (ADR-011, J-5, J-7).
 *
 * Object member segments are strings; array positions are integers.
 * Offset counts bytes from zero. Comparisons never use a decoded float.
 * Immutable; no authorization or provenance is implied.
 *
 * Preconditions: created by the strict reader with validated number bytes.
 * Thread-safety: immutable.
 * Side effects: none.
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\StrictJsonReader;
 * use KaririCode\Serializer\ValueObject\JsonNumberObservation;
 * $number = StrictJsonReader::readObserved('1.0', 3, 1)->numbers[0];
 * assert($number instanceof JsonNumberObservation && $number->isInteger());
 * assert($number->lexeme === '1.0' && $number->compareToInteger(1) === 0);
 * ```
 *
 * References: ADR-011 J-5 and J-7; SPEC-002 §5.1.
 *
 * @api
 */
final readonly class JsonNumberObservation
{
    private ExactJsonNumber $number;

    /**
     * @internal Created only by the validated strict reader.
     *
     * @param list<string|int> $path
     */
    public function __construct(
        public array $path,
        public int $offset,
        public string $lexeme,
    ) {
        $this->number = ExactJsonNumber::fromLexeme($lexeme);
    }

    public function isInteger(): bool
    {
        return $this->number->isInteger();
    }

    /** Returns -1, 0 or 1 according to the exact mathematical order. */
    public function compareToInteger(int $bound): int
    {
        return $this->number->compareToInteger($bound);
    }
}
