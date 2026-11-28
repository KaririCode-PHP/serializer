<?php

declare(strict_types=1);

namespace KaririCode\Serializer\Tests\Unit\Exception;

use Closure;
use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Protocol;
use KaririCode\Contract\Exception\Validation;
use KaririCode\Serializer\Exception\ConfigurationException;
use KaririCode\Serializer\Exception\InvalidAttributeException;
use KaririCode\Serializer\Exception\InvalidFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\PayloadMismatchException;
use KaririCode\Serializer\Exception\SerializerCode;
use KaririCode\Serializer\Exception\SerializerException;
use KaririCode\Serializer\Exception\UnencodableDataException;
use KaririCode\Serializer\Exception\UnsupportedInputException;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

// ── Unit: ExceptionsTest ─────────────────────────────────────────────
// Each named constructor: its code, its family, its message.
// ─────────────────────────────────────────────────────────────────────

#[CoversClass(SerializerCode::class)]
#[CoversClass(InvalidFormatException::class)]
#[CoversClass(InvalidAttributeException::class)]
#[CoversClass(UnencodableDataException::class)]
#[CoversClass(MalformedPayloadException::class)]
#[CoversClass(PayloadMismatchException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(UnsupportedInputException::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, SerializerCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate format' => [static fn(): Throwable => InvalidFormatException::duplicateFormat('json'), SerializerCode::DuplicateFormat, Configuration::class, 'An encoder is already registered for the format "json".'];
        yield 'unknown format' => [static fn(): Throwable => InvalidFormatException::unknownFormat("ya\nml"), SerializerCode::UnknownFormat, Configuration::class, 'No encoder is registered for the format "ya\\nml".'];
        yield 'empty format' => [static fn(): Throwable => InvalidFormatException::emptyFormat(), SerializerCode::InvalidFormatName, Configuration::class, 'An encoder must name its format with a non-empty string.'];
        yield 'invalid parameter' => [static fn(): Throwable => InvalidFormatException::invalidParameter(format: 'csv', parameter: 'header', expected: 'a boolean', given: 'string'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "header" of the format "csv" must be a boolean, string given.'];
        yield 'empty name' => [static fn(): Throwable => InvalidAttributeException::emptyName(), SerializerCode::InvalidAttribute, Configuration::class, '#[Serialize] names a property with an empty string; leave name out to use the property name.'];
        yield 'invalid groups' => [static fn(): Throwable => InvalidAttributeException::invalidGroups(), SerializerCode::InvalidAttribute, Configuration::class, 'The groups of #[Serialize] are a list of non-empty strings.'];
        yield 'undeclared' => [static fn(): Throwable => InvalidAttributeException::undeclared('App\\Dto'), SerializerCode::InvalidAttribute, Configuration::class, '"App\\\\Dto" declares no #[Serialize] property, so there is nothing to serialize or set.'];
        yield 'duplicate name' => [static fn(): Throwable => InvalidAttributeException::duplicateName(class: 'App\\Dto', name: 'id'), SerializerCode::InvalidAttribute, Configuration::class, 'Two properties of "App\\\\Dto" are serialized as "id".'];
        yield 'unencodable at a path' => [static fn(): Throwable => UnencodableDataException::cannotHold(format: 'csv', path: 'a.0', what: 'a nested array'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold a nested array at "a.0".'];
        yield 'unencodable at the root' => [static fn(): Throwable => UnencodableDataException::cannotHold(format: 'csv', path: '', what: 'records keyed by name'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold records keyed by name at the root.'];
        yield 'unencodable path quoted' => [static fn(): Throwable => UnencodableDataException::cannotHold(format: 'xml', path: "a\x1B[31m", what: 'x'), SerializerCode::UnencodableData, Validation::class, 'The format "xml" cannot hold x at "a\\u001b[31m".'];
        yield 'malformed payload' => [static fn(): Throwable => MalformedPayloadException::because(format: 'json', reason: 'Syntax error'), SerializerCode::MalformedPayload, Protocol::class, 'The "json" payload is malformed: Syntax error.'];
        yield 'payload mismatch' => [static fn(): Throwable => PayloadMismatchException::doesNotFit(path: 'age', property: 'App\\Dto::$age', type: 'string'), SerializerCode::PayloadMismatch, Validation::class, 'The value at "age" does not fit "App\\\\Dto::$age" (string given).'];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), SerializerCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to array, which is not an instance of it.'];
        yield 'not an array' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), SerializerCode::UnsupportedInput, Validation::class, 'The serialization processor expects an array, string given.'];
        yield 'not a string' => [static fn(): Throwable => UnsupportedInputException::notAString('int'), SerializerCode::UnsupportedInput, Validation::class, 'The deserialization processor expects a string payload, int given.'];
    }

    /**
     * @param Closure(): Throwable $build
     * @param class-string         $family
     */
    #[Test]
    #[DataProvider('exceptions')]
    public function eachExceptionCarriesItsCodeFamilyAndMessage(Closure $build, SerializerCode $code, string $family, string $message): void
    {
        $exception = $build();
        self::assertInstanceOf(SerializerException::class, $exception);
        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame("[SER_{$code->value}] {$message}", $exception->getMessage());
        self::assertNull($exception->getPrevious());
    }

    #[Test]
    public function causesAreKeptAsPrevious(): void
    {
        $cause = new LogicException('cause');

        self::assertSame($cause, UnencodableDataException::cannotHold(format: 'json', path: 'a', what: 'x', previous: $cause)->getPrevious());
        self::assertSame($cause, MalformedPayloadException::because(format: 'json', reason: 'x', previous: $cause)->getPrevious());
        self::assertSame($cause, PayloadMismatchException::doesNotFit(path: 'a', property: 'A::$a', type: 'int', previous: $cause)->getPrevious());
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('SER', SerializerCode::prefix());
        self::assertSame([3500, 3599], [SerializerCode::block()->first, SerializerCode::block()->last]);
    }
}
