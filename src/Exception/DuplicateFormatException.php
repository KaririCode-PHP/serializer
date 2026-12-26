<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

/**
 * An encoder is already registered for the named format.
 *
 * Preconditions: created through its named constructor.
 * Thread-safety: an exception, created per failure.
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\DuplicateFormatException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $failure = DuplicateFormatException::duplicateFormat('json');
 * assert($failure->errorCode === SerializerCode::DuplicateFormat);
 * ```
 *
 * References: ADR-004; ADR-012; SPEC-001 §5.
 *
 * @api
 */
final class DuplicateFormatException extends ConfigurationBase implements SerializerException
{
    /** The format name. */
    public private(set) ?string $format = null;

    private function __construct(string $message)
    {
        parent::__construct(errorCode: SerializerCode::DuplicateFormat, message: $message);
    }

    public static function duplicateFormat(string $format): self
    {
        $failure = new self('An encoder is already registered for the format ' . self::quote($format) . '.');
        $failure->format = $format;

        return $failure;
    }
}
