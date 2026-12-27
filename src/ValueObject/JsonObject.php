<?php

declare(strict_types=1);

namespace KaririCode\Serializer\ValueObject;

// ── Value: JsonObject ────────────────────────────────────────────────
// A JSON object, kept apart from an array.
// ─────────────────────────────────────────────────────────────────────

/**
 * Holds the members of a JSON object by name. A PHP array cannot tell {}
 * from [], or {"0":1} from [1]; this type can, so what the strict reader
 * returns keeps the shape of the text and CanonicalJson writes it back.
 *
 * Preconditions: names are the keys of $members; PHP keeps a name made
 * of digits as an integer key, which (string) turns back into the name.
 *
 * Thread-safety: immutable.
 *
 * Side effects: none.
 *
 * Example:
 *
 * ```php
 * use KaririCode\Serializer\Core\CanonicalJson;
 * use KaririCode\Serializer\ValueObject\JsonObject;
 * assert(CanonicalJson::of(['tools' => new JsonObject()]) === '{"tools":{}}');
 * assert(CanonicalJson::of(['tools' => []]) === '{"tools":[]}');
 * ```
 *
 * References: RFC 8259 §4; ADR-010; SPEC-002 §5.
 *
 * @api
 */
final readonly class JsonObject
{
    /**
     * @param array<array-key, mixed> $members
     */
    public function __construct(
        public array $members = [],
    ) {}
}
