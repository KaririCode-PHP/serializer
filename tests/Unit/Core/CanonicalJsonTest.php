<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use DateTimeImmutable;
use JsonException;
use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\Core\StrictJsonReader;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\Tests\Support\Level;
use KaririCode\Serializer\ValueObject\JsonObject;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

// ── Unit: CanonicalJsonTest ──────────────────────────────────────────
// One text per JSON value, as RFC 8785 defines it.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(CanonicalJson::class)]
#[CoversClass(JsonObject::class)]
final class CanonicalJsonTest extends TestCase
{
    /**
     * @return iterable<string, array{array<array-key, mixed>|bool|float|int|JsonObject|string|null, string}>
     */
    public static function written(): iterable
    {
        yield 'names sorted at every level' => [new JsonObject(['b' => 1, 'a' => new JsonObject(['d' => 2, 'c' => 3])]), '{"a":{"c":3,"d":2},"b":1}'];
        yield 'a map is an object' => [['b' => 1, 'a' => 2], '{"a":2,"b":1}'];
        yield 'a list keeps its order' => [[3, 1, 2], '[3,1,2]'];
        yield 'suspended mixed containers resume every sibling' => [new JsonObject(['d' => [true, false], 'a' => [1, new JsonObject(['z' => 3, 'a' => []]), 2], 'b' => new JsonObject(), 'c' => null]), '{"a":[1,{"a":[],"z":3},2],"b":{},"c":null,"d":[true,false]}'];
        yield 'an empty object' => [new JsonObject(), '{}'];
        yield 'an empty array' => [[], '[]'];
        yield 'an object whose names look like positions' => [new JsonObject(['a', 'b']), '{"0":"a","1":"b"}'];
        yield 'names made of digits sorted as text' => [[9 => 'nine', 10 => 'ten', 1 => 'one'], '{"1":"one","10":"ten","9":"nine"}'];
        yield 'a name before the longer one it starts' => [['ab' => 1, 'a' => 2], '{"a":2,"ab":1}'];
        yield 'names sorted by their UTF-16 units' => [
            ["\u{20AC}" => 'euro', "\r" => 'return', "\u{FB33}" => 'dalet', '1' => 'one', "\u{1F600}" => 'face', "\u{80}" => 'control', "\u{F6}" => 'o'],
            "{\"\\r\":\"return\",\"1\":\"one\",\"\u{80}\":\"control\",\"\u{F6}\":\"o\",\"\u{20AC}\":\"euro\",\"\u{1F600}\":\"face\",\"\u{FB33}\":\"dalet\"}",
        ];
        yield 'the literals' => [[true, false, null], '[true,false,null]'];
        yield 'a string at the root' => ['é', '"é"'];
        yield 'null at the root' => [null, 'null'];
        yield 'control characters escaped the short way or in lower case' => ["\x00\x08\t\n\x0B\x0C\r\x1F\x7F", "\"\\u0000\\b\\t\\n\\u000b\\f\\r\\u001f\x7F\""];
        yield 'only the quote and the backslash escaped besides' => ["\"\\/\u{2028}\u{2029}😀", "\"\\\"\\\\/\u{2028}\u{2029}😀\""];
        yield 'escapes in a name' => [["a\"\n" => 1], '{"a\"\n":1}'];
        yield 'integers up to 2^53' => [[9_007_199_254_740_991, -9_007_199_254_740_992, 0, 100], '[9007199254740991,-9007199254740992,0,100]'];
        yield 'larger integers whose digits a double keeps' => [[9_007_199_254_740_994, 1_766_400_000_000_000_000, 1_152_921_504_606_847_000], '[9007199254740994,1766400000000000000,1152921504606847000]'];
        yield 'floats as ECMAScript writes them' => [[1.0, -0.0, 1e21, 1e-7, 333333333.33333329], '[1,0,1e+21,1e-7,333333333.3333333]'];
    }

    /**
     * @param array<array-key, mixed>|bool|float|int|JsonObject|string|null $value
     */
    #[Test]
    #[DataProvider('written')]
    public function aValueHasOneText(JsonObject|array|string|int|float|bool|null $value, string $json): void
    {
        self::assertSame($json, CanonicalJson::of($value));
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>|bool|float|int|JsonObject|string|null, string}>
     */
    public static function refused(): iterable
    {
        yield 'an integer that a double rounds' => [['id' => 9_007_199_254_740_993], 'an integer whose digits a double does not keep (write it as a string) at "id"'];
        yield 'a double that is written with other digits' => [1_152_921_504_606_846_976, 'an integer whose digits a double does not keep (write it as a string) at the root'];
        yield 'the smallest integer' => [[PHP_INT_MIN], 'an integer whose digits a double does not keep (write it as a string) at "0"'];
        yield 'INF' => [['a' => [1.0, INF]], 'a float that is not finite at "a.1"'];
        yield 'NAN' => [NAN, 'a float that is not finite at the root'];
        yield 'an object' => [new JsonObject(['at' => new DateTimeImmutable('@0')]), 'a DateTimeImmutable at "at"'];
        yield 'a backed enum' => [['level' => Level::cases()[0]], 'a ' . Level::class . ' at "level"'];
        yield 'text that is not UTF-8' => [['name' => "Jos\xE9"], 'a string or key that is not UTF-8 at "name"'];
        yield 'a name that is not UTF-8' => [["k\xFF" => 1], "a string or key that is not UTF-8 at \"k\u{FFFD}\""];
    }

    /**
     * @param array<array-key, mixed>|bool|float|int|JsonObject|string|null $value
     */
    #[Test]
    #[DataProvider('refused')]
    #[Group('fail-closed')]
    public function whatHasNoCanonicalTextIsRefusedWithItsPath(JsonObject|array|string|int|float|bool|null $value, string $what): void
    {
        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage("[SER_3521] The format \"canonical_json\" cannot hold {$what}.");

        CanonicalJson::of($value);
    }

    #[Test]
    #[Group('fail-closed')]
    public function textThatIsNotUtf8KeepsTheJsonExceptionAsPrevious(): void
    {
        try {
            CanonicalJson::of("\xFF");
            self::fail('Text that is not UTF-8 was written.');
        } catch (UnencodableDataException $error) {
            self::assertInstanceOf(JsonException::class, $error->getPrevious());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDepthCountsObjectsAndArraysFromTheRoot(): void
    {
        self::assertSame('{"a":[1]}', CanonicalJson::of(value: ['a' => [1]], depth: 2));
        self::assertSame('[{"a":1}]', CanonicalJson::of(value: [['a' => 1]], depth: 2));

        foreach ([[['a' => [[1]]], 'a.0'], [new JsonObject(['b' => [new JsonObject()]]), 'b.0']] as [$value, $path]) {
            try {
                CanonicalJson::of(value: $value, depth: 2);
                self::fail('Nesting past the depth was written.');
            } catch (UnencodableDataException $error) {
                self::assertSame("[SER_3521] The format \"canonical_json\" cannot hold nesting deeper than the depth limit (2) at \"{$path}\".", $error->getMessage());
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function anArrayThatHoldsItselfStopsAtTheDepth(): void
    {
        $loop = ['a' => 1];
        $loop['self'] = &$loop;

        $this->expectException(UnencodableDataException::class);
        $this->expectExceptionMessage('nesting deeper than the depth limit (512)');

        CanonicalJson::of($loop);
    }

    #[Test]
    public function configuredDeepContainersRetainTheirCanonicalBytesAndTypes(): void
    {
        $value = 1.0;
        $expected = '1';

        for ($level = 0; $level < 1024; ++$level) {
            if (0 === $level % 2) {
                $value = new JsonObject(['é' => $value, '0' => 'tail']);
                $expected = '{"0":"tail","é":' . $expected . '}';
            } else {
                $value = [$value, -0.0];
                $expected = '[' . $expected . ',0]';
            }

            if (511 === $level) {
                self::assertSame($expected, CanonicalJson::of($value));
            }
        }

        self::assertSame($expected, CanonicalJson::of(value: $value, depth: 1024));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aDeepScalarErrorRetainsItsCompletePath(): void
    {
        $value = INF;
        for ($level = 0; $level < 512; ++$level) {
            $value = new JsonObject(['0' => $value]);
        }

        try {
            CanonicalJson::of($value);
            self::fail('A non-finite value was written.');
        } catch (UnencodableDataException $error) {
            self::assertSame(str_repeat('0.', 511) . '0', $error->path);
            self::assertStringContainsString('a float that is not finite', $error->getMessage());
        }
    }

    /** @return iterable<string, array{array<array-key, mixed>, int<1, 2147483647>, string, string}> */
    public static function firstFailures(): iterable
    {
        yield 'first sorted value before later invalid key' => [["z\xFF" => 1, 'a' => INF], 512, 'a', 'a float that is not finite'];
        yield 'first sorted invalid key before later bad value' => [['z' => INF, "a\xFF" => 1], 512, "a\xFF", 'a string or key that is not UTF-8'];
        yield 'key is checked before forbidden child depth' => [["a\xFF" => []], 1, "a\xFF", 'a string or key that is not UTF-8'];
        yield 'container depth precedes its own invalid key' => [['outer' => ["a\xFF" => INF]], 1, 'outer', 'nesting deeper than the depth limit (1)'];
        yield 'list order precedes later nested failure' => [[['bad' => INF], ["a\xFF" => 0]], 512, '0.bad', 'a float that is not finite'];
        yield 'later sibling resumes its own path' => [['z' => [0, INF], 'a' => [new JsonObject(['x' => [1]]), []]], 512, 'z.1', 'a float that is not finite'];
    }

    /**
     * @param array<array-key, mixed> $value
     * @param int<1, 2147483647> $depth
     */
    #[Test]
    #[DataProvider('firstFailures')]
    #[Group('fail-closed')]
    public function theFirstFailureFollowsCanonicalTraversalOrder(array $value, int $depth, string $path, string $reason): void
    {
        try {
            CanonicalJson::of(value: $value, depth: $depth);
            self::fail('An invalid value was written.');
        } catch (UnencodableDataException $error) {
            self::assertSame($path, $error->path);
            self::assertStringContainsString($reason, $error->getMessage());
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aReferenceCycleReportsTheFirstForbiddenContainerPath(): void
    {
        $loop = [];
        $loop['self'] = &$loop;

        try {
            CanonicalJson::of(value: $loop, depth: 4);
            self::fail('A cyclic array was written.');
        } catch (UnencodableDataException $error) {
            self::assertSame('self.self.self.self', $error->path);
            self::assertStringContainsString('nesting deeper than the depth limit (4)', $error->getMessage());
        }
    }

    /**
     * Floats whose text is an integer, past PHP's range too: what is written
     * is read, and has the same text again.
     */
    #[Test]
    public function theTextOfAnyFloatIsReadAndWrittenAgain(): void
    {
        $random = new Randomizer(new Mt19937(7493));

        for ($power = 50; $power < 72; ++$power) {
            foreach ([1.0, 1.5, 1.0 + $random->getFloat(0.0, 1.0), -1.0 - $random->getFloat(0.0, 1.0)] as $mantissa) {
                $text = CanonicalJson::of($mantissa * 2.0 ** $power);

                self::assertSame($text, CanonicalJson::of(StrictJsonReader::read($text)));
            }
        }
    }

    /**
     * Two hundred random values, the same ones on every run: written with
     * their names shuffled, white space between the tokens and every letter
     * escaped, they have one canonical text, and it reads back as itself.
     */
    #[Test]
    public function everySpellingOfAValueHasTheSameText(): void
    {
        $random = new Randomizer(new Mt19937(8785));

        for ($round = 0; $round < 200; ++$round) {
            $value = self::value($random, 0);
            $canonical = CanonicalJson::of($value);

            self::assertSame($canonical, CanonicalJson::of(StrictJsonReader::read($canonical)));
            self::assertSame($canonical, CanonicalJson::of(StrictJsonReader::read(self::spell($value, $random))));
        }
    }

    /**
     * @return bool|float|int|JsonObject|list<mixed>|string|null
     */
    private static function value(Randomizer $random, int $level): JsonObject|array|string|int|float|bool|null
    {
        $size = $level < 4 ? $random->getInt(0, 4) : 0;

        return match ($random->getInt(0, 8)) {
            0, 1, 2 => new JsonObject(self::members($random, $size, $level)),
            3, 4 => array_values(self::members($random, $size, $level)),
            5 => $random->getInt(-9_007_199_254_740_991, 9_007_199_254_740_991),
            6 => $random->getFloat(-1e6, 1e6),
            7 => self::text($random),
            default => [true, false, null][$random->getInt(0, 2)],
        };
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function members(Randomizer $random, int $size, int $level): array
    {
        $members = [];

        for ($index = 0; $index < $size; ++$index) {
            $members[self::text($random)] = self::value($random, $level + 1);
        }

        return $members;
    }

    private static function text(Randomizer $random): string
    {
        $letters = ['a', 'B', '7', '0', 'é', '€', '😀', "\u{FB33}", '"', '\\', '/', "\n", "\0", ' ', '{', ']', ',', ':'];

        return implode('', array_map(static fn(): string => $letters[$random->getInt(0, count($letters) - 1)], array_fill(0, $random->getInt(0, 5), null)));
    }

    /** The same value as another writer could send it. */
    private static function spell(mixed $value, Randomizer $random): string
    {
        $space = [' ', "\n", "\t", '', '  '][$random->getInt(0, 4)];

        if ($value instanceof JsonObject) {
            $names = $value->members === [] ? [] : $random->pickArrayKeys($value->members, count($value->members));
            $parts = array_map(static fn(int|string $name): string => $space . json_encode((string) $name, JSON_THROW_ON_ERROR) . $space . ':' . self::spell($value->members[$name], $random), $random->shuffleArray($names));

            return '{' . implode(',', $parts) . $space . '}';
        }

        if (is_array($value)) {
            return '[' . implode($space . ',', array_map(static fn(mixed $item): string => self::spell($item, $random), $value)) . $space . ']';
        }

        return $space . json_encode($value, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION) . $space;
    }
}
