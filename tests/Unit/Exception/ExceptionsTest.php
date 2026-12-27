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
use KaririCode\Serializer\Exception\DuplicateFormatException;
use KaririCode\Serializer\Exception\InvalidFormatNameException;
use KaririCode\Serializer\Exception\UnknownFormatException;
use KaririCode\Serializer\Exception\MalformedPayloadException;
use KaririCode\Serializer\Exception\PayloadMismatchException;
use KaririCode\Serializer\Exception\PropertyApplicationException;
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
#[CoversClass(DuplicateFormatException::class)]
#[CoversClass(InvalidFormatNameException::class)]
#[CoversClass(UnknownFormatException::class)]
#[CoversClass(InvalidAttributeException::class)]
#[CoversClass(UnencodableDataException::class)]
#[CoversClass(MalformedPayloadException::class)]
#[CoversClass(PayloadMismatchException::class)]
#[CoversClass(PropertyApplicationException::class)]
#[CoversClass(ConfigurationException::class)]
#[CoversClass(UnsupportedInputException::class)]
final class ExceptionsTest extends TestCase
{
    /**
     * @return iterable<string, array{Closure(): Throwable, SerializerCode, class-string, string}>
     */
    public static function exceptions(): iterable
    {
        yield 'duplicate format name quoted' => [static fn(): Throwable => DuplicateFormatException::duplicateFormat("js\non"), SerializerCode::DuplicateFormat, Configuration::class, 'An encoder is already registered for the format "js\\non".'];
        yield 'format parameter name quoted' => [static fn(): Throwable => InvalidFormatException::parameterNotABoolean(format: 'csv', parameter: "head\ner", givenType: 'string'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "head\\ner" of the format "csv" must be a boolean, string given.'];
        yield 'unencodable path quoted' => [static fn(): Throwable => UnencodableDataException::referenceCycle(format: 'xml', path: "a\x1B[31m"), SerializerCode::UnencodableData, Validation::class, 'The format "xml" cannot hold a reference cycle at "a\\u001b[31m".'];
        yield 'unencodable root cycle' => [static fn(): Throwable => UnencodableDataException::referenceCycle(format: 'json', path: ''), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold a reference cycle at the root.'];
        yield 'malformed format name quoted' => [static fn(): Throwable => MalformedPayloadException::payloadEmpty(format: "js\non"), SerializerCode::MalformedPayload, Protocol::class, 'The "js\\non" payload is malformed: it is empty.'];
        yield 'duplicate format' => [static fn(): Throwable => DuplicateFormatException::duplicateFormat('json'), SerializerCode::DuplicateFormat, Configuration::class, 'An encoder is already registered for the format "json".'];
        yield 'unknown format' => [static fn(): Throwable => UnknownFormatException::unknownFormat("ya\nml"), SerializerCode::UnknownFormat, Configuration::class, 'No encoder is registered for the format "ya\\nml".'];
        yield 'empty format' => [static fn(): Throwable => InvalidFormatNameException::emptyFormat(), SerializerCode::InvalidFormatName, Configuration::class, 'An encoder must name its format with a non-empty string.'];
        yield 'empty name' => [static fn(): Throwable => InvalidAttributeException::emptyName(), SerializerCode::InvalidAttribute, Configuration::class, '#[Serialize] names a property with an empty string; leave name out to use the property name.'];
        yield 'invalid groups' => [static fn(): Throwable => InvalidAttributeException::invalidGroups(), SerializerCode::InvalidAttribute, Configuration::class, 'The groups of #[Serialize] are a list of non-empty strings.'];
        yield 'undeclared' => [static fn(): Throwable => InvalidAttributeException::undeclared('App\\Dto'), SerializerCode::InvalidAttribute, Configuration::class, '"App\\\\Dto" declares no #[Serialize] property, so there is nothing to serialize or set.'];
        yield 'duplicate name' => [static fn(): Throwable => InvalidAttributeException::duplicateName(class: 'App\\Dto', name: 'id'), SerializerCode::InvalidAttribute, Configuration::class, 'Two properties of "App\\\\Dto" are serialized as "id".'];
        yield 'payload mismatch' => [static fn(): Throwable => PayloadMismatchException::doesNotFit(path: 'age', property: 'App\\Dto::$age', type: 'string'), SerializerCode::PayloadMismatch, Validation::class, 'The value at "age" does not fit "App\\\\Dto::$age" (string given).'];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidFormatException::parameterNotAString(format: 'csv', parameter: 'separator', givenType: 'int'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "separator" of the format "csv" must be a string, int given.'];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidFormatException::parameterNotABoolean(format: 'csv', parameter: 'header', givenType: 'string'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "header" of the format "csv" must be a boolean, string given.'];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidFormatException::parameterNotAnInteger(format: 'json', parameter: 'depth', givenType: 'float'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "depth" of the format "json" must be an integer, float given.'];
        yield 'parameterOutOfRange' => [static fn(): Throwable => InvalidFormatException::parameterOutOfRange(format: 'xml', parameter: 'depth', minimum: 1, maximum: 64), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "depth" of the format "xml" must be an integer from 1 to 64.'];
        yield 'csvCharacterInvalid' => [static fn(): Throwable => InvalidFormatException::csvCharacterInvalid(format: 'csv', parameter: 'separator'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "separator" of the format "csv" must be one single-byte character other than a line break.'];
        yield 'enclosureSameAsSeparator' => [static fn(): Throwable => InvalidFormatException::enclosureSameAsSeparator('csv'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "enclosure" of the format "csv" must be a character other than the separator.'];
        yield 'lineBreakInvalid' => [static fn(): Throwable => InvalidFormatException::lineBreakInvalid('csv'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "line_break" of the format "csv" must be CRLF or LF.'];
        yield 'xmlRootNotAName' => [static fn(): Throwable => InvalidFormatException::xmlRootNotAName('xml'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "root" of the format "xml" must be an XML name.'];
        yield 'jsonFlagsPartialOutput' => [static fn(): Throwable => InvalidFormatException::jsonFlagsPartialOutput('json'), SerializerCode::InvalidParameter, Configuration::class, 'The parameter "flags" of the format "json" must be flags without JSON_PARTIAL_OUTPUT_ON_ERROR.'];
        yield 'queryNestsTooDeep' => [static fn(): Throwable => MalformedPayloadException::queryNestsTooDeep(format: 'query_string', depth: 64), SerializerCode::MalformedPayload, Protocol::class, 'The "query_string" payload is malformed: a name nests deeper than the depth limit (64).'];
        yield 'queryAppendsPastTheLastKey' => [static fn(): Throwable => MalformedPayloadException::queryAppendsPastTheLastKey('query_string'), SerializerCode::MalformedPayload, Protocol::class, 'The "query_string" payload is malformed: a name appends past the largest integer key.'];
        yield 'csvEnclosureNeverClosed' => [static fn(): Throwable => MalformedPayloadException::csvEnclosureNeverClosed(format: 'csv', record: 3), SerializerCode::MalformedPayload, Protocol::class, 'The "csv" payload is malformed: in record 3, an enclosure is never closed.'];
        yield 'csvEnclosureFollowedByText' => [static fn(): Throwable => MalformedPayloadException::csvEnclosureFollowedByText(format: 'csv', record: 2), SerializerCode::MalformedPayload, Protocol::class, 'The "csv" payload is malformed: in record 2, a closing enclosure is followed by a character other than a separator or a line break.'];
        yield 'csvHeaderRepeatsAName' => [static fn(): Throwable => MalformedPayloadException::csvHeaderRepeatsAName('csv'), SerializerCode::MalformedPayload, Protocol::class, 'The "csv" payload is malformed: the header repeats a name.'];
        yield 'csvRecordWidthDiffers' => [static fn(): Throwable => MalformedPayloadException::csvRecordWidthDiffers(format: 'csv', record: 3, fields: 4, headerFields: 3), SerializerCode::MalformedPayload, Protocol::class, 'The "csv" payload is malformed: record 3 has 4 fields, the header 3.'];
        yield 'xmlDeclaresADocumentType' => [static fn(): Throwable => MalformedPayloadException::xmlDeclaresADocumentType('xml'), SerializerCode::MalformedPayload, Protocol::class, 'The "xml" payload is malformed: it declares a document type, which is refused.'];
        yield 'payloadEmpty' => [static fn(): Throwable => MalformedPayloadException::payloadEmpty('xml'), SerializerCode::MalformedPayload, Protocol::class, 'The "xml" payload is malformed: it is empty.'];
        yield 'xmlNotWellFormed' => [static fn(): Throwable => MalformedPayloadException::xmlNotWellFormed(format: 'xml', line: 7), SerializerCode::MalformedPayload, Protocol::class, 'The "xml" payload is malformed: it is not well-formed (line 7).'];
        yield 'jsonNotParsable' => [static fn(): Throwable => MalformedPayloadException::jsonNotParsable('json'), SerializerCode::MalformedPayload, Protocol::class, 'The "json" payload is malformed: it is not valid JSON (the previous exception says why).'];
        yield 'jsonRootNotAContainer' => [static fn(): Throwable => MalformedPayloadException::jsonRootNotAContainer('json'), SerializerCode::MalformedPayload, Protocol::class, 'The "json" payload is malformed: the root is not an object or an array.'];
        yield 'jsonRepeatsAName' => [static fn(): Throwable => MalformedPayloadException::jsonRepeatsAName(format: 'json', offset: 7), SerializerCode::MalformedPayload, Protocol::class, 'The "json" payload is malformed: an object repeats a name (at byte 7).'];
        yield 'jsonNumberWouldChange' => [static fn(): Throwable => MalformedPayloadException::jsonNumberWouldChange(format: 'json', offset: 0), SerializerCode::MalformedPayload, Protocol::class, 'The "json" payload is malformed: a number would change when PHP reads it (at byte 0).'];
        yield 'queryKeyAmbiguous' => [static fn(): Throwable => UnencodableDataException::queryKeyAmbiguous(format: 'query_string', path: 'a'), SerializerCode::UnencodableData, Validation::class, 'The format "query_string" cannot hold a key that is empty or holds a bracket (it would read back as nesting) at "a".'];
        yield 'queryEmptyArray' => [static fn(): Throwable => UnencodableDataException::queryEmptyArray(format: 'query_string', path: 'tags'), SerializerCode::UnencodableData, Validation::class, 'The format "query_string" cannot hold an empty array (a query string cannot hold one) at "tags".'];
        yield 'xmlKeyNotAName' => [static fn(): Throwable => UnencodableDataException::xmlKeyNotAName(format: 'xml', path: 'a b'), SerializerCode::UnencodableData, Validation::class, 'The format "xml" cannot hold a key that is not an XML name at "a b".'];
        yield 'xmlKeyNotAnAttributeName' => [static fn(): Throwable => UnencodableDataException::xmlKeyNotAnAttributeName(format: 'xml', path: '@a b'), SerializerCode::UnencodableData, Validation::class, 'The format "xml" cannot hold a key that is not an XML attribute name at "@a b".'];
        yield 'xmlArrayWhereAScalarIsNeeded' => [static fn(): Throwable => UnencodableDataException::xmlArrayWhereAScalarIsNeeded(format: 'xml', path: '@id'), SerializerCode::UnencodableData, Validation::class, 'The format "xml" cannot hold an array where an attribute or text needs a scalar at "@id".'];
        yield 'xmlTextNotAllowed' => [static fn(): Throwable => UnencodableDataException::xmlTextNotAllowed(format: 'xml', path: 'name'), SerializerCode::UnencodableData, Validation::class, 'The format "xml" cannot hold text that is not UTF-8 or holds a character XML 1.0 does not allow at "name".'];
        yield 'floatNotFinite' => [static fn(): Throwable => UnencodableDataException::floatNotFinite(format: 'json', path: 'price'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold a float that is not finite at "price".'];
        yield 'referenceCycle' => [static fn(): Throwable => UnencodableDataException::referenceCycle(format: 'json', path: 'parent'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold a reference cycle at "parent".'];
        yield 'csvRecordsKeyedByName' => [static fn(): Throwable => UnencodableDataException::csvRecordsKeyedByName(format: 'csv', path: ''), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold records keyed by name (CSV holds a list of records) at the root.'];
        yield 'csvRecordNotAnArray' => [static fn(): Throwable => UnencodableDataException::csvRecordNotAnArray(format: 'csv', path: '0'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold a record that is not an array at "0".'];
        yield 'csvRecordOfAnotherWidth' => [static fn(): Throwable => UnencodableDataException::csvRecordOfAnotherWidth(format: 'csv', path: '1'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold a record of another width than the first at "1".'];
        yield 'csvRecordMissesAKey' => [static fn(): Throwable => UnencodableDataException::csvRecordMissesAKey(format: 'csv', path: '1.sku'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold a record without one of the first record\'s keys at "1.sku".'];
        yield 'csvRecordHasOtherKeys' => [static fn(): Throwable => UnencodableDataException::csvRecordHasOtherKeys(format: 'csv', path: '1'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold a record with keys the first record does not have at "1".'];
        yield 'csvNestedArray' => [static fn(): Throwable => UnencodableDataException::csvNestedArray(format: 'csv', path: '0.items'), SerializerCode::UnencodableData, Validation::class, 'The format "csv" cannot hold a nested array (CSV fields hold scalars) at "0.items".'];
        yield 'jsonEncodingFailed' => [static fn(): Throwable => UnencodableDataException::jsonEncodingFailed('json'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot encode the supplied data as JSON.'];
        yield 'jsonNotUtf8' => [static fn(): Throwable => UnencodableDataException::jsonNotUtf8(format: 'json', path: 'name'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold a string or key that is not UTF-8 at "name".'];
        yield 'canonicalIntegerInexact' => [static fn(): Throwable => UnencodableDataException::canonicalIntegerInexact(format: 'canonical_json', path: 'id'), SerializerCode::UnencodableData, Validation::class, 'The format "canonical_json" cannot hold an integer whose digits a double does not keep (write it as a string) at "id".'];
        yield 'nestsTooDeep' => [static fn(): Throwable => UnencodableDataException::nestsTooDeep(format: 'json', path: 'a', depth: 2), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold nesting deeper than the depth limit (2) at "a".'];
        yield 'enumCaseWithoutValue' => [static fn(): Throwable => UnencodableDataException::enumCaseWithoutValue(format: 'json', path: 'suit', enum: 'App\\Suit'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold a case of App\\Suit, which has no value at "suit".'];
        yield 'objectNotPlain' => [static fn(): Throwable => UnencodableDataException::objectNotPlain(format: 'json', path: 'at', class: 'DateTimeImmutable'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold an object of class DateTimeImmutable (convert it to an array or implement SerializableData) at "at".'];
        yield 'typeNotEncodable' => [static fn(): Throwable => UnencodableDataException::typeNotEncodable(format: 'json', path: 'file', givenType: 'resource (stream)'), SerializerCode::UnencodableData, Validation::class, 'The format "json" cannot hold a resource (stream) at "file".'];
        yield 'invalid binding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), SerializerCode::InvalidBinding, Configuration::class, 'The container resolves "App\\\\Service" to array, which is not an instance of it.'];
        yield 'not an array' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), SerializerCode::UnsupportedInput, Validation::class, 'The serialization processor expects an array, string given.'];
        yield 'not a string' => [static fn(): Throwable => UnsupportedInputException::notAString('int'), SerializerCode::UnsupportedInput, Validation::class, 'The deserialization processor expects a string payload, int given.'];
    }

    /**
     * What a handler reads instead of the message (Specification 4.8.1 §8.4; ADR-009).
     *
     * @return iterable<string, array{Closure(): Throwable, array<string, mixed>}>
     */
    public static function failureData(): iterable
    {
        yield 'duplicateFormat' => [static fn(): Throwable => DuplicateFormatException::duplicateFormat('json'), ['format' => 'json']];
        yield 'unknownFormat' => [static fn(): Throwable => UnknownFormatException::unknownFormat('yaml'), ['format' => 'yaml']];
        yield 'emptyFormat' => [static fn(): Throwable => InvalidFormatNameException::emptyFormat(), []];
        yield 'parameterNotAString' => [static fn(): Throwable => InvalidFormatException::parameterNotAString(format: 'csv', parameter: 'separator', givenType: 'int'), ['format' => 'csv', 'parameter' => 'separator', 'givenType' => 'int']];
        yield 'parameterNotABoolean' => [static fn(): Throwable => InvalidFormatException::parameterNotABoolean(format: 'csv', parameter: 'header', givenType: 'string'), ['format' => 'csv', 'parameter' => 'header', 'givenType' => 'string']];
        yield 'parameterNotAnInteger' => [static fn(): Throwable => InvalidFormatException::parameterNotAnInteger(format: 'json', parameter: 'depth', givenType: 'float'), ['format' => 'json', 'parameter' => 'depth', 'givenType' => 'float']];
        yield 'parameterOutOfRange' => [static fn(): Throwable => InvalidFormatException::parameterOutOfRange(format: 'xml', parameter: 'depth', minimum: 1, maximum: 64), ['format' => 'xml', 'parameter' => 'depth', 'minimum' => 1, 'maximum' => 64]];
        yield 'csvCharacterInvalid' => [static fn(): Throwable => InvalidFormatException::csvCharacterInvalid(format: 'csv', parameter: 'separator'), ['format' => 'csv', 'parameter' => 'separator']];
        yield 'enclosureSameAsSeparator' => [static fn(): Throwable => InvalidFormatException::enclosureSameAsSeparator('csv'), ['format' => 'csv', 'parameter' => 'enclosure']];
        yield 'lineBreakInvalid' => [static fn(): Throwable => InvalidFormatException::lineBreakInvalid('csv'), ['format' => 'csv', 'parameter' => 'line_break']];
        yield 'xmlRootNotAName' => [static fn(): Throwable => InvalidFormatException::xmlRootNotAName('xml'), ['format' => 'xml', 'parameter' => 'root']];
        yield 'jsonFlagsPartialOutput' => [static fn(): Throwable => InvalidFormatException::jsonFlagsPartialOutput('json'), ['format' => 'json', 'parameter' => 'flags']];
        yield 'queryNestsTooDeep' => [static fn(): Throwable => MalformedPayloadException::queryNestsTooDeep(format: 'query_string', depth: 64), ['format' => 'query_string', 'depth' => 64]];
        yield 'queryAppendsPastTheLastKey' => [static fn(): Throwable => MalformedPayloadException::queryAppendsPastTheLastKey('query_string'), ['format' => 'query_string']];
        yield 'csvEnclosureNeverClosed' => [static fn(): Throwable => MalformedPayloadException::csvEnclosureNeverClosed(format: 'csv', record: 3), ['format' => 'csv', 'record' => 3]];
        yield 'csvEnclosureFollowedByText' => [static fn(): Throwable => MalformedPayloadException::csvEnclosureFollowedByText(format: 'csv', record: 2), ['format' => 'csv', 'record' => 2]];
        yield 'csvHeaderRepeatsAName' => [static fn(): Throwable => MalformedPayloadException::csvHeaderRepeatsAName('csv'), ['format' => 'csv']];
        yield 'csvRecordWidthDiffers' => [static fn(): Throwable => MalformedPayloadException::csvRecordWidthDiffers(format: 'csv', record: 3, fields: 4, headerFields: 3), ['format' => 'csv', 'record' => 3, 'fields' => 4, 'headerFields' => 3]];
        yield 'xmlDeclaresADocumentType' => [static fn(): Throwable => MalformedPayloadException::xmlDeclaresADocumentType('xml'), ['format' => 'xml']];
        yield 'payloadEmpty' => [static fn(): Throwable => MalformedPayloadException::payloadEmpty('xml'), ['format' => 'xml']];
        yield 'xmlNotWellFormed' => [static fn(): Throwable => MalformedPayloadException::xmlNotWellFormed(format: 'xml', line: 7), ['format' => 'xml', 'payloadLine' => 7]];
        yield 'jsonNotParsable' => [static fn(): Throwable => MalformedPayloadException::jsonNotParsable('json'), ['format' => 'json']];
        yield 'jsonRootNotAContainer' => [static fn(): Throwable => MalformedPayloadException::jsonRootNotAContainer('json'), ['format' => 'json']];
        yield 'jsonRepeatsAName' => [static fn(): Throwable => MalformedPayloadException::jsonRepeatsAName(format: 'json', offset: 7), ['format' => 'json', 'offset' => 7]];
        yield 'jsonNumberWouldChange' => [static fn(): Throwable => MalformedPayloadException::jsonNumberWouldChange(format: 'json', offset: 0), ['format' => 'json', 'offset' => 0]];
        yield 'queryKeyAmbiguous' => [static fn(): Throwable => UnencodableDataException::queryKeyAmbiguous(format: 'query_string', path: 'a'), ['format' => 'query_string', 'path' => 'a']];
        yield 'queryEmptyArray' => [static fn(): Throwable => UnencodableDataException::queryEmptyArray(format: 'query_string', path: 'tags'), ['format' => 'query_string', 'path' => 'tags']];
        yield 'xmlKeyNotAName' => [static fn(): Throwable => UnencodableDataException::xmlKeyNotAName(format: 'xml', path: 'a b'), ['format' => 'xml', 'path' => 'a b']];
        yield 'xmlKeyNotAnAttributeName' => [static fn(): Throwable => UnencodableDataException::xmlKeyNotAnAttributeName(format: 'xml', path: '@a b'), ['format' => 'xml', 'path' => '@a b']];
        yield 'xmlArrayWhereAScalarIsNeeded' => [static fn(): Throwable => UnencodableDataException::xmlArrayWhereAScalarIsNeeded(format: 'xml', path: '@id'), ['format' => 'xml', 'path' => '@id']];
        yield 'xmlTextNotAllowed' => [static fn(): Throwable => UnencodableDataException::xmlTextNotAllowed(format: 'xml', path: 'name'), ['format' => 'xml', 'path' => 'name']];
        yield 'floatNotFinite' => [static fn(): Throwable => UnencodableDataException::floatNotFinite(format: 'json', path: 'price'), ['format' => 'json', 'path' => 'price']];
        yield 'referenceCycle' => [static fn(): Throwable => UnencodableDataException::referenceCycle(format: 'json', path: 'parent'), ['format' => 'json', 'path' => 'parent']];
        yield 'csvRecordsKeyedByName' => [static fn(): Throwable => UnencodableDataException::csvRecordsKeyedByName(format: 'csv', path: ''), ['format' => 'csv']];
        yield 'csvRecordNotAnArray' => [static fn(): Throwable => UnencodableDataException::csvRecordNotAnArray(format: 'csv', path: '0'), ['format' => 'csv', 'path' => '0']];
        yield 'csvRecordOfAnotherWidth' => [static fn(): Throwable => UnencodableDataException::csvRecordOfAnotherWidth(format: 'csv', path: '1'), ['format' => 'csv', 'path' => '1']];
        yield 'csvRecordMissesAKey' => [static fn(): Throwable => UnencodableDataException::csvRecordMissesAKey(format: 'csv', path: '1.sku'), ['format' => 'csv', 'path' => '1.sku']];
        yield 'csvRecordHasOtherKeys' => [static fn(): Throwable => UnencodableDataException::csvRecordHasOtherKeys(format: 'csv', path: '1'), ['format' => 'csv', 'path' => '1']];
        yield 'csvNestedArray' => [static fn(): Throwable => UnencodableDataException::csvNestedArray(format: 'csv', path: '0.items'), ['format' => 'csv', 'path' => '0.items']];
        yield 'jsonEncodingFailed' => [static fn(): Throwable => UnencodableDataException::jsonEncodingFailed('json'), ['format' => 'json']];
        yield 'jsonNotUtf8' => [static fn(): Throwable => UnencodableDataException::jsonNotUtf8(format: 'json', path: 'name'), ['format' => 'json', 'path' => 'name']];
        yield 'canonicalIntegerInexact' => [static fn(): Throwable => UnencodableDataException::canonicalIntegerInexact(format: 'canonical_json', path: 'id'), ['format' => 'canonical_json', 'path' => 'id']];
        yield 'nestsTooDeep' => [static fn(): Throwable => UnencodableDataException::nestsTooDeep(format: 'json', path: 'a', depth: 2), ['format' => 'json', 'path' => 'a', 'depth' => 2]];
        yield 'enumCaseWithoutValue' => [static fn(): Throwable => UnencodableDataException::enumCaseWithoutValue(format: 'json', path: 'suit', enum: 'App\\Suit'), ['format' => 'json', 'path' => 'suit', 'givenType' => 'App\\Suit']];
        yield 'objectNotPlain' => [static fn(): Throwable => UnencodableDataException::objectNotPlain(format: 'json', path: 'at', class: 'DateTimeImmutable'), ['format' => 'json', 'path' => 'at', 'givenType' => 'DateTimeImmutable']];
        yield 'typeNotEncodable' => [static fn(): Throwable => UnencodableDataException::typeNotEncodable(format: 'json', path: 'file', givenType: 'resource (stream)'), ['format' => 'json', 'path' => 'file', 'givenType' => 'resource (stream)']];
        yield 'undeclared' => [static fn(): Throwable => InvalidAttributeException::undeclared('App\\Dto'), ['class' => 'App\\Dto']];
        yield 'duplicateName' => [static fn(): Throwable => InvalidAttributeException::duplicateName(class: 'App\\Dto', name: 'id'), ['class' => 'App\\Dto', 'name' => 'id']];
        yield 'doesNotFit' => [static fn(): Throwable => PayloadMismatchException::doesNotFit(path: 'age', property: 'App\\Dto::$age', type: 'string'), ['path' => 'age', 'property' => 'App\\Dto::$age', 'givenType' => 'string']];
        yield 'propertyApplication' => [static fn(): Throwable => PropertyApplicationException::failed('age', 'Dto::$age', new LogicException('cause')), ['path' => 'age', 'property' => 'Dto::$age']];
        yield 'invalidBinding' => [static fn(): Throwable => ConfigurationException::invalidBinding(id: 'App\\Service', type: 'array'), ['serviceId' => 'App\\Service', 'resolvedType' => 'array']];
        yield 'notAnArray' => [static fn(): Throwable => UnsupportedInputException::notAnArray('string'), ['givenType' => 'string']];
        yield 'notAString' => [static fn(): Throwable => UnsupportedInputException::notAString('array'), ['givenType' => 'array']];
    }

    /**
     * @param Closure(): Throwable $build
     * @param array<string, mixed>  $data
     */
    #[Test]
    #[DataProvider('failureData')]
    public function eachFailureCarriesItsData(Closure $build, array $data): void
    {
        $failure = $build();
        $carried = [];

        foreach (new \ReflectionObject($failure)->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            if ($property->getDeclaringClass()->getName() !== $failure::class) {
                continue;
            }

            $type = $property->getType();
            self::assertNotNull($type);
            $name = $property->getName();
            $value = $property->getValue($failure);
            self::assertSame($data[$name] ?? ($type->allowsNull() ? null : ''), $value, $name);

            if (null !== $value && '' !== $value && [] !== $value) {
                $carried[$name] = $value;
            }
        }

        self::assertSame($data, $carried);
    }

    #[Test]
    public function theFactoriesThatTakeATextAreAbsent(): void
    {
        foreach ([[InvalidFormatException::class, 'invalidParameter'], [MalformedPayloadException::class, 'because'], [UnencodableDataException::class, 'cannotHold']] as [$class, $method]) {
            self::assertFalse(method_exists($class, $method), $method);
        }
    }

    #[Test]
    public function theConcreteConstructorsArePrivateAndDoNotAcceptACode(): void
    {
        foreach ([ConfigurationException::class, InvalidAttributeException::class, InvalidFormatException::class, MalformedPayloadException::class, PayloadMismatchException::class, PropertyApplicationException::class, UnencodableDataException::class, UnsupportedInputException::class, DuplicateFormatException::class, InvalidFormatNameException::class, UnknownFormatException::class] as $class) {
            $constructor = new \ReflectionMethod($class, '__construct');
            self::assertTrue($constructor->isPrivate(), $class);
            self::assertSame('message', $constructor->getParameters()[0]->getName(), $class);
        }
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
        $application = PropertyApplicationException::failed("a\nb", 'Dto::$age', $cause);
        self::assertSame(SerializerCode::PropertyApplicationFailure, $application->errorCode);
        self::assertSame('[SER_3524] The property applier failed for "Dto::$age" at "a\nb".', $application->getMessage());
        self::assertSame($cause, $application->getPrevious());

        self::assertSame($cause, UnencodableDataException::jsonEncodingFailed(format: 'json', previous: $cause)->getPrevious());
        self::assertSame($cause, UnencodableDataException::referenceCycle(format: 'json', path: '', previous: $cause)->getPrevious());
        self::assertSame($cause, UnencodableDataException::nestsTooDeep(format: 'json', path: '', depth: 1, previous: $cause)->getPrevious());
        self::assertSame($cause, UnencodableDataException::jsonNotUtf8(format: 'json', path: 'a', previous: $cause)->getPrevious());
        self::assertSame($cause, MalformedPayloadException::jsonNotParsable(format: 'json', previous: $cause)->getPrevious());
        self::assertSame($cause, PayloadMismatchException::doesNotFit(path: 'a', property: 'A::$a', type: 'int', previous: $cause)->getPrevious());
    }

    #[Test]
    public function theCodeTableNamesItsPrefixAndBlock(): void
    {
        self::assertSame('SER', SerializerCode::prefix());
        self::assertSame([3500, 3599], [SerializerCode::block()->first, SerializerCode::block()->last]);
    }
}
