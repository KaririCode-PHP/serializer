<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Configuration;

// ── Configuration: SerializerConfiguration ───────────────────────────
// The format used when a call names none, and pretty output by default.
// ─────────────────────────────────────────────────────────────────────

/**
 * Sets the format the engine uses when a call passes none (json unless
 * set) and whether serialize() asks for indented output by default
 * ('pretty' for json and xml). A call's own parameters override both.
 *
 * Preconditions: the default format is registered when the engine first
 * uses it; an unknown one throws InvalidFormatException then.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 *     new SerializerEngine(configuration: new SerializerConfiguration(defaultFormat: 'xml', prettyPrint: true));
 *
 * References: ADR-001; SPEC-001 §6.
 *
 * @api
 */
final readonly class SerializerConfiguration
{
    public function __construct(
        public string $defaultFormat = 'json',
        public bool $prettyPrint = false,
    ) {}
}
