<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Integration;

use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Core\StrictJsonReader;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\ValueObject\JsonObject;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

// ── Integration: CanonicalDigestTest ─────────────────────────────────
// An approval bound to the digest of the arguments of a tool call.
// ─────────────────────────────────────────────────────────────────────

#[CoversNothing]
final class CanonicalDigestTest extends TestCase
{
    private const string APPROVED = '{"account":"c-102","amount":250.00,"options":{}}';

    /**
     * @return iterable<string, array{string}>
     */
    public static function sameArguments(): iterable
    {
        yield 'as approved' => [self::APPROVED];
        yield 'in another order, with white space' => ["{ \"options\": { },\n \"amount\": 250, \"account\": \"c-102\" }"];
        yield 'with escapes and an exponent' => ['{"\\u0061ccount":"c\\u002d102","amount":2.5e2,"options":{}}'];
    }

    #[Test]
    #[DataProvider('sameArguments')]
    public function anotherSpellingOfTheArgumentsKeepsTheDigest(string $json): void
    {
        self::assertSame(self::digest(self::APPROVED), self::digest($json));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherArguments(): iterable
    {
        yield 'another amount' => ['{"account":"c-102","amount":2500,"options":{}}'];
        yield 'an array where the approval had an object' => ['{"account":"c-102","amount":250,"options":[]}'];
        yield 'a string where the approval had a number' => ['{"account":"c-102","amount":"250","options":{}}'];
    }

    #[Test]
    #[DataProvider('otherArguments')]
    public function otherArgumentsHaveAnotherDigest(string $json): void
    {
        self::assertNotSame(self::digest(self::APPROVED), self::digest($json));
    }

    /**
     * json_decode() would read the last amount and another reader could read the
     * first: the approval would be given for one and the effect run with the other.
     */
    #[Test]
    public function argumentsThatRepeatANameHaveNoDigest(): void
    {
        $this->expectException(MalformedPayloadException::class);

        self::digest('{"account":"c-102","amount":250,"options":{},"amount":999999}');
    }

    /** An array cannot tell {} from [], so the digest is taken from what the reader returns. */
    #[Test]
    public function theEngineReadsArraysWhichLoseTheEmptyObject(): void
    {
        $arrays = (new SerializerEngine())->deserialize(self::APPROVED, 'json', ['strict' => true]);

        self::assertSame('{"account":"c-102","amount":250,"options":[]}', CanonicalJson::of($arrays));
        self::assertSame('{"account":"c-102","amount":250,"options":{}}', CanonicalJson::of(StrictJsonReader::read(self::APPROVED)));
        self::assertEquals(new JsonObject(['account' => 'c-102', 'amount' => 250.0, 'options' => new JsonObject()]), StrictJsonReader::read(self::APPROVED));
    }

    private static function digest(string $json): string
    {
        return hash('sha256', CanonicalJson::of(StrictJsonReader::read($json)));
    }
}
