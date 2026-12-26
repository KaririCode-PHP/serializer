<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * No encoder is registered for the named format.
 *
 * Preconditions: created through its named constructor.
 * Thread-safety: an exception, created per failure.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\UnknownFormatException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $failure = UnknownFormatException::unknownFormat('yaml');
 * assert($failure->errorCode === SerializerCode::UnknownFormat);
 * ```
 *
 * References: ADR-004; ADR-012; SPEC-001 §5.
 *
 * @api
 */
final class UnknownFormatException extends ConfigurationBase implements SerializerException
{
    /** The format name. */
    public readonly ?string $format;

    private function __construct(string $message, ?string $format)
    {
        parent::__construct(errorCode: SerializerCode::UnknownFormat, message: $message);
        $this->format = $format;
    }

    public static function unknownFormat(string $format): self
    {
        return new self(message: 'No encoder is registered for the format ' . self::quote($format) . '.', format: $format);
    }
}
