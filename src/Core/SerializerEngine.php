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
use KaririCode\Serializer\ValueObject\PlainDataSnapshot;

// ── Core: SerializerEngine ───────────────────────────────────────────
// Writes data as a payload of a format and reads payloads back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Turns an application's data into the text of a format and reads such
 * text back, so answers, exports and requests go through one call and data
 * that a format cannot hold is refused. It resolves the encoder of the
 * format (the call's, or the configured default), checks the data with
 * PlainData, and lets the encoder write it; deserialize() lets the encoder read a payload into an array. The
 * call's parameters reach the encoder through a FormatContext, over the
 * configured defaults. The observer receives a SerializationStartedEvent
 * and a SerializationCompletedEvent for each successful call when configured.
 *
 * Preconditions: the format is registered, or UnknownFormatException is
 * thrown before any event; 'depth' (512 unless set, 1 to 2147483647)
 * bounds the nesting of the data serialize() accepts.
 *
 * Thread-safety: immutable; the registry is read, never written.
 *
 * Side effects: with an observer, successful calls emit both events; failed
 * calls may emit only the started event or neither. Without an observer,
 * no events are emitted.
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
        $snapshot = PlainDataSnapshot::writing(data: $data, format: $format, depth: $context->intParameter(name: 'depth', default: 512, minimum: 1, maximum: 2_147_483_647));

        $startedAt = $this->observer === null ? 0 : $this->start($format, Operation::Serialize);
        $result = new SerializationResult(data: $snapshot, payload: $encoder->encode($snapshot->data, $context), format: $format);
        if ($this->observer !== null) {
            $this->complete(result: $result, operation: Operation::Serialize, startedAt: $startedAt);
        }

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

        $startedAt = $this->observer === null ? 0 : $this->start($format, Operation::Deserialize);
        $data = $encoder->decode($payload, new FormatContext(format: $format, parameters: $parameters));
        if ($this->observer !== null) {
            $snapshot = PlainDataSnapshot::decoded(data: $data, format: $format, depth: self::snapshotDepth($parameters['depth'] ?? null));
            $this->complete(result: new SerializationResult(data: $snapshot, payload: $payload, format: $format), operation: Operation::Deserialize, startedAt: $startedAt);
        }

        return $data;
    }

    private static function snapshotDepth(mixed $depth): int
    {
        return is_int($depth) && $depth > 512 && $depth <= 2_147_483_647 ? $depth : 512;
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
