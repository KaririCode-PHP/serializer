<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Support;

use KaririCode\Contract\SerializableData;

final class ArrayChain implements SerializableData
{
    /** @var list<self|array{}> */
    public array $children = [];
}
