<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Exception\UnsupportedInputException;

// ── Integration: DeserializationProcessor ────────────────────────────
// A step that reads a payload into the array the next steps work on.
// ─────────────────────────────────────────────────────────────────────

/**
 * Reads payloads of one fixed format behind the kariricode/contract
 * Processor port: the first step of a pipeline that receives a request
 * body and hands the next steps (sanitizer, validator, transformer) an
 * array.
 *
 * Preconditions: process() takes a string; anything else throws
 * UnsupportedInputException. A null format means the engine's default.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond the engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Integration\DeserializationProcessor;
 * $processor = new DeserializationProcessor(new SerializerEngine(), 'json');
 * assert($processor->process('{"id":7}') === ['id' => 7]);
 * ```
 *
 * References: kariricode/contract Processor; ADR-006.
 *
 * @api
 */
final readonly class DeserializationProcessor implements Processor
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        private SerializerEngine $engine,
        private ?string $format = null,
        private array $parameters = [],
    ) {}

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function process(mixed $input): array
    {
        if (!is_string($input)) {
            throw UnsupportedInputException::notAString(get_debug_type($input));
        }

        return $this->engine->deserialize(payload: $input, format: $this->format, parameters: $this->parameters);
    }
}
