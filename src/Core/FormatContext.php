<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Serializer\Contract\SerializationContext;
use KaririCode\Serializer\Exception\InvalidFormatException;

// ── Core: FormatContext ──────────────────────────────────────────────
// The SerializationContext the engine hands to an encoder.
// ─────────────────────────────────────────────────────────────────────

/**
 * Carries the format of one call and its parameters, and checks parameter
 * types and ranges for the encoders. The engine builds one per call: the
 * configured defaults first, the call's parameters over them.
 *
 * Preconditions: parameter names are the keys of $parameters.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none; the typed readers throw InvalidFormatException for a
 * parameter of the wrong type or out of range.
 *
 * Example:
 *
 *     $context = new FormatContext(format: 'csv', parameters: ['separator' => ';']);
 *     $context->stringParameter('separator', ','); // ';'
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
final readonly class FormatContext implements SerializationContext
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        public string $format,
        public array $parameters = [],
    ) {}

    #[\Override]
    public function hasParameter(string $name): bool
    {
        return array_key_exists($name, $this->parameters);
    }

    #[\Override]
    public function parameter(string $name, mixed $default = null): mixed
    {
        return array_key_exists($name, $this->parameters) ? $this->parameters[$name] : $default;
    }

    #[\Override]
    public function stringParameter(string $name, string $default): string
    {
        /** @var mixed $value */
        $value = $this->parameter($name, $default);

        return is_string($value) ? $value : throw $this->invalid(name: $name, expected: 'a string', given: get_debug_type($value));
    }

    #[\Override]
    public function boolParameter(string $name, bool $default): bool
    {
        /** @var mixed $value */
        $value = $this->parameter($name, $default);

        return is_bool($value) ? $value : throw $this->invalid(name: $name, expected: 'a boolean', given: get_debug_type($value));
    }

    #[\Override]
    public function intParameter(string $name, int $default, int $minimum = PHP_INT_MIN, int $maximum = PHP_INT_MAX): int
    {
        /** @var mixed $value */
        $value = $this->parameter($name, $default);

        if (!is_int($value)) {
            throw $this->invalid(name: $name, expected: 'an integer', given: get_debug_type($value));
        }

        return $value >= $minimum && $value <= $maximum
            ? $value
            : throw $this->invalid(name: $name, expected: "an integer from {$minimum} to {$maximum}", given: (string) $value);
    }

    private function invalid(string $name, string $expected, string $given): InvalidFormatException
    {
        return InvalidFormatException::invalidParameter(format: $this->format, parameter: $name, expected: $expected, given: $given);
    }
}
