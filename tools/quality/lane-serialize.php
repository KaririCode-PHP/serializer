<?php

declare(strict_types=1);

/*
 * The workload of the lane serializer-serialize, for kcode perf:cachegrind
 * (Specification 4.8.1 §13.4, E-078): an application writes the data it
 * answers with, and reads the payloads it receives, on the requests it
 * serves. Devkit passes the number of passes in $argv[1] and counts the
 * instructions of one steady pass. A pass writes the README's order 1,000
 * times as JSON and its items as CSV, and reads the JSON back. It reads every
 * result (E-094), and a run whose count of items read back differs from the
 * expected one fails (ADR-009).
 */

use KaririCode\Serializer\Core\SerializerEngine;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

// The cycle collector runs when its root buffer fills, at sizes unrelated to the
// serializer, and would move a count from one run to the next (§13.4).
gc_disable();

const LANE_ORDERS = 1_000;

$engine = new SerializerEngine();
$order = [
    'id' => 1001,
    'customer' => ['name' => 'José', 'cnpj' => '12.ABC.345/01DE-35'],
    'items' => [
        ['sku' => 'A-1', 'qty' => 2, 'price' => 12.5],
        ['sku' => 'B-2', 'qty' => 1, 'price' => 3.0],
    ],
    'paid' => false,
];

$passes = (int) ($argv[1] ?? 1);
$items = 0;
for ($pass = 0; $pass < $passes; ++$pass) {
    for ($i = 0; $i < LANE_ORDERS; ++$i) {
        $json = $engine->serialize($order, 'json')->payload;
        $csv = $engine->serialize($order['items'], 'csv')->payload;
        $read = $engine->deserialize($json, 'json');
        $items += is_array($read['items'] ?? null) && str_starts_with($csv, "sku,qty,price\r\n") ? count($read['items']) : 0;
    }
}

if ($items !== $passes * LANE_ORDERS * 2) {
    fwrite(STDERR, sprintf("The lane read back %d of %d items.\n", $items, $passes * LANE_ORDERS * 2));
    exit(1);
}
