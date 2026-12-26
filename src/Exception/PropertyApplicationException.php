<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\RuntimeException as RuntimeBase;
use Throwable;

/**
 * Reports a failure of the property change applier after the value fits
 * its settable type. The diagnostic names the path and property, never
 * the value or the dependency's message.
 *
 * Preconditions: the applier raised a Runtime failure.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\PropertyApplicationException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $cause = new \RuntimeException('applier failed');
 * $exception = PropertyApplicationException::failed('age', 'Dto::$age', $cause);
 * assert($exception->errorCode === SerializerCode::PropertyApplicationFailure);
 * assert($exception->getPrevious() === $cause);
 * ```
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class PropertyApplicationException extends RuntimeBase implements SerializerException
{
    /** The path of the value in the payload. */
    public readonly string $path;

    /** The property the applier failed to write, as Class::$property. */
    public readonly string $property;

    private function __construct(string $message, string $path, string $property, Throwable $previous)
    {
        parent::__construct(errorCode: SerializerCode::PropertyApplicationFailure, message: $message, previous: $previous);
        $this->path = $path;
        $this->property = $property;
    }

    public static function failed(string $path, string $property, Throwable $previous): self
    {
        return new self(
            message: 'The property applier failed for ' . self::quote($property) . ' at ' . self::quote($path) . '.',
            path: $path,
            property: $property,
            previous: $previous,
        );
    }
}
