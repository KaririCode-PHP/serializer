<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

// ── Support: Plan ────────────────────────────────────────────────────
// A string-backed enum, written as its value.
// ─────────────────────────────────────────────────────────────────────

enum Plan: string
{
    case Free = 'free';
    case Pro = 'pro';
}
