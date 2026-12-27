<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Event;

// ── Event: SerializationStartedEvent ─────────────────────────────────
// Announces a call before its encoder runs.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells the observer which format a call is about to write or read, in
 * which direction, and when (Unix time in seconds, with microseconds).
 * It carries no data and no payload.
 *
 * Preconditions: none.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\SerializerEngine;
 * use KaririCode\Serializer\Event\SerializationStartedEvent;
 * $events = [];
 * $engine = new SerializerEngine(observer: static function (object $event) use (&$events): void { $events[] = $event; });
 * $engine->serialize(['id' => 7], 'json');
 * assert($events[0] instanceof SerializationStartedEvent && $events[0]->format === 'json');
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5.
 *
 * @api
 */
final readonly class SerializationStartedEvent
{
    public function __construct(
        public string $format,
        public Operation $operation,
        public float $timestamp,
    ) {}
}
