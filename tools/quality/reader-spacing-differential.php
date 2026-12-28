<?php

declare(strict_types=1);

use KaririCode\Serializer\Core\StrictJsonReader;

require $argv[1];
if (isset($argv[2])) {
    require $argv[2];
}
mt_srand(241226);
$spaces = ['', ' ', "\t", "\r\n", " \n\t"];
$templates = [
    ['[', '0', ',', '{', '"a"', ':', '-0.0', '}', ',', '2', ']'],
    ['{', '"é"', ':', '[', '1e2', ',', 'true', ',', 'false', ',', 'null', ',', '"a,b"', ']', ',', '"b"', ':', '{', '}', '}'],
    ['{', '"a"', ':', '1', ',', '"a"', ':', '2', '}'],
    ['[', '1', ',', ']'],
    ['{', '"a"', ':', '[', '1e400', ']', '}'],
    ['0'],
];
$hash = hash_init('sha256');
for ($i = 0; $i < 10000; ++$i) {
    $tokens = $templates[$i % count($templates)];
    $json = $spaces[mt_rand(0, 4)];
    foreach ($tokens as $token) {
        $json .= $token . $spaces[mt_rand(0, 4)];
    }
    foreach ([false, true] as $observed) {
        try {
            $value = $observed ? StrictJsonReader::readObserved($json, strlen($json), 100) : StrictJsonReader::read($json);
            $result = serialize($value);
        } catch (Throwable $error) {
            $result = serialize([$error::class, $error->getCode(), $error->getMessage()]);
        }
        hash_update($hash, $result . "\n");
    }
}
echo hash_final($hash), "  20000 input-mode results\n";
