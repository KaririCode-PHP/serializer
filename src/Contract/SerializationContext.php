<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Contract;

// ── Contract: SerializationContext ───────────────────────────────────
// What an encoder may read besides the data: its format and parameters.
// ─────────────────────────────────────────────────────────────────────

/**
 * Gives an encoder the name of the format being written or read and the
 * parameters of this call, with readers that check a parameter's type
 * and range. A parameter of the wrong type or out of range is the
 * application's mistake: the typed readers throw InvalidFormatException
 * instead of letting an encoder cast it.
 *
 * Preconditions: parameter names are strings; a parameter that is absent
 * takes the default the encoder passes.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Contract\SerializationContext;
 * use KaririCode\Serializer\Core\FormatContext;
 * $context = new FormatContext('csv', ['header' => false]);
 * assert($context instanceof SerializationContext);
 * assert($context->boolParameter('header', true) === false);
 * ```
 *
 * References: ADR-001; SPEC-001 §4.
 *
 * @api
 */
interface SerializationContext
{
    public string $format { get; }

    /** @var array<string, mixed> */
    public array $parameters { get; }

    public function hasParameter(string $name): bool;

    public function parameter(string $name, mixed $default = null): mixed;

    public function stringParameter(string $name, string $default): string;

    public function boolParameter(string $name, bool $default): bool;

    public function intParameter(string $name, int $default, int $minimum = PHP_INT_MIN, int $maximum = PHP_INT_MAX): int;
}
