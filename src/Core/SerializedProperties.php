<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Serializer\Attribute\Serialize;
use KaririCode\Serializer\Exception\InvalidAttributeException;

// ── Core: SerializedProperties ───────────────────────────────────────
// Collects the #[Serialize] properties of one inspected object.
// ─────────────────────────────────────────────────────────────────────

/**
 * Receives, from a kariricode/contract PropertyInspector, every
 * #[Serialize] attribute of an object with its property's value, and
 * keeps those the call's groups select: their values by wire name and
 * the property each wire name maps to. It records whether the object
 * declared #[Serialize] at all, so a nested object whose properties the
 * groups all leave out still counts as declared.
 *
 * Preconditions: one instance per inspected object; attributes of other
 * classes are ignored; two selected properties under one wire name throw
 * InvalidAttributeException.
 *
 * Thread-safety: mutable while the inspector fills it; not shared.
 *
 * Side effects: handleAttribute() records what it receives.
 *
 * Example:
 *
 *     $properties = new SerializedProperties(class: Customer::class, groups: ['public']);
 *     $inspector->inspect(object: $customer, attributeClass: Serialize::class, handler: $properties);
 *     $properties->values(); // ['name' => 'Ana']
 *
 * References: kariricode/contract ADR-007 (Inspection); ADR-003.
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
