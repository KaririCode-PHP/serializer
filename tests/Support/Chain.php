<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Contract\SerializableData;

// ── Support: Chain ───────────────────────────────────────────────────
// A SerializableData that can point at itself, to make a cycle.
// ─────────────────────────────────────────────────────────────────────

final class Chain implements SerializableData
{
    public ?self $next = null;

    public string $name = 'link';
}
