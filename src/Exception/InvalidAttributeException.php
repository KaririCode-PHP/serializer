<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Exception;

use KaririCode\Exception\ConfigurationException as ConfigurationBase;

// ── Exception: InvalidAttributeException ─────────────────────────────
// #[Serialize] is written down wrongly (code 3505).
// ─────────────────────────────────────────────────────────────────────

/**
 * Reports a #[Serialize] declaration the serializer cannot follow: an
 * empty wire name, a group that is not a non-empty string, two
 * properties of one class serialized under the same name, which would
 * make one overwrite the other, or an object given to AttributeSerializer
 * whose class declares no #[Serialize] property at all.
 *
 * Preconditions: built only through the named constructors.
 *
 * Thread-safety: an exception, created per failure.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     throw InvalidAttributeException::duplicateName(Customer::class, 'email');
 *
 * References: ADR-003; ADR-004.
 *
 * @api
 */
final class InvalidAttributeException extends ConfigurationBase implements SerializerException
{
    public static function emptyName(): self
    {
        return new self(SerializerCode::InvalidAttribute, '#[Serialize] names a property with an empty string; leave name out to use the property name.');
    }

    public static function invalidGroups(): self
    {
        return new self(SerializerCode::InvalidAttribute, 'The groups of #[Serialize] are a list of non-empty strings.');
    }

    public static function undeclared(string $class): self
    {
        return new self(SerializerCode::InvalidAttribute, self::quote($class) . ' declares no #[Serialize] property, so there is nothing to serialize or set.');
    }

    public static function duplicateName(string $class, string $name): self
    {
        return new self(SerializerCode::InvalidAttribute, 'Two properties of ' . self::quote($class) . ' are serialized as ' . self::quote($name) . '.');
    }
}
