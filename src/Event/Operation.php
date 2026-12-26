<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Event;

// ── Event: Operation ─────────────────────────────────────────────────
// Which direction an event's call went: data to payload or back.
// ─────────────────────────────────────────────────────────────────────

/**
 * Tells an observer whether the call behind an event wrote a payload
 * (Serialize) or read one (Deserialize), so one listener can measure
 * both directions apart.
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
 * use KaririCode\Serializer\Event\Operation;
 * use KaririCode\Serializer\Event\SerializationStartedEvent;
 * $operations = [];
 * $engine = new SerializerEngine(observer: static function (object $event) use (&$operations): void {
 *     if ($event instanceof SerializationStartedEvent) {
 *         $operations[] = $event->operation;
 *     }
 * });
 * $engine->serialize(['id' => 7], 'json');
 * $engine->deserialize('{"id":7}', 'json');
 * assert($operations === [Operation::Serialize, Operation::Deserialize]);
 * ```
 *
 * References: ADR-006; ARFA 1.3 P5 and E-003 (pure: nothing reads a backing value).
 *
 * @api
 */
enum Operation
{
    case Serialize;
    case Deserialize;
}
