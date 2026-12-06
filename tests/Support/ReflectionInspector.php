<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Contract\Inspection\PropertyAttributeHandler;
use KaririCode\Contract\Inspection\PropertyInspector;
use ReflectionAttribute;
use ReflectionClass;

// ── Support: ReflectionInspector ─────────────────────────────────────
// The kariricode/contract PropertyInspector, implemented for the tests.
// ─────────────────────────────────────────────────────────────────────

/**
 * Walks the non-static properties of an object's class by reflection and
 * hands each instance of the attribute class to the handler with the
 * property's value, as kariricode/property-inspector's
 * ReflectionPropertyInspector does, including its refusal of an annotated
 * property that is not initialized.
 */
final class ReflectionInspector implements PropertyInspector
{
    /** @var list<string> attribute classes inspected, in order */
    public private(set) array $inspected = [];

    public function inspect(object $object, string $attributeClass, PropertyAttributeHandler $handler): void
    {
        $this->inspected[] = $attributeClass;

        foreach ((new ReflectionClass($object))->getProperties() as $property) {
            $attributes = $property->getAttributes($attributeClass, ReflectionAttribute::IS_INSTANCEOF);

            if ($property->isStatic() || $attributes === []) {
                continue;
            }

            if (!$property->isInitialized($object)) {
                throw new FailedInspection($object::class . '::$' . $property->getName() . ' carries a matching attribute but is not initialized.');
            }

            $value = $property->getValue($object);

            foreach ($attributes as $attribute) {
                $handler->handleAttribute($property->getName(), $attribute->newInstance(), $value);
            }
        }
    }
}
