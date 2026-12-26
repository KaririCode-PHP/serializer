<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ErrorCode;
use KaririCode\Exception\ValidationException as ValidationBase;

// ── Exception: UnsupportedInputException ─────────────────────────────
// A processor received input of the wrong type (code 3560).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports input a processor cannot handle: SerializationProcessor writes
 * arrays and DeserializationProcessor reads strings. The message names
 * the type received, never the value.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\UnsupportedInputException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $exception = UnsupportedInputException::notAnArray('string');
 * assert($exception->errorCode === SerializerCode::UnsupportedInput);
 * ```
 *
 * References: ADR-004; kariricode/contract Processor and Serializer.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements SerializerException
{
    /** The debug type of the input the processor cannot take. */
    public private(set) string $givenType = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function notAnArray(string $type): self
    {
        $unsupported = new self(SerializerCode::UnsupportedInput, "The serialization processor expects an array, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }

    public static function notAString(string $type): self
    {
        $unsupported = new self(SerializerCode::UnsupportedInput, "The deserialization processor expects a string payload, {$type} given.");
        $unsupported->givenType = $type;

        return $unsupported;
    }
}
