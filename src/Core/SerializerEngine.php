<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Core;

use Closure;
use KaririCode\Serializer\Configuration\SerializerConfiguration;
use KaririCode\Serializer\Contract\EncoderRegistry;
use KaririCode\Serializer\Event\Operation;
use KaririCode\Serializer\Event\SerializationCompletedEvent;
use KaririCode\Serializer\Event\SerializationStartedEvent;
use KaririCode\Serializer\Core\Result\SerializationResult;

// ── Core: SerializerEngine ───────────────────────────────────────────
// Writes data as a payload of a format and reads payloads back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Resolves the encoder of a format (the call's, or the configured
 * default), checks the data with PlainData, and lets the encoder write
 * it; deserialize() lets the encoder read a payload into an array. The
 * call's parameters reach the encoder through a FormatContext, over the
 * configured defaults. The observer receives a SerializationStartedEvent
 * and a SerializationCompletedEvent per call that reaches its encoder.
 *
 * Preconditions: the format is registered, or InvalidFormatException is
 * thrown before any event; 'depth' (512 unless set, 1 to 2147483647)
 * bounds the nesting of the data serialize() accepts.
 *
 * Thread-safety: immutable; the registry is read, never written.
 *
 * Side effects: the observer is called twice per call.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * $engine = new SerializerEngine();
 * assert($engine->serialize(['id' => 7, 'tags' => ['a', 'b']], 'json')->payload === '{"id":7,"tags":["a","b"]}');
 * assert($engine->deserialize("id,name\r\n7,Ana\r\n", 'csv') === [['id' => '7', 'name' => 'Ana']]);
 * ```
 *
 * References: ADR-001; ADR-002; ADR-006; SPEC-001.
 *
 * @api
 */
final readonly class SerializerEngine
{
    public EncoderRegistry $registry;

    public SerializerConfiguration $configuration;

    private ?Closure $observer;

    public function __construct(
        ?EncoderRegistry $registry = null,
        ?SerializerConfiguration $configuration = null,
        ?Closure $observer = null,
    ) {
        $this->registry = $registry ?? InMemoryEncoderRegistry::withDefaults();
        $this->configuration = $configuration ?? new SerializerConfiguration();
        $this->observer = $observer;
    }

    /**
     * @param array<array-key, mixed> $data
     * @param array<string, mixed>    $parameters
     */
    public function serialize(array $data, ?string $format = null, array $parameters = []): SerializationResult
    {
        $format ??= $this->configuration->defaultFormat;
        $encoder = $this->registry->resolve($format);
        $defaults = $this->configuration->prettyPrint ? ['pretty' => true] : [];
        $context = new FormatContext(format: $format, parameters: [...$defaults, ...$parameters]);
        $plain = PlainData::of(data: $data, format: $format, depth: $context->intParameter(name: 'depth', default: 512, minimum: 1, maximum: 2_147_483_647));

        $startedAt = $this->start($format, Operation::Serialize);
        $result = new SerializationResult(data: $data, payload: $encoder->encode($plain, $context), format: $format);
        $this->complete(result: $result, operation: Operation::Serialize, startedAt: $startedAt);

        return $result;
    }

    /**
     * @param array<string, mixed> $parameters
     *
     * @return array<array-key, mixed>
     */
    public function deserialize(string $payload, ?string $format = null, array $parameters = []): array
    {
        $format ??= $this->configuration->defaultFormat;
        $encoder = $this->registry->resolve($format);

        $startedAt = $this->start($format, Operation::Deserialize);
        $data = $encoder->decode($payload, new FormatContext(format: $format, parameters: $parameters));
        $this->complete(result: new SerializationResult(data: $data, payload: $payload, format: $format), operation: Operation::Deserialize, startedAt: $startedAt);

        return $data;
    }

    private function start(string $format, Operation $operation): int
    {
        if ($this->observer !== null) {
            ($this->observer)(new SerializationStartedEvent(format: $format, operation: $operation, timestamp: microtime(true)));
        }

        return hrtime(true);
    }

    private function complete(SerializationResult $result, Operation $operation, int $startedAt): void
    {
        if ($this->observer !== null) {
            ($this->observer)(new SerializationCompletedEvent(result: $result, operation: $operation, durationMs: (hrtime(true) - $startedAt) / 1_000_000));
        }
    }
}
