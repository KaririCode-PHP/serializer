<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use BackedEnum;
use ReflectionEnum;
use ReflectionIntersectionType;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;

// ── Core: PropertyType ───────────────────────────────────────────────
// Decides whether a deserialized value fits a property without coercion.
// ─────────────────────────────────────────────────────────────────────

/**
 * Checks a value against the type a property accepts on assignment (its
 * set hook's parameter, or its declared type) the way strict_types would:
 * an int fits int and float, a string fits string and nothing else, a
 * class type takes its instances. A backed enum type also takes a value
 * of its backing type that names a case, and returns the case. Reflection
 * writes in coercive mode, so without this check "false" would set a bool
 * property to true and "1e3" an int property to 1000.
 *
 * Preconditions: the property exists and is not static.
 *
 * Thread-safety: stateless.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\PropertyType;
 * final class CustomerExample { public int $age = 41; }
 * $property = new ReflectionProperty(CustomerExample::class, 'age');
 * assert(PropertyType::fit($property, '41') === [false, '41']);
 * assert(PropertyType::fit($property, 41) === [true, 41]);
 * ```
 *
 * References: PHP RFC "Scalar Type Hints v5" (strict mode); PHP RFC "Property hooks"; ADR-003.
 *
 * @api
 */
final class PropertyType
{
    /**
     * @return array{bool, mixed} whether the value fits, and the value to assign
     */
    public static function fit(ReflectionProperty $property, mixed $value): array
    {
        $type = $property->getSettableType();

        if ($type === null) {
            return [true, $value];
        }

        return $value === null ? [$type->allowsNull(), null] : self::type(type: $type, value: $value, class: $property->getDeclaringClass()->getName());
    }

    /**
     * @param class-string $class the class that declares the property
     *
     * @return array{bool, mixed}
     */
    private static function type(ReflectionType $type, mixed $value, string $class): array
    {
        if ($type instanceof ReflectionNamedType) {
            return self::named(type: $type, value: $value, class: $class);
        }

        if ($type instanceof ReflectionIntersectionType) {
            $fits = array_all($type->getTypes(), static fn(ReflectionType $member): bool => self::type(type: $member, value: $value, class: $class)[0]);

            return [$fits, $value];
        }

        $members = $type instanceof ReflectionUnionType ? $type->getTypes() : [];

        foreach ($members as $member) {
            $fit = self::type(type: $member, value: $value, class: $class);

            if ($fit[0]) {
                return $fit;
            }
        }

        return [false, $value];
    }

    /**
     * @param class-string $class
     *
     * @return array{bool, mixed}
     */
    private static function named(ReflectionNamedType $type, mixed $value, string $class): array
    {
        // getSettableType() names a nullable type with its '?' ("?int"), getType() without.
        $name = ltrim($type->getName(), '?');

        if ($type->isBuiltin()) {
            return [self::builtin(name: $name, value: $value), $value];
        }

        $name = match ($name) {
            'self' => $class,
            'parent' => (string) get_parent_class($class),
            default => $name,
        };

        if ($value instanceof $name) {
            return [true, $value];
        }

        return is_subclass_of($name, BackedEnum::class) ? self::enumCase(enum: $name, value: $value) : [false, $value];
    }

    private static function builtin(string $name, mixed $value): bool
    {
        return match ($name) {
            'mixed' => true,
            'int' => is_int($value),
            'float' => is_float($value) || is_int($value),
            'string' => is_string($value),
            'bool' => is_bool($value),
            'true' => $value === true,
            'false' => $value === false,
            'array' => is_array($value),
            'iterable' => is_iterable($value),
            'object' => is_object($value),
            default => false,
        };
    }

    /**
     * @param class-string<BackedEnum> $enum
     *
     * @return array{bool, mixed}
     */
    private static function enumCase(string $enum, mixed $value): array
    {
        $backing = (string) (new ReflectionEnum($enum))->getBackingType();
        $case = ($backing === 'int' && is_int($value)) || ($backing === 'string' && is_string($value)) ? $enum::tryFrom($value) : null;

        return $case === null ? [false, $value] : [true, $case];
    }
}
