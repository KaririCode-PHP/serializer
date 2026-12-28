<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use Generator;
use KaririCode\Contract\Exception\Runtime;
use KaririCode\Contract\Inspection\PropertyChangeApplier;
use KaririCode\Contract\Inspection\PropertyInspector;
use KaririCode\Serializer\Attribute\Serialize;
use KaririCode\Serializer\Exception\InvalidAttributeException;
use KaririCode\Serializer\Exception\PayloadMismatchException;
use KaririCode\Serializer\Exception\PropertyApplicationException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\Core\Result\SerializationResult;
use ReflectionProperty;
use ReflectionReference;
use UnitEnum;

// ── Core: AttributeSerializer ────────────────────────────────────────
// Serializes objects by their #[Serialize] properties and reads payloads into copies.
// ─────────────────────────────────────────────────────────────────────

/**
 * Publishes the chosen fields of a DTO and fills a DTO from a payload, so
 * a field leaves or enters the application only where its class says so. It
 * reads an object's #[Serialize] properties through a kariricode/contract
 * PropertyInspector and serializes them under their wire names, nested
 * objects that declare #[Serialize] included; hydrate() reads the
 * target's declarations from its class (SerializedProperties::of(), so
 * its typed properties may be uninitialized) and writes the values an
 * array holds for them into a copy of the target through a
 * PropertyChangeApplier, so readonly DTOs work and the target's other
 * values stay as they are, and deserialize() reads a payload and hydrates
 * (kariricode/property-inspector ^4.0 is the suggested implementation).
 * Only declared properties are read or written, so a payload cannot set
 * a property nobody opted in (mass assignment); groups narrow
 * that further per call, and a call without groups covers every declared
 * property, grouped ones included.
 *
 * Preconditions: the object's class declares at least one #[Serialize]
 * property, or InvalidAttributeException is thrown. A value must fit its
 * property without coercion (PropertyType; a backed enum property takes
 * a case's value) or PayloadMismatchException names the payload path.
 * A Runtime failure in the applier raises PropertyApplicationException
 * with its cause; other hook exception families propagate unchanged. A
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
        $depth = (new FormatContext($format, $parameters))->intParameter(name: 'depth', default: 512, minimum: 1, maximum: 2_147_483_647);
        $data = $this->data(object: $object, walk: [$format, $groups], depth: $depth)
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
     * deserialized, sanitized and validated a payload. The map must be
     * finite; a repeated active reference/target pair is refused rather
     * than traversed indefinitely.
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
        return $this->complete($this->apply(target: $target, data: $data, groups: $groups, path: ''), $groups)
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
     * @param array{string, list<string>} $walk format and selected groups
     * @return array<array-key, mixed>|null null when the object declares no #[Serialize]
     */
    private function data(object $object, array $walk, int $depth): ?array
    {
        $properties = $this->inspect($object, $walk[1]);

        if (!$properties->declared()) {
            return null;
        }

        return $this->collect(data: $properties->values(), walk: $walk, depth: $depth, root: spl_object_id($object));
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array{string, list<string>} $walk
     * @return array<array-key, mixed>
     */
    private function collect(array $data, array $walk, int $depth, int $root): array
    {
        /** @var list<array{array<array-key, mixed>, list<array-key>, int, array<array-key, mixed>, ?int, array-key}> $parents */
        $parents = [];
        $keys = array_keys($data);
        $cursor = 0;
        $path = new KeyPath();
        $plain = [];
        /** @var array<int, true> $ids */
        $ids = [$root => true];

        while (true) {
            if ($cursor === count($keys)) {
                if ($parents === []) {
                    return $plain;
                }

                $completed = $plain;
                [$data, $keys, $cursor, $plain, $owner, $key] = array_pop($parents);
                $path->leave();
                if ($owner !== null) {
                    unset($ids[$owner]);
                }
                $plain[$key] = $completed;
                continue;
            }

            $key = $keys[$cursor++];
            /** @var mixed $value Psalm reports MixedAssignment for narrowed mixed values (E-077) */
            $value = $data[$key];
            $branch = $this->branch(value: $value, walk: $walk, place: [$path, $key], ids: $ids);
            if ($branch === null) {
                $plain += [$key => $value];
                continue;
            }

            if (count($parents) + 2 > $depth) {
                throw UnencodableDataException::nestsTooDeep(format: $walk[0], path: $path->to($key), depth: $depth);
            }

            [$child, $owner] = $branch;
            $parents[] = [$data, $keys, $cursor, $plain, $owner, $key];
            $data = $child;
            $keys = array_keys($data);
            $cursor = 0;
            $path->enter($key);
            $plain = [];
        }
    }

    /**
     * @param array{string, list<string>} $walk
     * @param array{KeyPath, array-key} $place the path of the container and the key in it
     * @param array<int, true> $ids
     * @return array{array<array-key, mixed>, ?int}|null
     */
    private function branch(mixed $value, array $walk, array $place, array &$ids): ?array
    {
        if (is_array($value)) {
            return [$value, null];
        }

        if (!is_object($value) || $value instanceof UnitEnum) {
            return null;
        }

        $id = spl_object_id($value);
        if (isset($ids[$id])) {
            throw UnencodableDataException::referenceCycle(format: $walk[0], path: $place[0]->to($place[1]));
        }

        $properties = $this->inspect($value, $walk[1]);
        if (!$properties->declared()) {
            return null;
        }

        $ids[$id] = true;

        return [$properties->values(), $id];
    }

    /**
     * @template T of object
     * @param Generator<int, array{object, array<array-key, mixed>, string, ?string, string}, ?object, T|null> $root
     * @param list<string> $groups
     * @return T|null null when the target declares no #[Serialize]
     */
    private function complete(Generator $root, array $groups): ?object
    {
        $frame = $root;
        /** @var list<array{Generator<int, array{object, array<array-key, mixed>, string, ?string, string}, ?object, ?object>, ?string}> $parents */
        $parents = [];
        /** @var array<string, true> $active */
        $active = [];

        while (true) {
            $next = $frame->current();
            if ($next === null) {
                if ($parents === []) {
                    return $root->getReturn();
                }

                $completed = $frame->getReturn();
                [$frame, $owner] = array_pop($parents);
                if ($owner !== null) {
                    unset($active[$owner]);
                }
                $frame->send($completed);
                continue;
            }

            [$child, $payload, $at, $identity, $property] = $next;
            if ($identity !== null) {
                $this->claimHydration(identity: $identity, path: $at, property: $property, active: $active);
            }
            $parents[] = [$frame, $identity];
            $frame = $this->apply(target: $child, data: $payload, groups: $groups, path: $at);
        }
    }

    /**
     * @template T of object
     * @param T $target
     * @param array<array-key, mixed> $data
     * @param list<string> $groups
     * @return Generator<int, array{object, array<array-key, mixed>, string, ?string, string}, ?object, T|null>
     */
    private function apply(object $target, array $data, array $groups, string $path): Generator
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
                $reference = ReflectionReference::fromArrayElement($data, $name);
                $identity = $reference === null ? null : spl_object_id($current[$name]) . ':' . bin2hex($reference->getId());
                $nested = yield [$current[$name], $value, $at, $identity, $target::class . '::$' . $property];
                $value = $nested ?? $value;
            }

            $copy = $this->write(target: $copy, property: $property, value: $value, path: $at);
        }

        return $copy;
    }

    /**
     * @param array<string, true> $active
     */
    private function claimHydration(string $identity, string $path, string $property, array &$active): void
    {
        if (isset($active[$identity])) {
            throw PayloadMismatchException::doesNotFit(path: $path, property: $property, type: 'array');
        }

        $active[$identity] = true;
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

        if (!$fit[0]) {
            throw PayloadMismatchException::doesNotFit(path: $path, property: $target::class . '::$' . $property, type: get_debug_type($value));
        }

        try {
            return $this->applier->applyChanges($target, [$property => $fit[1]]);
        } catch (Runtime $rejected) {
            throw PropertyApplicationException::failed(path: $path, property: $target::class . '::$' . $property, previous: $rejected);
        }
    }
}
