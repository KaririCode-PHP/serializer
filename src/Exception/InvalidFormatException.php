<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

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
 * ```php
 * use KaririCode\Serializer\Exception\InvalidFormatException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $exception = InvalidFormatException::unknownFormat('yaml');
 * assert($exception->errorCode === SerializerCode::UnknownFormat);
 * ```
 *
 * References: ADR-001; ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidFormatException extends ConfigurationBase implements SerializerException
{
    /** The format whose encoder is duplicated, unknown or misconfigured. */
    public private(set) ?string $format = null;

    /** The format parameter that is wrong. */
    public private(set) ?string $parameter = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The least value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The greatest value the parameter takes. */
    public private(set) ?int $maximum = null;

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function duplicateFormat(string $format): self
    {
        $duplicate = new self(SerializerCode::DuplicateFormat, 'An encoder is already registered for the format ' . self::quote($format) . '.');
        $duplicate->format = $format;

        return $duplicate;
    }

    public static function emptyFormat(): self
    {
        return new self(SerializerCode::InvalidFormatName, 'An encoder must name its format with a non-empty string.');
    }

    public static function unknownFormat(string $format): self
    {
        $unknown = new self(SerializerCode::UnknownFormat, 'No encoder is registered for the format ' . self::quote($format) . '.');
        $unknown->format = $format;

        return $unknown;
    }

    public static function parameterNotAString(string $format, string $parameter, string $givenType): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be a string, {$givenType} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotABoolean(string $format, string $parameter, string $givenType): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be a boolean, {$givenType} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnInteger(string $format, string $parameter, string $givenType): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be an integer, {$givenType} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterOutOfRange(string $format, string $parameter, int $minimum, int $maximum): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be an integer from {$minimum} to {$maximum}.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;
        $invalid->maximum = $maximum;

        return $invalid;
    }

    public static function csvCharacterInvalid(string $format, string $parameter): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . ' must be one single-byte character other than a line break.');
        $invalid->format = $format;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function enclosureSameAsSeparator(string $format): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter "enclosure" of the format ' . self::quote($format) . ' must be a character other than the separator.');
        $invalid->format = $format;
        $invalid->parameter = 'enclosure';

        return $invalid;
    }

    public static function lineBreakInvalid(string $format): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter "line_break" of the format ' . self::quote($format) . ' must be CRLF or LF.');
        $invalid->format = $format;
        $invalid->parameter = 'line_break';

        return $invalid;
    }

    public static function xmlRootNotAName(string $format): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter "root" of the format ' . self::quote($format) . ' must be an XML name.');
        $invalid->format = $format;
        $invalid->parameter = 'root';

        return $invalid;
    }

    public static function jsonFlagsPartialOutput(string $format): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter "flags" of the format ' . self::quote($format) . ' must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR.');
        $invalid->format = $format;
        $invalid->parameter = 'flags';

        return $invalid;
    }

    /**
     * @deprecated 3.1.0 Removed in 4.0.0: use the named constructor of the rule, such as parameterNotAString(), which does not repeat the rejected value (E-047) (Specification 4.8.1 §8.4; ADR-009).
     */
    public static function invalidParameter(string $format, string $parameter, string $expected, string $given): self
    {
        $invalid = new self(SerializerCode::InvalidParameter, 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be {$expected}, {$given} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;

        return $invalid;
    }
}
