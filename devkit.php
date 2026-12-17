<?php

declare(strict_types=1);

// KaririCode Devkit (kcode) installs the toolchain into .kcode/ and runs it
// with the configs committed at the root (ADR-007). Versions are exact,
// so every run uses the toolchain the gates were last verified with (§32).
return [
    // An application writes the data it answers with and reads the payloads it
    // receives: the lane counts the instructions of the README's order written
    // as JSON and CSV and read back, and `composer perf-cachegrind` fails when it
    // grows more than 1% (§13.4, E-078; ADR-009).
    'performance' => [
        'benchmarks' => [
            'serializer-serialize' => ['script' => 'tools/quality/lane-serialize.php'],
        ],
        'modes' => ['opcache', 'jit'],
        'tolerance' => 0.01,
        'instruction_baseline' => 'tools/quality/devkit-instructions.json',
    ],
    'quality_profile' => 'kariricode',
    'root_configs' => true,
    'tools' => [
        'phpunit' => '11.5.56',
        'phpstan' => '2.3.7',
        'phpstan/phpstan-strict-rules' => '2.1.2',
        'phpstan/phpstan-phpunit' => '2.1.4',
        'psalm' => '6.19.1',
        'php-cs-fixer' => '3.95.27',
        'infection/infection' => '0.35.10',
        'tomasvotruba/cognitive-complexity' => '1.2.0',
    ],
];
