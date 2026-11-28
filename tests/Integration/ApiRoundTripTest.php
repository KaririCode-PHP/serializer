<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Integration;

use KaririCode\Contract\Processor\Processor;
use KaririCode\Serializer\Core\AttributeSerializer;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Event\Operation;
use KaririCode\Serializer\Event\SerializationCompletedEvent;
use KaririCode\Serializer\Integration\DeserializationProcessor;
use KaririCode\Serializer\Integration\SerializationProcessor;
use KaririCode\Serializer\Tests\Support\Address;
use KaririCode\Serializer\Tests\Support\Customer;
use KaririCode\Serializer\Tests\Support\Plan;
use KaririCode\Serializer\Tests\Support\ReflectionApplier;
use KaririCode\Serializer\Tests\Support\ReflectionInspector;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Integration: ApiRoundTripTest ────────────────────────────────────
// A request body read, checked and turned into a DTO; the DTO written in each format.
// ─────────────────────────────────────────────────────────────────────

#[CoversNothing]
final class ApiRoundTripTest extends TestCase
{
    #[Test]
    public function aRequestBodyBecomesADtoThroughAPipeline(): void
    {
        $engine = new SerializerEngine();
        $trim = new class implements Processor {
            public function process(mixed $input): mixed
            {
                return is_array($input) ? array_map(static fn(mixed $value): mixed => is_string($value) ? trim($value) : $value, $input) : $input;
            }
        };
        $steps = [new DeserializationProcessor(engine: $engine, format: 'json'), $trim];
        /** @var mixed $data */
        $data = array_reduce($steps, static fn(mixed $carry, Processor $step): mixed => $step->process($carry), '{"name":"  Bia  ","plan":"pro","age":41,"e-mail":"x@example.org","passwordHash":"x"}');
        self::assertIsArray($data);

        $serializer = new AttributeSerializer(engine: $engine, inspector: new ReflectionInspector(), applier: new ReflectionApplier());
        $customer = $serializer->hydrate(data: $data, target: new Customer(), groups: ['create']);

        self::assertSame(['Bia', Plan::Pro, 41, '', 'never serialized'], [$customer->name, $customer->plan, $customer->age, $customer->email, $customer->passwordHash]);
    }

    #[Test]
    public function aDtoIsWrittenInEveryFormatAndReadBack(): void
    {
        $sizes = [];
        $engine = new SerializerEngine(observer: static function (object $event) use (&$sizes): void {
            if ($event instanceof SerializationCompletedEvent && $event->operation === Operation::Serialize) {
                $sizes[$event->result->format] = $event->result->payloadSize();
            }
        });
        $serializer = new AttributeSerializer(engine: $engine, inspector: new ReflectionInspector(), applier: new ReflectionApplier());
        $address = new Address(city: 'São Paulo', zip: '01310-100', note: 'a & b <c>');

        foreach (['json', 'xml', 'query_string'] as $format) {
            $payload = $serializer->serialize($address, $format, ['admin'])->payload;
            $copy = $serializer->deserialize(payload: $payload, target: new Address(), format: $format, groups: ['admin']);

            self::assertEquals($address, $copy, $format);
        }

        self::assertSame(['json', 'xml', 'query_string'], array_keys($sizes));
        self::assertGreaterThan($sizes['json'], $sizes['xml']);
    }

    #[Test]
    public function anExportIsWrittenForSpreadsheetsAndReadBack(): void
    {
        $engine = new SerializerEngine();
        $export = new SerializationProcessor(engine: $engine, format: 'csv', parameters: ['bom' => true, 'escape_formulas' => true, 'separator' => ';']);
        $rows = [
            ['sku' => 'A-1', 'name' => 'Cabo, 2 m', 'formula' => '=HYPERLINK("http://x")', 'price' => 12.5],
            ['sku' => 'B-2', 'name' => "Linha 1\nLinha 2", 'formula' => 'safe', 'price' => 3.0],
        ];

        $csv = $export->process($rows);

        self::assertStringStartsWith("\u{FEFF}sku;name;formula;price\r\n", $csv);
        self::assertSame(
            [
                ['sku' => 'A-1', 'name' => 'Cabo, 2 m', 'formula' => '\'=HYPERLINK("http://x")', 'price' => '12.5'],
                ['sku' => 'B-2', 'name' => "Linha 1\nLinha 2", 'formula' => 'safe', 'price' => '3.0'],
            ],
            $export->deserialize($csv),
        );
    }
}
