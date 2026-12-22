<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Core;

use KaririCode\Serializer\Core\CanonicalNumber;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

// ── Unit: CanonicalNumberTest ────────────────────────────────────────
// Floats written as ECMAScript writes them.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(CanonicalNumber::class)]
final class CanonicalNumberTest extends TestCase
{
    /**
     * The finite samples of RFC 8785, appendix B: the bits of the float, big-endian, and its text.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function samples(): iterable
    {
        yield 'zero' => ['0000000000000000', '0'];
        yield 'minus zero' => ['8000000000000000', '0'];
        yield 'the smallest positive number' => ['0000000000000001', '5e-324'];
        yield 'the smallest negative number' => ['8000000000000001', '-5e-324'];
        yield 'the largest positive number' => ['7fefffffffffffff', '1.7976931348623157e+308'];
        yield 'the largest negative number' => ['ffefffffffffffff', '-1.7976931348623157e+308'];
        yield '2^53' => ['4340000000000000', '9007199254740992'];
        yield '-2^53' => ['c340000000000000', '-9007199254740992'];
        yield '2^68' => ['4430000000000000', '295147905179352830000'];
        yield 'below 1e23' => ['44b52d02c7e14af5', '9.999999999999997e+22'];
        yield '1e23' => ['44b52d02c7e14af6', '1e+23'];
        yield 'above 1e23' => ['44b52d02c7e14af7', '1.0000000000000001e+23'];
        yield 'two below 1e21' => ['444b1ae4d6e2ef4e', '999999999999999700000'];
        yield 'one below 1e21' => ['444b1ae4d6e2ef4f', '999999999999999900000'];
        yield '1e21' => ['444b1ae4d6e2ef50', '1e+21'];
        yield 'below 1e-6' => ['3eb0c6f7a0b5ed8c', '9.999999999999997e-7'];
        yield '1e-6' => ['3eb0c6f7a0b5ed8d', '0.000001'];
        yield 'sixteen digits' => ['41b3de4355555553', '333333333.3333332'];
        yield 'seventeen digits' => ['41b3de4355555554', '333333333.33333325'];
        yield 'the nearest to a third of 1e9' => ['41b3de4355555555', '333333333.3333333'];
        yield 'one above it' => ['41b3de4355555556', '333333333.3333334'];
        yield 'two above it' => ['41b3de4355555557', '333333333.33333343'];
        yield 'a small negative fraction' => ['becbf647612f3696', '-0.0000033333333333333333'];
        yield 'rounded to even' => ['43143ff3c1cb0959', '1424953923781206.2'];
    }

    #[Test]
    #[DataProvider('samples')]
    public function theSamplesOfTheRfcAreWrittenAsItSays(string $bits, string $text): void
    {
        self::assertSame($text, CanonicalNumber::of(self::float($bits)));
    }

    /**
     * @return iterable<string, array{float, string}>
     */
    public static function written(): iterable
    {
        yield 'an integral float has no fraction' => [1.0, '1'];
        yield 'zeros at the end stay' => [1500.0, '1500'];
        yield 'a fraction' => [-12.5, '-12.5'];
        yield 'seventeen digits of a sum' => [0.1 + 0.2, '0.30000000000000004'];
        yield 'a fraction below one' => [0.05, '0.05'];
        yield 'the last power written in full' => [1e20, '100000000000000000000'];
        yield 'the first power with an exponent' => [1e21, '1e+21'];
        yield 'an exponent with a fraction' => [1.5e21, '1.5e+21'];
        yield 'the last small power written in full' => [1e-6, '0.000001'];
        yield 'the first small power with an exponent' => [1e-7, '1e-7'];
        yield 'a small exponent with a fraction' => [-1.25e-7, '-1.25e-7'];
        yield 'as many digits as the integer has' => [123456789012345680000.0, '123456789012345680000'];
        yield 'an exponent of three digits' => [2.0 ** -1022, '2.2250738585072014e-308'];
    }

    #[Test]
    #[DataProvider('written')]
    public function floatsTakeTheShortestTextOfEcmaScript(float $number, string $text): void
    {
        self::assertSame($text, CanonicalNumber::of($number));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function integers(): iterable
    {
        yield 'zero' => ['0', true];
        yield 'zeros at the end' => ['-1500', true];
        yield '2^53' => ['9007199254740992', true];
        yield 'one above 2^53' => ['9007199254740993', false];
        yield 'one below -2^53' => ['-9007199254740993', false];
        yield 'two above 2^53' => ['9007199254740994', true];
        yield 'the exact value of 2^60, which is written with other digits' => ['1152921504606846976', false];
        yield 'the digits 2^60 is written with' => ['1152921504606847000', true];
        yield 'the last power written in full' => ['100000000000000000000', true];
        yield 'the first power with an exponent' => ['1000000000000000000000', true];
        yield 'one above it' => ['1000000000000000000001', false];
        yield 'a negative integer with an exponent' => ['-1250000000000000000000000', true];
    }

    #[Test]
    #[DataProvider('integers')]
    public function anIntegerIsKeptWhenAFloatHasItsDigits(string $integer, bool $kept): void
    {
        self::assertSame($kept, CanonicalNumber::keeps($integer));
    }

    #[Test]
    public function serializePrecisionDoesNotChangeTheText(): void
    {
        $previous = ini_set('serialize_precision', '17');

        try {
            self::assertSame('0.1', CanonicalNumber::of(0.1));
        } finally {
            ini_set('serialize_precision', (string) $previous);
        }
    }

    /**
     * Two thousand floats drawn from every exponent, the same ones on every run.
     */
    #[Test]
    public function theTextReadsBackAsTheSameFloat(): void
    {
        $random = new Randomizer(new Mt19937(8785));
        $checked = 0;

        while ($checked < 2_000) {
            $number = self::float(bin2hex($random->getBytes(8)));

            if (is_finite($number)) {
                ++$checked;
                $text = CanonicalNumber::of($number);
                self::assertSame($number, (float) $text, $text);
                self::assertMatchesRegularExpression('/\A-?(?:0|[1-9]\d*)(?:\.\d*[1-9])?(?:e[+-][1-9]\d*)?\z/', $text);
            }
        }
    }

    private static function float(string $bits): float
    {
        $unpacked = unpack('E', (string) hex2bin($bits));
        self::assertIsArray($unpacked);
        self::assertIsFloat($unpacked[1]);

        return $unpacked[1];
    }
}
