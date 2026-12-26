<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidFormatException ────────────────────────────────
// A format parameter is configured wrongly (code 3504).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports an invalid format parameter, which is an application configuration
 * mistake. Registry failures have their own exception types and codes.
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
 * $exception = InvalidFormatException::parameterNotABoolean('csv', 'header', 'string');
 * assert($exception->errorCode === SerializerCode::InvalidParameter);
 * ```
 *
 * References: ADR-001; ADR-004; SPEC-001 §5.
 *
 * @api
 */
final class InvalidFormatException extends ConfigurationBase implements SerializerException
{
    /** The format whose parameter is misconfigured. */
    public private(set) ?string $format = null;

    /** The format parameter that is wrong. */
    public private(set) ?string $parameter = null;

    /** The debug type of the value the parameter was given. */
    public private(set) ?string $givenType = null;

    /** The least value the parameter takes. */
    public private(set) ?int $minimum = null;

    /** The greatest value the parameter takes. */
    public private(set) ?int $maximum = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: SerializerCode::InvalidParameter, message: $message);
    }

    public static function parameterNotAString(string $format, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be a string, {$givenType} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotABoolean(string $format, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be a boolean, {$givenType} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterNotAnInteger(string $format, string $parameter, string $givenType): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be an integer, {$givenType} given.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->givenType = $givenType;

        return $invalid;
    }

    public static function parameterOutOfRange(string $format, string $parameter, int $minimum, int $maximum): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be an integer from {$minimum} to {$maximum}.");
        $invalid->format = $format;
        $invalid->parameter = $parameter;
        $invalid->minimum = $minimum;
        $invalid->maximum = $maximum;

        return $invalid;
    }

    public static function csvCharacterInvalid(string $format, string $parameter): self
    {
        $invalid = new self('The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . ' must be one single-byte character other than a line break.');
        $invalid->format = $format;
        $invalid->parameter = $parameter;

        return $invalid;
    }

    public static function enclosureSameAsSeparator(string $format): self
    {
        $invalid = new self('The parameter "enclosure" of the format ' . self::quote($format) . ' must be a character other than the separator.');
        $invalid->format = $format;
        $invalid->parameter = 'enclosure';

        return $invalid;
    }

    public static function lineBreakInvalid(string $format): self
    {
        $invalid = new self('The parameter "line_break" of the format ' . self::quote($format) . ' must be CRLF or LF.');
        $invalid->format = $format;
        $invalid->parameter = 'line_break';

        return $invalid;
    }

    public static function xmlRootNotAName(string $format): self
    {
        $invalid = new self('The parameter "root" of the format ' . self::quote($format) . ' must be an XML name.');
        $invalid->format = $format;
        $invalid->parameter = 'root';

        return $invalid;
    }

    public static function jsonFlagsPartialOutput(string $format): self
    {
        $invalid = new self('The parameter "flags" of the format ' . self::quote($format) . ' must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR.');
        $invalid->format = $format;
        $invalid->parameter = 'flags';

        return $invalid;
    }

}
