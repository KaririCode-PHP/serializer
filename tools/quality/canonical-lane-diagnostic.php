<?php

declare(strict_types=1);

use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\ValueObject\JsonObject;

require $argv[1];
spl_autoload_register(static function (string $class): void {
    $prefix = 'KaririCode\\Serializer\\';
    if (str_starts_with($class, $prefix)) {
        $path = __DIR__ . '/source/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($path)) {
            require $path;
        }
    }
}, prepend: true);
$lane = $argv[2];
$mode = $argv[3];
if (!in_array($mode, ['opcache', 'jit'], true)) {
    throw new RuntimeException('Unknown execution mode');
}
$actual = (new ReflectionClass(CanonicalJson::class))->getFileName();
if ($actual !== __DIR__ . '/source/src/Core/CanonicalJson.php') {
    throw new RuntimeException('Incorrect source ' . $actual);
}
$status = opcache_get_status(false);
if (!$status || !$status['opcache_enabled'] || ($status['jit']['on'] ?? false) !== ($mode === 'jit')) {
    throw new RuntimeException('Wrong opcache mode');
}
if ($lane === 'shallow') {
    $value = new JsonObject([
        'title' => 'é',
        'items' => [new JsonObject(['qty' => 2, 'sku' => 'A', 'price' => 12.5]), new JsonObject(['qty' => 1, 'sku' => 'B', 'price' => 3.0])],
        'paid' => false,
        '😀' => [null, true],
    ]);
    $expected = '{"items":[{"price":12.5,"qty":2,"sku":"A"},{"price":3,"qty":1,"sku":"B"}],"paid":false,"title":"é","😀":[null,true]}';
    $rounds = 1000;
} elseif ($lane === 'deep') {
    $value = 1.0;
    $expected = '1';
    for ($i = 0; $i < 512; ++$i) {
        if ($i % 2 === 0) {
            $value = new JsonObject(['é' => $value, '0' => 'tail']);
            $expected = '{"0":"tail","é":' . $expected . '}';
        } else {
            $value = [$value, -0.0];
            $expected = '[' . $expected . ',0]';
        }
    }
    $rounds = 20;
} else {
    throw new RuntimeException('Unknown lane');
}
// The optional repetition multiplier supports paired steady-pass subtraction.
$passes = (int) ($argv[4] ?? 1);
if ($passes < 1 || $passes > 2) {
    throw new RuntimeException('Expected one or two identical workload passes');
}
$rounds *= $passes;
gc_disable();
for ($i = 0; $i < $rounds; ++$i) {
    $actual = CanonicalJson::of($value);
    if ($actual !== $expected) {
        throw new RuntimeException("canonical bytes mismatch");
    }
}
echo "$lane $mode $rounds " . hash('sha256', $actual) . "\n";
