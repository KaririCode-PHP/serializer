<?php

declare(strict_types=1);

use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\ValueObject\JsonObject;

require $argv[1];
if (isset($argv[2])) {
    require $argv[2];
}
mt_srand(271226);

function value(int $depth): mixed
{
    $scalars = [null, false, true, 0, -0.0, 1.25, -3, 'a', 'é', '😀', '"\\', INF, NAN, 9_007_199_254_740_993];
    $kind = mt_rand(0, 4);
    if ($depth === 0 || $kind < 2) {
        return $scalars[mt_rand(0, count($scalars) - 1)];
    }
    $members = [];
    $count = mt_rand(0, 4);
    for ($i = 0; $i < $count; ++$i) {
        $members[($kind === 2 ? $i : 'k' . ($count - $i))] = value($depth - 1);
    }

    return $kind === 4 ? new JsonObject($members) : $members;
}

$hash = hash_init('sha256');
for ($i = 0; $i < 10000; ++$i) {
    $input = value(5);
    $depth = mt_rand(1, 8);
    try {
        $result = serialize(['written', CanonicalJson::of($input, $depth)]);
    } catch (Throwable $error) {
        $result = serialize([$error::class, $error->getCode(), $error->getMessage()]);
    }
    hash_update($hash, $result . "\n");
}
echo hash_final($hash), "  10000 input results\n";
