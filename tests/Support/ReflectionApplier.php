<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use Error;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use ReflectionClass;

// ── Support: ReflectionApplier ───────────────────────────────────────
// The kariricode/contract PropertyChangeApplier, implemented for the tests.
// ─────────────────────────────────────────────────────────────────────

/**
 * Builds a copy of the object without calling its constructor, copies
 * every initialized property and writes the changes into the copy, as
 * kariricode/property-inspector's ReflectionChangeApplier does; readonly
 * properties are written once, on the copy, and an Error during a write
 * becomes a Runtime exception, as the contract requires.
 */
final class ReflectionApplier implements PropertyChangeApplier
{
    /** @var list<array<string, mixed>> the changes received, in order */
    public private(set) array $applied = [];

    public function applyChanges(object $object, array $changes): object
    {
        $this->applied[] = $changes;
        $class = new ReflectionClass($object);
        $copy = $class->newInstanceWithoutConstructor();

        foreach ($class->getProperties() as $property) {
            if (array_key_exists($property->getName(), $changes)) {
                try {
                    $property->setValue($copy, $changes[$property->getName()]);
                } catch (Error $error) {
                    throw new RejectedChange('The change of ' . $property->getName() . ' was rejected.', 0, $error);
                }
            } elseif ($property->isInitialized($object)) {
                $property->setValue($copy, $property->getValue($object));
            }
        }

        return $copy;
    }
}
