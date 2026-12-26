<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ErrorCode;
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
    public private(set) string $path = '';

    /** The property the value does not fit, as Class::$property. */
    public private(set) string $property = '';

    /** The debug type of the value. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function doesNotFit(string $path, string $property, string $type, ?Throwable $previous = null): self
    {
        $mismatch = new self(errorCode: SerializerCode::PayloadMismatch, message: 'The value at ' . self::quote($path) . ' does not fit ' . self::quote($property) . " ({$type} given).", previous: $previous);
        $mismatch->path = $path;
        $mismatch->property = $property;
        $mismatch->givenType = $type;

        return $mismatch;
    }
}
