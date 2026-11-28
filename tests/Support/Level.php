<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

// ── Support: Level ───────────────────────────────────────────────────
// An int-backed enum, written as its value.
// ─────────────────────────────────────────────────────────────────────

enum Level: int
{
    case Low = 1;
    case High = 2;
}
