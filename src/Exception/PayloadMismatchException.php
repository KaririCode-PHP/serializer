<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Serializer\ValueObject\PayloadMismatchDetails;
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
 * ```php
 * use KaririCode\Serializer\Exception\PayloadMismatchException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $exception = PayloadMismatchException::doesNotFit('customer.age', 'age', 'int');
 * assert($exception->errorCode === SerializerCode::PayloadMismatch);
 * ```
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class PayloadMismatchException extends ValidationBase implements SerializerException
{
    /** The path of the value in the payload. */
    public readonly string $path;

    /** The property the value does not fit, as Class::$property. */
    public readonly string $property;

    /** The debug type of the value. */
    public readonly string $givenType;

    private function __construct(string $message, PayloadMismatchDetails $details, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: SerializerCode::PayloadMismatch, message: $message, previous: $previous);
        $this->path = $details->path;
        $this->property = $details->property;
        $this->givenType = $details->givenType;
    }

    public static function doesNotFit(string $path, string $property, string $type, ?Throwable $previous = null): self
    {
        return new self(
            message: 'The value at ' . self::quote($path) . ' does not fit ' . self::quote($property) . " ({$type} given).",
            details: new PayloadMismatchDetails(path: $path, property: $property, givenType: $type),
            previous: $previous,
        );
    }
}
