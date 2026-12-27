<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: ConfigurationException ────────────────────────────────
// A container binding has the wrong type (code 3540).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a container that resolves one of the provider's services to
 * something that is not an instance of it, such as a PropertyInspector
 * binding that returns an array.
 *
 * Preconditions: built only through the named constructor.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Exception\ConfigurationException;
 * use KaririCode\Serializer\Exception\SerializerCode;
 * $exception = ConfigurationException::invalidBinding('service', 'array');
 * assert($exception->errorCode === SerializerCode::InvalidBinding);
 * ```
 *
 * References: ADR-004; ADR-006.
 *
 * @api
 */
final class ConfigurationException extends ConfigurationBase implements SerializerException
{
    /** The container entry that resolved to the wrong type. */
    public readonly string $serviceId;

    /** The debug type the container returned for it. */
    public readonly string $resolvedType;

    private function __construct(string $message, string $serviceId, string $resolvedType)
    {
        parent::__construct(errorCode: SerializerCode::InvalidBinding, message: $message);
        $this->serviceId = $serviceId;
        $this->resolvedType = $resolvedType;
    }

    public static function invalidBinding(string $id, string $type): self
    {
        return new self(message: 'The container resolves ' . self::quote($id) . " to {$type}, which is not an instance of it.", serviceId: $id, resolvedType: $type);
    }
}
