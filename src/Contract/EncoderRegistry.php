<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Contract;

// ── Contract: EncoderRegistry ────────────────────────────────────────
// Finds the encoder of a format by its name.
// ─────────────────────────────────────────────────────────────────────

/**
 * Keeps one encoder per format name, so the engine and the processors
 * resolve a format the application names in configuration or per call.
 * Registering a format twice or under an empty name raises
 * DuplicateFormatException or InvalidFormatNameException, respectively;
 * resolving one no encoder was registered for raises UnknownFormatException.
 *
 * Preconditions: register at boot, before the registry is shared.
 *
 * Thread-safety: resolution only reads; registration writes.
 *
 * Side effects: register() adds to the registry.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Contract\EncoderRegistry;
 * use KaririCode\Serializer\Core\InMemoryEncoderRegistry;
 * $registry = InMemoryEncoderRegistry::withDefaults();
 * assert($registry instanceof EncoderRegistry);
 * assert($registry->resolve('json')->format() === 'json');
 * ```
 *
 * References: ADR-001; SPEC-001 §2.
 *
 * @api
 */
interface EncoderRegistry
{
    public function register(Encoder $encoder): void;

    public function resolve(string $format): Encoder;

    public function has(string $format): bool;

    /**
     * @return list<string>
     */
    public function formats(): array;
}
