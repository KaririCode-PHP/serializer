<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use ArrayAccess;
use Countable;

// ── Support: Typed ───────────────────────────────────────────────────
// One property per kind of type a deserialized value is checked against.
// ─────────────────────────────────────────────────────────────────────

final class Typed extends TypedBase
{
    public int $int = 0;

    public float $float = 0.0;

    public string $string = '';

    public bool $bool = false;

    public true $true = true;

    public false $false = false;

    /** @var array<array-key, mixed> */
    public array $array = [];

    /** @var iterable<mixed> */
    public iterable $iterable = [];

    public ?object $object = null;

    public mixed $mixed = null;

    public ?int $nullable = null;

    public null $null = null;

    public int|string $union = 0;

    public Plan $plan = Plan::Free;

    public Level $level = Level::Low;

    public ?self $self = null;

    public ?parent $parent = null;

    public ?Address $address = null;

    /** @var (Countable&ArrayAccess<array-key, mixed>)|null */
    public (Countable&ArrayAccess)|null $dnf = null;

    /** @phpstan-ignore missingType.property (untyped on purpose) */
    public $untyped;

    public int $hooked = 0 {
        set(int|string $value) {
            $this->hooked = (int) $value;
        }
    }
}
