<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Contract\Serializer\Serializer;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Exception\UnsupportedInputException;

// ── Integration: SerializationProcessor ──────────────────────────────
// A serialization step for kariricode/processor-pipeline and other contract consumers.
// ─────────────────────────────────────────────────────────────────────

/**
 * Serializes arrays to one fixed format behind the kariricode/contract
 * ports: as a Processor it turns the array a pipeline carries into its
 * payload (the last step before output); as a Serializer it also reads
 * payloads of that format back into arrays.
 *
 * Preconditions: process() and serialize() take arrays; anything else
 * throws UnsupportedInputException. A null format means the engine's
 * default.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none beyond the engine's observer.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Integration\SerializationProcessor;
 * $processor = new SerializationProcessor(new SerializerEngine(), 'json');
 * assert($processor->process(['id' => 7]) === '{"id":7}');
 * ```
 *
 * References: kariricode/contract Processor and Serializer; ADR-006.
 *
 * @api
 */
final readonly class SerializationProcessor implements Processor, Serializer
{
    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        private SerializerEngine $engine,
        private ?string $format = null,
        private array $parameters = [],
    ) {}

    #[\Override]
    public function process(mixed $input): string
    {
        return $this->serialize($input);
    }

    #[\Override]
    public function serialize(mixed $input): string
    {
        if (!is_array($input)) {
            throw UnsupportedInputException::notAnArray(get_debug_type($input));
        }

        return $this->engine->serialize(data: $input, format: $this->format, parameters: $this->parameters)->payload;
    }

    /**
     * @return array<array-key, mixed>
     */
    #[\Override]
    public function deserialize(string $data): array
    {
        return $this->engine->deserialize(payload: $data, format: $this->format, parameters: $this->parameters);
    }
}
