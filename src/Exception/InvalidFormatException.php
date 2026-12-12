<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidFormatException ────────────────────────────────
// A format is registered, named or configured wrongly (codes 3501–3504).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a mistake in how formats are set up: an encoder registered
 * twice for one format or under an empty name, a format no encoder is
 * registered for, a parameter of the wrong type or value. Each is the
 * application's mistake and shows on the first call, whatever the data.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw InvalidFormatException::unknownFormat('yaml');
 *
 * References: ADR-001; ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidFormatException extends ConfigurationBase implements SerializerException
{
    public static function duplicateFormat(string $format): self
    {
        return new self(SerializerCode::DuplicateFormat, 'An encoder is already registered for the format ' . self::quote($format) . '.');
    }

    public static function emptyFormat(): self
    {
        return new self(SerializerCode::InvalidFormatName, 'An encoder must name its format with a non-empty string.');
    }

    public static function unknownFormat(string $format): self
    {
        return new self(SerializerCode::UnknownFormat, 'No encoder is registered for the format ' . self::quote($format) . '.');
    }

    public static function invalidParameter(string $format, string $parameter, string $expected, string $given): self
    {
        return new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be {$expected}, {$given} given.");
    }
}
