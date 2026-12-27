<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Serializer\ValueObject\FormatParameterDetails;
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
    public readonly ?string $format;

    /** The format parameter that is wrong. */
    public readonly ?string $parameter;

    /** The debug type of the value the parameter was given. */
    public readonly ?string $givenType;

    /** The least value the parameter takes. */
    public readonly ?int $minimum;

    /** The greatest value the parameter takes. */
    public readonly ?int $maximum;

    private function __construct(string $message, FormatParameterDetails $details)
    {
        parent::__construct(errorCode: SerializerCode::InvalidParameter, message: $message);
        $this->format = $details->format;
        $this->parameter = $details->parameter;
        $this->givenType = $details->givenType;
        $this->minimum = $details->minimum;
        $this->maximum = $details->maximum;
    }

    public static function parameterNotAString(string $format, string $parameter, string $givenType): self
    {
        return new self(
            message: 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be a string, {$givenType} given.",
            details: new FormatParameterDetails(format: $format, parameter: $parameter, givenType: $givenType),
        );
    }

    public static function parameterNotABoolean(string $format, string $parameter, string $givenType): self
    {
        return new self(
            message: 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be a boolean, {$givenType} given.",
            details: new FormatParameterDetails(format: $format, parameter: $parameter, givenType: $givenType),
        );
    }

    public static function parameterNotAnInteger(string $format, string $parameter, string $givenType): self
    {
        return new self(
            message: 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be an integer, {$givenType} given.",
            details: new FormatParameterDetails(format: $format, parameter: $parameter, givenType: $givenType),
        );
    }

    public static function parameterOutOfRange(string $format, string $parameter, int $minimum, int $maximum): self
    {
        return new self(
            message: 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . " must be an integer from {$minimum} to {$maximum}.",
            details: new FormatParameterDetails(format: $format, parameter: $parameter, minimum: $minimum, maximum: $maximum),
        );
    }

    public static function csvCharacterInvalid(string $format, string $parameter): self
    {
        return new self(
            message: 'The parameter ' . self::quote($parameter) . ' of the format ' . self::quote($format) . ' must be one single-byte character other than a line break.',
            details: new FormatParameterDetails(format: $format, parameter: $parameter),
        );
    }

    public static function enclosureSameAsSeparator(string $format): self
    {
        return new self(
            message: 'The parameter "enclosure" of the format ' . self::quote($format) . ' must be a character other than the separator.',
            details: new FormatParameterDetails(format: $format, parameter: 'enclosure'),
        );
    }

    public static function lineBreakInvalid(string $format): self
    {
        return new self(
            message: 'The parameter "line_break" of the format ' . self::quote($format) . ' must be CRLF or LF.',
            details: new FormatParameterDetails(format: $format, parameter: 'line_break'),
        );
    }

    public static function xmlRootNotAName(string $format): self
    {
        return new self(
            message: 'The parameter "root" of the format ' . self::quote($format) . ' must be an XML name.',
            details: new FormatParameterDetails(format: $format, parameter: 'root'),
        );
    }

    public static function jsonFlagsPartialOutput(string $format): self
    {
        return new self(
            message: 'The parameter "flags" of the format ' . self::quote($format) . ' must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR.',
            details: new FormatParameterDetails(format: $format, parameter: 'flags'),
        );
    }
}
