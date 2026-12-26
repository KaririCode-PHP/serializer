<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use KaririCode\Serializer\Contract\Encoder;
use KaririCode\Serializer\Contract\EncoderRegistry;
use KaririCode\Serializer\Core\Encoder\CsvEncoder;
use KaririCode\Serializer\Core\Encoder\JsonEncoder;
use KaririCode\Serializer\Core\Encoder\QueryStringEncoder;
use KaririCode\Serializer\Core\Encoder\XmlEncoder;
use KaririCode\Serializer\Exception\DuplicateFormatException;
use KaririCode\Serializer\Exception\InvalidFormatNameException;
use KaririCode\Serializer\Exception\UnknownFormatException;

// ── Core: InMemoryEncoderRegistry ────────────────────────────────────
// The EncoderRegistry the engine uses unless given another.
// ─────────────────────────────────────────────────────────────────────

/**
 * Keeps encoders by format name in memory. withDefaults() registers the
 * four built-in formats (json, xml, csv, query_string); applications add
 * their own under names of their choice.
 *
 * Preconditions: an encoder names its format with a non-empty string,
 * registered once.
 *
 * Thread-safety: register before sharing; resolution only reads.
 *
 * Side effects: register() adds to the registry.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\InMemoryEncoderRegistry;
 * $registry = InMemoryEncoderRegistry::withDefaults();
 * assert($registry->has('json') && !$registry->has('unknown'));
 * assert($registry->resolve('json')->format() === 'json');
 * ```
 *
 * References: ADR-001; SPEC-002.
 *
 * @api
 */
final class InMemoryEncoderRegistry implements EncoderRegistry
{
    /** @var array<string, Encoder> */
    private array $encoders = [];

    public static function withDefaults(): self
    {
        $registry = new self();
        $registry->register(new JsonEncoder());
        $registry->register(new XmlEncoder());
        $registry->register(new CsvEncoder());
        $registry->register(new QueryStringEncoder());

        return $registry;
    }

    #[\Override]
    public function register(Encoder $encoder): void
    {
        $format = $encoder->format();

        if ($format === '') {
            throw InvalidFormatNameException::emptyFormat();
        }

        if (isset($this->encoders[$format])) {
            throw DuplicateFormatException::duplicateFormat($format);
        }

        $this->encoders[$format] = $encoder;
    }

    #[\Override]
    public function resolve(string $format): Encoder
    {
        return $this->encoders[$format] ?? throw UnknownFormatException::unknownFormat($format);
    }

    #[\Override]
    public function has(string $format): bool
    {
        return isset($this->encoders[$format]);
    }

    #[\Override]
    public function formats(): array
    {
        return array_map(strval(...), array_keys($this->encoders));
    }
}
