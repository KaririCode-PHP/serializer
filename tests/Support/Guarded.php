<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Serializer\Attribute\Serialize;
use ValueError;

// ── Support: Guarded ─────────────────────────────────────────────────
// A property whose set hook refuses some values of its type.
// ─────────────────────────────────────────────────────────────────────

final class Guarded
{
    #[Serialize]
    public int $quantity = 1 {
        set(int $value) {
            $this->quantity = $value >= 0 ? $value : throw new ValueError('A quantity cannot be negative.');
        }
    }
}
