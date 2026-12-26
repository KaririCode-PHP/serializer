<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Serializer\Attribute\Serialize;
use KaririCode\Serializer\Exception\InvalidAttributeException;
use ReflectionAttribute;
use ReflectionClass;

// ── Core: SerializedProperties ───────────────────────────────────────
// Collects the #[Serialize] properties of one object.
// ─────────────────────────────────────────────────────────────────────

/**
 * Receives, from a kariricode/contract PropertyInspector, every
 * #[Serialize] attribute of an object with its property's value, and
 * keeps those the call's groups select: their values by wire name and
 * the property each wire name maps to. It records whether the object
 * declared #[Serialize] at all, so a nested object whose properties the
 * groups all leave out still counts as declared. of() reads the
 * declarations of a target's class by reflection, with the value of each
 * initialized property (a nested object is hydrated through it) and null
 * for the others: a target is often an empty instance whose typed
 * properties are not initialized, which the inspector refuses for
 * annotated properties.
 *
 * Preconditions: one instance per object; attributes of other classes
 * are ignored; two selected properties under one wire name throw
 * InvalidAttributeException.
 *
 * Thread-safety: mutable while it is filled; not shared.
 *
 * Side effects: handleAttribute() records what it receives; of() builds
 * the attributes it finds and reads the initialized properties, running
 * their get hooks.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializedProperties;
 * use KaririCode\Serializer\Tests\Support\Address;
 * // Address is an annotated fixture from the repository.
 * $properties = SerializedProperties::of(new Address(city: 'Crato', zip: '1'));
 * assert($properties->declared() && $properties->values()['zip_code'] === '1');
 * ```
 *
 * References: kariricode/contract ADR-007 (Inspection); ADR-003.
 *
 * @api
 */
final class SerializedProperties implements PropertyAttributeHandler
{
    private bool $declared = false;

    /** @var array<string, mixed> */
    private array $values = [];

    /** @var array<string, string> */
    private array $properties = [];

    /**
     * @param list<string> $groups the groups the call asks for; empty for all
     */
    public function __construct(
        private readonly string $class,
        private readonly array $groups = [],
    ) {}

    /**
     * Reads the #[Serialize] declarations of the target's class by
     * reflection: its non-static properties, whatever their visibility,
     * and the public and protected ones it inherits, with the value of
     * each initialized one.
     *
     * @param list<string> $groups the groups the call asks for; empty for all
     */
    public static function of(object $target, array $groups = []): self
    {
        $properties = new self(class: $target::class, groups: $groups);

        foreach ((new ReflectionClass($target))->getProperties() as $property) {
            $attributes = $property->getAttributes(Serialize::class, ReflectionAttribute::IS_INSTANCEOF);

            if ($property->isStatic() || $attributes === []) {
                continue;
            }

            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $property->isInitialized($target) ? $property->getValue($target) : null;

            foreach ($attributes as $attribute) {
                $properties->handleAttribute(propertyName: $property->getName(), attribute: $attribute->newInstance(), value: $value);
            }
        }

        return $properties;
    }

    #[\Override]
    public function handleAttribute(string $propertyName, object $attribute, mixed $value): void
    {
        if (!$attribute instanceof Serialize) {
            return;
        }

        $this->declared = true;

        if ($this->groups !== [] && $attribute->groups !== [] && array_intersect($this->groups, $attribute->groups) === []) {
            return;
        }

        $name = $attribute->name ?? $propertyName;

        if (isset($this->properties[$name])) {
            throw InvalidAttributeException::duplicateName(class: $this->class, name: $name);
        }

        $this->values += [$name => $value];
        $this->properties += [$name => $propertyName];
    }

    public function declared(): bool
    {
        return $this->declared;
    }

    /**
     * @return array<string, mixed> property values by wire name
     */
    public function values(): array
    {
        return $this->values;
    }

    /**
     * @return array<string, string> property names by wire name
     */
    public function properties(): array
    {
        return $this->properties;
    }
}
