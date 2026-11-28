<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;

// ── Support: Duplicate ───────────────────────────────────────────────
// Two properties under one wire name, which cannot both be written.
// ─────────────────────────────────────────────────────────────────────

final class Duplicate
{
    #[Serialize(name: 'id')]
    public int $id = 1;

    #[Serialize(name: 'id')]
    public string $code = 'a';
}
