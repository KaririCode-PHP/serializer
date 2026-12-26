<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Serializer\Attribute\Serialize;
use KaririCode\Serializer\Exception\InvalidAttributeException;
use KaririCode\Serializer\Exception\PayloadMismatchException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\Core\Result\SerializationResult;
use ReflectionProperty;
use UnitEnum;

// ── Core: AttributeSerializer ────────────────────────────────────────
// Serializes objects by their #[Serialize] properties and reads payloads into copies.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads an object's #[Serialize] properties through a kariricode/contract
 * PropertyInspector and serializes them under their wire names, nested
 * objects that declare #[Serialize] included; hydrate() reads the
 * target's declarations from its class (SerializedProperties::of(), so
 * its typed properties may be uninitialized) and writes the values an
 * array holds for them into a copy of the target through a
 * PropertyChangeApplier, so readonly DTOs work and the target's other
 * values stay as they are, and deserialize() reads a payload and hydrates
 * (kariricode/property-inspector 3 implements both ports). Only declared properties are read or written, so a payload
 * cannot set a property nobody opted in (mass assignment); groups narrow
 * that further per call.
 *
 * Preconditions: the object's class declares at least one #[Serialize]
 * property, or InvalidAttributeException is thrown. A value must fit its
 * property without coercion (PropertyType; a backed enum property takes
 * a case's value) or PayloadMismatchException names the payload path; a
 * nested object is filled when the target holds one; payload keys no
 * declared property maps to are ignored. An object to serialize has its
 * declared properties initialized (the inspector refuses others).
 *
 * Thread-safety: immutable; one SerializedProperties per object.
 *
 * Side effects: none beyond the inspector's reads, the reads of a
 * target's initialized declared properties, the applier's copies and the
 * engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\AttributeSerializer;
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Tests\Support\Address;
 * use KaririCode\Serializer\Tests\Support\ReflectionInspector;
 * use KaririCode\Serializer\Tests\Support\ReflectionApplier;
 * // This executable test uses repository fixtures for the inspection ports.
 * $serializer = new AttributeSerializer(new SerializerEngine(), new ReflectionInspector(), new ReflectionApplier());
 * $data = $serializer->serialize(new Address(city: 'Crato', zip: '1'), 'json')->data;
 * assert($data['city'] === 'Crato' && $data['zip_code'] === '1');
 * ```
 *
 * References: kariricode/property-inspector ADR-006 and ADR-008; OWASP Mass Assignment Cheat Sheet; ADR-003.
 *
 * @api
 */
final readonly class AttributeSerializer
{
    public function __construct(
        private SerializerEngine $engine,
        private PropertyInspector $inspector,
        private PropertyChangeApplier $applier,
    ) {}

    /**
     * @param list<string>         $groups     the groups to write; empty for every property
     * @param array<string, mixed> $parameters
     */
    public function serialize(object $object, ?string $format = null, array $groups = [], array $parameters = []): SerializationResult
    {
        $format ??= $this->engine->configuration->defaultFormat;
        $data = $this->data(object: $object, walk: [$format, $groups, []], path: '')
            ?? throw InvalidAttributeException::undeclared($object::class);

        return $this->engine->serialize(data: $data, format: $format, parameters: $parameters);
    }

    /**
     * Reads the payload with the format's default parameters and
     * hydrates the target with it.
     *
     * @template T of object
     *
     * @param T            $target the instance whose copy receives the payload's values
     * @param list<string> $groups the groups that may be set; empty for every property
     *
     * @return T a copy of the target, or the target itself when the payload sets nothing
     */
    public function deserialize(string $payload, object $target, ?string $format = null, array $groups = []): object
    {
        return $this->hydrate(data: $this->engine->deserialize($payload, $format), target: $target, groups: $groups);
    }

    /**
     * Writes the values the data holds for the target's #[Serialize]
     * properties into a copy of the target: the end of a pipeline that
     * deserialized, sanitized and validated a payload.
     *
     * @template T of object
     *
     * @param array<array-key, mixed> $data   values by wire name
     * @param T                       $target the instance whose copy receives the values
     * @param list<string>            $groups the groups that may be set; empty for every property
     *
     * @return T a copy of the target, or the target itself when the data sets nothing
     */
    public function hydrate(array $data, object $target, array $groups = []): object
    {
        return $this->apply(target: $target, data: $data, groups: $groups, path: '')
            ?? throw InvalidAttributeException::undeclared($target::class);
    }

    /**
     * @param list<string> $groups
     */
    private function inspect(object $object, array $groups): SerializedProperties
    {
        $properties = new SerializedProperties(class: $object::class, groups: $groups);
        $this->inspector->inspect(object: $object, attributeClass: Serialize::class, handler: $properties);

        return $properties;
    }

    /**
     * @param array{string, list<string>, list<int>} $walk the format, the groups, the ids of the objects on the path
     *
     * @return array<string, mixed>|null null when the object declares no #[Serialize]
     */
    private function data(object $object, array $walk, string $path): ?array
    {
        $properties = $this->inspect($object, $walk[1]);

        if (!$properties->declared()) {
            return null;
        }

        $walk = [$walk[0], $walk[1], [...$walk[2], spl_object_id($object)]];
        $data = [];

        /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
        foreach ($properties->values() as $name => $value) {
            $data += [$name => $this->nested(value: $value, walk: $walk, path: PlainData::join($path, $name))];
        }

        return $data;
    }

    /**
     * @param array{string, list<string>, list<int>} $walk
     */
    private function nested(mixed $value, array $walk, string $path): mixed
    {
        if (is_array($value)) {
            $items = [];

            /** @var mixed $item Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            foreach ($value as $key => $item) {
                $items += [$key => $this->nested(value: $item, walk: $walk, path: PlainData::join($path, $key))];
            }

            return $items;
        }

        if (!is_object($value) || $value instanceof UnitEnum) {
            return $value;
        }

        if (in_array(needle: spl_object_id($value), haystack: $walk[2], strict: true)) {
            throw UnencodableDataException::referenceCycle(format: $walk[0], path: $path);
        }

        return $this->data(object: $value, walk: $walk, path: $path) ?? $value;
    }

    /**
     * @template T of object
     *
     * @param T                       $target
     * @param array<array-key, mixed> $data
     * @param list<string>            $groups
     *
     * @return T|null null when the target declares no #[Serialize]
     */
    private function apply(object $target, array $data, array $groups, string $path): ?object
    {
        $properties = SerializedProperties::of(target: $target, groups: $groups);

        if (!$properties->declared()) {
            return null;
        }

        $current = $properties->values();
        $copy = $target;

        foreach ($properties->properties() as $name => $property) {
            if (!array_key_exists($name, $data)) {
                continue;
            }

            $at = PlainData::join($path, $name);
            /** @var mixed $value Psalm reports MixedAssignment for any mixed value, even one narrowed next (E-077) */
            $value = $data[$name];

            if (is_object($current[$name]) && is_array($value)) {
                $value = $this->apply(target: $current[$name], data: $value, groups: $groups, path: $at) ?? $value;
            }

            $copy = $this->write(target: $copy, property: $property, value: $value, path: $at);
        }

        return $copy;
    }

    /**
     * @template T of object
     *
     * @param T $target
     *
     * @return T
     */
    private function write(object $target, string $property, mixed $value, string $path): object
    {
        $fit = PropertyType::fit(new ReflectionProperty($target, $property), $value);

        try {
            return $fit[0]
                ? $this->applier->applyChanges($target, [$property => $fit[1]])
                : throw PayloadMismatchException::doesNotFit(path: $path, property: $target::class . '::$' . $property, type: get_debug_type($value));
        } catch (Runtime $rejected) {
            throw PayloadMismatchException::doesNotFit(path: $path, property: $target::class . '::$' . $property, type: get_debug_type($value), previous: $rejected);
        }
    }
}
