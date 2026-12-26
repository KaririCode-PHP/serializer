<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;
use KaririCode\Exception\ErrorCode;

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
    public private(set) string $serviceId = '';

    /** The debug type the container returned for it. */
    public private(set) string $resolvedType = '';

    /**
     * @deprecated 3.1.0 Private in 4.0.0: build it through its named constructors (Specification 4.8.1 §8.4; ADR-009).
     */
    public function __construct(ErrorCode $errorCode, string $message, ?\Throwable $previous = null)
    {
        parent::__construct(errorCode: $errorCode, message: $message, previous: $previous);
    }

    public static function invalidBinding(string $id, string $type): self
    {
        $invalid = new self(SerializerCode::InvalidBinding, 'The container resolves ' . self::quote($id) . " to {$type}, which is not an instance of it.");
        $invalid->serviceId = $id;
        $invalid->resolvedType = $type;

        return $invalid;
    }
}
