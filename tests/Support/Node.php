<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;

// ── Support: Node ────────────────────────────────────────────────────
// A mutable DTO that can reference itself, to make a cycle.
// ─────────────────────────────────────────────────────────────────────

final class Node
{
    #[Serialize]
    public string $label = 'node';

    #[Serialize]
    public ?Node $next = null;

    /** @var list<mixed> */
    #[Serialize]
    public array $children = [];
}
