<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * An encoder supplies an empty format name.
 *
 * Preconditions: created through its named constructor.
 * Thread-safety: an exception, created per failure.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\InvalidFormatNameException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $failure = InvalidFormatNameException::emptyFormat();
 * assert($failure->errorCode === SerializerCode::InvalidFormatName);
 * ```
 *
 * References: ADR-004; ADR-012; SPEC-001 §5.
 *
 * @api
 */
final class InvalidFormatNameException extends ConfigurationBase implements SerializerException
{
    private function __construct(string $message)
    {
        parent::__construct(errorCode: SerializerCode::InvalidFormatName, message: $message);
    }

    public static function emptyFormat(): self
    {
        return new self('An encoder must name its format with a non-empty string.');
    }
}
