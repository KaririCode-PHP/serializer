<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

// ── Support: Undeclared ──────────────────────────────────────────────
// An object without #[Serialize] properties.
// ─────────────────────────────────────────────────────────────────────

final class Undeclared
{
    public string $name = 'plain';
}
