<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ValidationException as ValidationBase;
use Throwable;

// ── Exception: PayloadMismatchException ──────────────────────────────
// A deserialized value does not fit the property it targets (code 3523).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a value read from a payload that the property it maps to
 * cannot hold, such as a string for an int property: the payload parsed,
 * but its shape breaks the DTO's types, so corrected input succeeds. The
 * message names the payload path, the property and the value's type,
 * never the value.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw PayloadMismatchException::doesNotFit(path: 'age', property: Customer::class . '::$age', type: 'string');
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class PayloadMismatchException extends ValidationBase implements SerializerException
{
    /**
     * @param string $property the property as Class::$name
     */
    public static function doesNotFit(string $path, string $property, string $type, ?Throwable $previous = null): self
    {
        return new self(errorCode: SerializerCode::PayloadMismatch, message: 'The value at ' . self::quote($path) . ' does not fit ' . self::quote($property) . " ({$type} given).", previous: $previous);
    }
}
