<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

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
 *     throw UnsupportedInputException::notAnArray(get_debug_type($input));
 *
 * References: ADR-004; kariricode/contract Processor and Serializer.
 *
 * @api
 */
final class UnsupportedInputException extends ValidationBase implements SerializerException
{
    public static function notAnArray(string $type): self
    {
        return new self(SerializerCode::UnsupportedInput, "The serialization processor expects an array, {$type} given.");
    }

    public static function notAString(string $type): self
    {
        return new self(SerializerCode::UnsupportedInput, "The deserialization processor expects a string payload, {$type} given.");
    }
}
