# KaririCode Serializer

[![CI](https://github.com/KaririCode-PHP/serializer/actions/workflows/ci.yml/badge.svg)](https://github.com/KaririCode-PHP/serializer/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/kariricode/serializer)](https://packagist.org/packages/kariricode/serializer)
[![PHP](https://img.shields.io/badge/PHP-%5E8.4-777BB4)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![ARFA](https://img.shields.io/badge/ARFA-1.3%20level%201-blue)](#conformance)
[![ASVS](https://img.shields.io/badge/ASVS-5.0%20level%202-blue)](SECURITY.md)
[![Spec](https://img.shields.io/badge/Spec-4.12.0-blue)](https://github.com/KaririCode-PHP/specification/releases/tag/v4.12.0)

Serializes to JSON, XML, CSV and query strings, refusing what a format cannot hold instead of dropping it.

Multi-format serialization for PHP 8.4: JSON, XML, CSV and query strings,
written from plain data and read back into arrays. What a format cannot hold is
refused with the path to it instead of being dropped, cast or cut; payloads are
read strictly — XML without document types, CSV per RFC 4180, query strings
without PHP's key mangling, JSON without lost digits. DTOs serialize through
opt-in `#[Serialize]` attributes, and payloads hydrate copies of readonly DTOs
with type-checked values.

Use it for API payloads, CSV imports and exports, immutable DTOs and canonical
records. It works without a framework or a running service.

## Contents

- [Overview](#overview)
- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Usage](#usage)
- [Formats and parameters](#formats-and-parameters)
- [Strict JSON and canonical text](#strict-json-and-canonical-text)
- [Attributes](#attributes)
- [Results and events](#results-and-events)
- [Integrations](#integrations)
- [Limits](#limits)
- [Errors](#errors)
- [Conformance](#conformance)
- [Compatibility](#compatibility)
- [Development](#development)
- [Documentation](#documentation)
- [Security](#security)
- [Contributing](#contributing)
- [Changelog](#changelog)
- [License](#license)

## Overview

The engine selects a format and validates the plain representation before
encoding or decoding. For DTOs, opt-in attributes and the inspection ports
control which properties are read and how a detached copy is hydrated.

| You need to | Use | See |
|---|---|---|
| Exchange structured API data | JSON or XML with strict reading | [Formats and parameters](#formats-and-parameters) |
| Import and export tabular records | CSV with explicit headers and formula handling | [Multi-format order example](#multi-format-order-example) |
| Preserve query parameter names and nested values | Query-string format | [Formats and parameters](#formats-and-parameters) |
| Build stable content digests and inspect exact number lexemes | Canonical JSON and observed numbers | [Strict JSON and canonical text](#strict-json-and-canonical-text) |
| Select DTO properties and hydrate immutable copies | Serialization attributes and Contract inspection ports | [Attributes](#attributes) |
| Integrate with application processing and configuration | Processor adapters, service provider and events | [Integrations](#integrations) and [Results and events](#results-and-events) |

Serializer handles wire representation and structural validity; it does not
own application authorization, business validation, persistent storage or
signature verification. DTO hydration requires an implementation of the
Contract inspection ports, and the Framework is optional.

## Features

- **Four formats** behind one engine — `json`, `xml`, `csv`,
  `query_string` — and a registry for your own (SPEC-002). See [formats and parameters](#formats-and-parameters).
- **Plain data or a refusal** — backed enums become their values,
  kariricode/contract `SerializableData` objects their public
  properties; other objects, INF and NAN, nesting past the depth limit
  and reference cycles throw `UnencodableDataException` naming the path
  (ADR-002). See [limits](#limits) and [errors](#errors).
- **Strict reading** — malformed payloads throw
  `MalformedPayloadException` with the line, record or byte, never the
  text (ADR-005, ADR-008). See [errors](#errors).
- **One text per JSON value** — `StrictJsonReader` refuses a repeated
  name and a number PHP would change, and `CanonicalJson` writes the text
  RFC 8785 gives a value, for digests and signatures (ADR-010). Use
  [observed JSON numbers](#observe-original-json-numbers) to inspect
  source lexemes under bounded input and observation work (ADR-011).
- **XML that round-trips** — attributes as `@name` keys, text as `#`,
  lists as `<item>` elements; no DTDs, no network (ADR-005).
- **CSV per RFC 4180** — quoted line breaks, a header that every record
  must match, CRLF, optional BOM and formula escaping for spreadsheets
  (ADR-008).
- **Query strings without losses** — dots and spaces in names stay,
  null is an empty value, nothing is dropped past `max_input_vars`
  (ADR-008). See [format parameters](#formats-and-parameters).
- **Attributes** — `#[Serialize]` opts a property in, with a wire name
  and groups; nested DTOs follow. Reading writes into a **copy** of a
  target through the kariricode/contract `PropertyChangeApplier`, only
  declared properties, values checked against their types (ADR-003).
  See [attributes](#attributes).
- **Integrations** — `SerializationProcessor` and
  `DeserializationProcessor` for pipelines (contract `Processor` and
  `Serializer`), a `ServiceProvider`, an observer for events (ADR-006).
  See [integrations](#integrations) and [results and events](#results-and-events).
- **No dependencies** beyond kariricode/contract and
  kariricode/exception.

## Requirements

PHP `^8.4` with `ext-dom`, `ext-libxml`, and `ext-mbstring` (PHP 8.4 and
8.5 are the tested versions). Composer resolves `kariricode/contract` ^2.16
or ^3.0, and `kariricode/exception` ^3.0.1. With Contract 3.0 it installs
Exception 3.1 or later, the first release that accepts it. CI runs the suites
with the versions of the committed lock, Contract 3.0.0 and Exception 3.1.0,
and with the lowest ones. Exception 2.x is end-of-life and is no longer accepted
in the 5.x line. Applications must migrate to the maintained 3.x line.
No framework or DevKit dependency is required at application runtime.

## Installation

Install a published 5.x version. See the [signed releases](https://github.com/KaririCode-PHP/serializer/releases) for availability. The previous 4.0.1 release depends on the retired Exception 2.x line.

```bash
composer require 'kariricode/serializer:^5.0'
```

For attribute-based DTO serialization and hydration, additionally install
an implementation of the Inspection ports:

```bash
composer require 'kariricode/property-inspector:^4.0'
```

## Usage

### First round trip

Save as `serialize.php` in the project containing your `vendor/` folder:

```php
<?php

declare(strict_types=1);

use KaririCode\Serializer\Core\SerializerEngine;

require 'vendor/autoload.php';

$engine = new SerializerEngine();
$data = ['name' => 'Ana', 'quantity' => 2];
$result = $engine->serialize($data, 'json');

echo $result->payload, PHP_EOL;
assert($engine->deserialize($result->payload, 'json') === $data);
assert($result->data === $data);
```

Run `php serialize.php`. The output is `{"name":"Ana","quantity":2}`.
The engine returns the encoded payload and an immutable detached data
snapshot; deserializing returns a PHP array.

### Multi-format order example

```php
<?php

declare(strict_types=1);

use KaririCode\Serializer\Core\SerializerEngine;

require 'vendor/autoload.php';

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

echo $engine->serialize($order, 'json')->payload;
// {"id":1001,"customer":{"name":"José","cnpj":"12.ABC.345/01DE-35"},"items":[{"sku":"A-1","qty":2,"price":12.5},{"sku":"B-2","qty":1,"price":3.0}],"paid":false}

echo $engine->serialize($order['items'], 'csv')->payload;
// "sku,qty,price\r\nA-1,2,12.5\r\nB-2,1,3.0\r\n"

echo $engine->serialize(['q' => 'café', 'tags' => ['a', 'b']], 'query_string')->payload;
// q=caf%C3%A9&tags%5B0%5D=a&tags%5B1%5D=b

$engine->deserialize('{"id":12345678901234567890}', 'json');   // ['id' => '12345678901234567890']
$engine->deserialize("sku,qty\r\nA-1,2\r\n", 'csv');           // [['sku' => 'A-1', 'qty' => '2']]
```

`$engine->serialize($order, 'xml', ['root' => 'order', 'pretty' => true])`
writes:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<order>
  <id>1001</id>
  <customer>
    <name>José</name>
    <cnpj>12.ABC.345/01DE-35</cnpj>
  </customer>
  <items>
    <item>
      <sku>A-1</sku>
      <qty>2</qty>
      <price>12.5</price>
    </item>
    <item>
      <sku>B-2</sku>
      <qty>1</qty>
      <price>3.0</price>
    </item>
  </items>
  <paid>false</paid>
</order>
```

The float 3.0 stays 3.0 in every format, false is written as `false`
(PHP's cast would write an empty string), and the big integer of the
JSON payload keeps all its digits.

## Formats and parameters

Parameters go per call (`serialize($data, $format, $parameters)`) and
are checked: a wrong type or value throws `InvalidFormatException`. A name
that the format does not know is ignored, so check the spelling: `escape_formula`
instead of `escape_formulas` leaves the formulas in the file.

| Format | Parameters | Reads back as |
|---|---|---|
| `json` | `pretty`, `flags`, `depth`, `strict` | the JSON types; objects as arrays, big integers as strings |
| `xml` | `root`, `pretty` | strings; attributes as `@name`, text beside elements as `#`, `<item>` siblings as lists |
| `csv` | `separator`, `enclosure`, `header`, `line_break`, `escape_formulas`, `bom` | strings; with `header`, maps from the header's names |
| `query_string` | `depth` | strings, nested by brackets |

`depth` (512 unless set) bounds the nesting of arrays, the root being
level 1, for every format on writing and for JSON and query strings on
reading. [SPEC-002](docs/spec/SPEC-002-format-reference.md) lists each
format's rules. Points worth knowing:

- CSV records must have the first record's keys (any order) or, without
  a header, its width; a nested array in a field is refused.
- Query strings cannot hold an empty array or a key that is empty or
  holds a bracket; null is written as an empty value.
- XML keys must be XML names; a string key starting with `@` is an
  attribute, the key `#` the element's text.
- JSON writes `{}` and `[]` alike as `[]`: an empty PHP array has no
  other form.
- JSON keeps the last of two equal names, as `json_decode()` does, unless
  `strict` is set.

## Strict JSON and canonical text

Two programs can read one JSON text as two values: `json_decode()` keeps
the last of two equal names, RFC 8259 lets another parser do otherwise, and
one that keeps numbers as doubles rounds 12345678901234567890.
`StrictJsonReader` refuses both cases. `CanonicalJson` writes the one text
that [RFC 8785](https://www.rfc-editor.org/rfc/rfc8785) gives a value, so a
digest or a signature of it can be checked in any language:

```php
use KaririCode\Serializer\Core\CanonicalJson;
use KaririCode\Serializer\Core\StrictJsonReader;

$request = StrictJsonReader::read('{"amount": 250.00, "account": "c-102", "options": {}}');

$text = CanonicalJson::of($request);
// {"account":"c-102","amount":250,"options":{}}

$digest = hash('sha256', $text);   // the same for any order of the names, spacing or escapes
```

An object comes back as a `JsonObject`, whose `$members` are its values by
name, and an array as a list, so `{}` and `[]` stay apart. To read strictly
into arrays, set the format's parameter:
`$engine->deserialize($payload, 'json', ['strict' => true])`.

### Observe original JSON numbers

When a policy must compare the exact number written on the wire rather
than its rounded PHP representation, opt in to the bounded strict reader:

```php
use KaririCode\Serializer\Core\StrictJsonReader;

$result = StrictJsonReader::readObserved(
    json: '18014398509481984.1',
    maxInputBytes: 32,
    maxObservationWork: 1,
);
$number = $result->numbers[0];
assert($number->compareToInteger(18014398509481984) === 1);
assert(!$number->isInteger());
```

Each observation has its original `lexeme`, byte `offset` and typed
`path` (string object names, integer array indices). The result retains the
same decoded value as `read()` and is returned only after the entire
document succeeds. Observation work counts each number plus each path
segment. Policy bounds and authorization remain the caller's responsibility.

## Attributes

```php
// illustrative — needs kariricode/property-inspector, the suggested implementation of the Inspection ports, and the engine of the quickstart
use KaririCode\PropertyInspector\Core\ReflectionChangeApplier;
use KaririCode\PropertyInspector\Core\ReflectionPropertyInspector;
use KaririCode\Serializer\Attribute\Serialize;
use KaririCode\Serializer\Core\AttributeSerializer;

enum Plan: string { case Free = 'free'; case Pro = 'pro'; }

final readonly class Address
{
    public function __construct(#[Serialize] public string $city = '') {}
}

final readonly class CustomerInput
{
    public function __construct(
        #[Serialize]
        public string $name = '',
        #[Serialize(name: 'e-mail', groups: ['admin'])]
        public string $email = '',
        #[Serialize]
        public Plan $plan = Plan::Free,          // a backed enum
        #[Serialize]
        public Address $address = new Address(), // a DTO with its own #[Serialize]
        #[Serialize(groups: ['create'])]
        public int $age = 0,
        public string $passwordHash = '',        // not declared: never written, never set
    ) {}
}

$serializer = new AttributeSerializer($engine, new ReflectionPropertyInspector(), new ReflectionChangeApplier());
$customer = new CustomerInput(name: 'Ana', email: 'ana@example.org', plan: Plan::Pro, address: new Address('Crato'), age: 30);

$serializer->serialize($customer, 'json', groups: ['admin'])->payload;
// {"name":"Ana","e-mail":"ana@example.org","plan":"pro","address":{"city":"Crato"}}

$input = $serializer->deserialize('{"name":"Bia","plan":"pro","age":41,"passwordHash":"x"}', new CustomerInput(), 'json', groups: ['create']);
// a new CustomerInput: name Bia, plan Plan::Pro, age 41, email and passwordHash as the target had them

$input = $serializer->hydrate($validatedArray, new CustomerInput());
```

- Only declared properties are read or written: a payload cannot set
  `passwordHash` (mass assignment). Groups narrow a call further; a
  property without groups belongs to every call. A call without groups covers
  every declared property, those of `admin` included: name the group wherever a
  field must not leave.
- `deserialize()` and `hydrate()` return a copy of the target with the
  payload's values (the target itself when nothing applied). Keys no
  declared property maps to are ignored; properties the payload lacks
  keep the target's values.
- Values must fit their property without coercion: `"41"` does not fit
  an `int`, `"false"` does not fit a `bool` — PHP's reflection would
  coerce them silently, so `PayloadMismatchException` is thrown. A
  backed enum property takes the value of a case. XML, CSV and query
  strings read strings only, so their DTOs declare strings or convert
  first (kariricode/transformer).
- A Runtime failure of the property change applier after the type check
  throws `PropertyApplicationException` (SER_3524), retaining its cause;
  it is not a client payload failure. Other hook exception families
  propagate unchanged.
- A nested DTO is filled when the target holds an instance of it; lists
  of DTOs stay arrays.
- The target's declarations are read from its class, so it may be an
  empty instance whose typed properties are not initialized
  (`#[Serialize] public int $count;`); the properties the payload does
  not set stay as they were. An object you serialize has its declared
  properties initialized: the inspector reads their values.

## Results and events

`serialize()` returns a `SerializationResult` with `data`, `payload`,
`format` and `payloadSize()`; `deserialize()` returns the array. An
optional observer receives a `SerializationStartedEvent` (format, operation,
timestamp) and a `SerializationCompletedEvent` (result, operation,
duration in ms) for each successful call. Failed calls may emit only the
started event or neither event; without an observer, no events are emitted:

```php
use KaririCode\Serializer\Core\SerializerEngine;
use KaririCode\Serializer\Event\SerializationCompletedEvent;
use KaririCode\Serializer\Event\SerializationStartedEvent;

$events = [];
$engine = new SerializerEngine(observer: static function (object $event) use (&$events): void {
    $events[] = $event;
});
$engine->serialize(['id' => 7], 'json');
assert(count($events) === 2);
assert($events[0] instanceof SerializationStartedEvent);
assert($events[1] instanceof SerializationCompletedEvent);
```

In 4.0.0, `SerializationResult::$data` is a detached plain-data snapshot,
not the original caller array. Backed enums are represented by their
values and `SerializableData` instances by their public-property maps.
Changing an input reference, object, or copy of the result array cannot
change the original result or its completion event. Deserialization keeps
the returned array and decoder semantics; the completion event takes a
detached snapshot of the decoded values. The completed event holds the
snapshot and payload: log the format and `payloadSize()`, not the result.

## Integrations

```php
// illustrative — needs kariricode/processor-pipeline and your container
use KaririCode\ProcessorPipeline\Core\Pipeline\Pipeline;

// kariricode/processor-pipeline 2, or anything that takes a contract Processor
$read = new Pipeline([new DeserializationProcessor($engine, 'json'), $sanitize, $validate]);
$data = $read->process($requestBody);

$write = new SerializationProcessor($engine, 'csv', ['bom' => true, 'escape_formulas' => true]);
$csv = $write->process($rows);       // also a contract Serializer: serialize() and deserialize()

// a kariricode/contract container
(new SerializerServiceProvider())->register($container);
```

In a processor-pipeline, a stage that throws reaches the caller as
`PipelineExecutionException` with the stage's exception as
`getPrevious()`. The provider binds the registry, the engine and the
`AttributeSerializer` (bind a `PropertyInspector` and a
`PropertyChangeApplier` for it).

kariricode/framework 6.1 boots `SerializerServiceProvider` without being told: the
package declares it under `extra.kariricode.providers` of its
composer.json, and `PackageManifest` reads it from the installed
packages. An application that needs another configuration passes its own
instance to `PackageManifest::providers()`, which takes the place of the
declared one.

## Limits

- The default container depth is 512, counted from root level 1, and can
  be configured as described under [formats and parameters](#formats-and-parameters).
  The strict reader and canonical writer use iterative traversal; a lower
  caller-selected depth is appropriate for smaller payloads. Keep a raised
  limit in the thousands: PHP itself releases nested arrays recursively and
  needs stack for every level.
- Bound the incoming payload size before parsing. `readObserved()` additionally
  requires positive `maxInputBytes` and `maxObservationWork` limits; the
  caller remains responsible for business validation and authorization.
- With libxml 2.9, reading an XML element takes time that grows with the square of its number of attributes; with libxml 2.13 it does not. Writing many attributes on one element has this cost with both. Bound their number when the data comes from outside. libxml 2.9 also needs seconds for a document of several megabytes that uses hundreds of thousands of different names.
- Names chosen to collide in PHP's hash table make reading slow in every format that turns names into keys, as with `json_decode()`. `max_input_vars` does not limit query strings here, so bound the size of the body or the number of names.
- `json` keeps the last of two equal names, as `json_decode()` does, unless a call passes `strict`. `AttributeSerializer::deserialize()` takes no format parameters; to read a DTO strictly, call the engine with `strict` and pass the array to `hydrate()`.
- `depth` does not apply to reading XML, where libxml's own nesting limit does.
- CSV formula escaping is off by default because it changes the data: pass `escape_formulas` for files that people open in a spreadsheet.
- CSV has no form for a record without fields: it is written as a blank line, which reading skips. A byte order mark that is part of the first field is dropped on reading.
- Reading XML gives an empty string for an empty array, and drops `xmlns` attributes and text that is only whitespace beside attributes or child elements.
- XML, CSV and query strings carry no types: they read back as strings, and a null reads back as an empty string. A list of DTOs hydrates as arrays, not as objects.
- Payloads are read and written whole, in memory; there is no streaming API.
- Only plain data is serialized: objects must be converted first, and data a format cannot hold is refused rather than dropped ([ADR-002](docs/adr/ADR-002-plain-data-or-a-refusal.md)).
- XML is read without document types: a document that relies on a DTD or entities is refused ([ADR-005](docs/adr/ADR-005-xml-without-document-types.md)).
- `CanonicalJson` writes every number as a double, as RFC 8785 does: `1` and `1.0` share one text, and an integer that a double does not keep, such as 9007199254740993, is refused, so send it as a string ([ADR-010](docs/adr/ADR-010-strict-json-and-one-canonical-text.md)).
- With attributes, nothing is published or set unless declared, and they need an implementation of the Inspection ports, such as kariricode/property-inspector ([ADR-003](docs/adr/ADR-003-attributes-through-the-inspection-ports.md)).

## Errors

The 4.0.0 major line removes the legacy exception constructors
and text factories; registry errors have distinct concrete types. See
[ADR-012](docs/adr/ADR-012-remove-legacy-exception-construction.md) for the
3.x migration.

Every exception implements `SerializerException` and carries a code from
SER 3500–3599:

| Code | Exception | Family | Meaning |
|---|---|---|---|
| 3501 | DuplicateFormatException | Configuration | a format registered twice |
| 3502 | UnknownFormatException | Configuration | no encoder registered for the format |
| 3503 | InvalidFormatNameException | Configuration | an unnamed format |
| 3504 | InvalidFormatException | Configuration | a parameter of the wrong type or value |
| 3505 | InvalidAttributeException | Configuration | `#[Serialize]` with an empty name or invalid groups, two properties under one name, an object that declares nothing |
| 3521 | UnencodableDataException | Validation | data the format cannot hold, with its path |
| 3522 | MalformedPayloadException | Protocol | a payload that breaks its format's grammar |
| 3523 | PayloadMismatchException | Validation | a payload value that does not fit its property |
| 3524 | PropertyApplicationException | Runtime | a property applier fails after the value fits |
| 3540 | ConfigurationException | Configuration | a container binding of the wrong type |
| 3560 | UnsupportedInputException | Validation | a processor received the wrong type |

Messages name formats, parameters, paths of keys, positions in a payload
and types — never values, payload text or a parser's own words. Each
named constructor states one rule and sets typed data that a handler
reads instead of the message: `$format`, `$parameter`, `$path`,
`$record`, `$payloadLine`, `$offset`, `$givenType`… (ADR-009).

## Conformance

The 5.x line declares KaririCode Specification 4.12.0, ARFA 1.3
level 1 and ASVS 5.0 level 2. See the [quality record of this version](docs/quality/QD-V4120-COMPLIANCE.md) for the measured evidence, and the [ASVS security mapping](SECURITY.md#asvs-50). The [4.0.0 quality record](docs/quality/QD-V4103-COMPLIANCE.md)
records the historical measured candidate and its independent evidence.
The [4.0.1 combined verification record](docs/quality/QD-V4103-PATCH-4101.md)
identifies the measured source and separates local, hosted and independent
controls. Declaring a standard is not a new admission verdict.

| Standard | Declared in `composer.json` |
|---|---|
| KaririCode Specification | 4.12.0 |
| ARFA | 1.3, level 1 |
| OWASP ASVS | 5.0, level 2 |
| Error codes | SER 3500–3599 |

See the [Exception migration record](docs/quality/EXCEPTION-3-COMPATIBILITY.md)
for the historical dual-range experiments and the final strict dependency requirement.

### Quality gates

Historical release evidence (3.3.0), not a verdict for subsequent candidates:

| Gate | Result |
|---|---|
| Tests | unit, integration and conformance suites; 100 % of lines covered |
| Static analysis | PHPStan level max (strict and PHPUnit rules), Psalm error level 1 |
| Mutation testing | MSI recorded in [QD-V480](docs/quality/QD-V480-COMPLIANCE.md) |
| Instruction counts | the serialization lane within 1% of its baseline (§13.4) |
| Complexity | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4, cognitive ≤ 15 |

The gates run through KaririCode Devkit (`kcode`); see
[CONTRIBUTING.md](CONTRIBUTING.md). Design decisions are in
[docs/adr](docs/adr), the specification in [docs/spec](docs/spec).

## Compatibility

Serializer 5.0.0 requires Exception ^3.0.1. Applications using
Serializer 4.x must upgrade their other Exception consumers to the maintained
3.x line before installing 5.x. Serializer API signatures, exception codes,
serialization behavior and canonical bytes are unchanged by this migration.
Version 5.1.0 changes two results. An empty value in a CSV record of one field
is written as `""`, not as a blank line, which reading skips. And a query-string
name that nests deeper than `depth` is refused in every case: up to 5.0.0, a name
with tens of thousands of bracket pairs was read as one flat key. That refusal is
the one exception to the promise below
([ADR-008](docs/adr/ADR-008-csv-and-query-strings-without-losses.md)).

Version 5.2.0 also accepts `kariricode/contract` 3.0 and changes nothing else.
Composer may then install Contract 3.0 in a project that does not ask for a
version. If your own code uses the interfaces of `kariricode/contract`, require
the major version you need in your `composer.json`;
[Upgrade to Contract 3.0](https://github.com/KaririCode-PHP/contract/blob/v2.18.0/README.md#upgrade-to-contract-30)
has the steps to move.

Version 4.0.1 is a patch within the 4.x API;
its two traversal optimizations do not change public signatures, canonical
bytes, observation semantics or documented refusals. Migration from 3.x
requires the published 4.0.0 breaking-change review, notably the detached
result data, named exception factories and registry failure types.

Types tagged `@api` are covered by the compatibility promise within each major version: releases neither remove or rename covered elements nor break their signatures or documented exception contracts (KaririCode Specification 4.12.0 §32.3). Types tagged `@internal` carry no compatibility promise; any `@experimental` type may change in a minor release with upgrade notes. [ADR-012](docs/adr/ADR-012-remove-legacy-exception-construction.md) describes the breaking changes in the 4.0.0 major line. Message texts, performance and cache or serialized formats are not part of the promise, except the text `CanonicalJson` writes: RFC 8785 fixes it, and stored digests depend on it (ADR-010).

## Development

The tools come from
[KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`); nothing
is in `require-dev`. CI verifies and runs the exact pinned DevKit 1.15.0 artifact.
Historical 4.0.1 measurements used DevKit 1.14.2; they are retained in their
quality record. Verify the release artifact, signed tag and build provenance
before running it.

```bash
composer install   # the runtime dependencies
kcode init         # the toolchain pinned in devkit.php, into .kcode/
composer check     # quality, complexity, tests and mutation
composer test      # the test suites
composer mutation  # mutation testing
composer security  # Composer audit, the secret scan and the fail-closed tests
composer perf-cachegrind  # the instructions of writing and reading a payload, where Valgrind is installed (ADR-009)
composer sbom      # CycloneDX SBOM
```

## Documentation

- [SPEC-001: KaririCode\Serializer 5 — The Engine](docs/spec/SPEC-001-serialization-engine.md)
- [SPEC-002: KaririCode\Serializer 5 — Format Reference](docs/spec/SPEC-002-format-reference.md)
- [Architecture decision records](docs/adr)
- [4.0.1 combined quality record](docs/quality/QD-V4103-PATCH-4101.md)
- [4.0.0 release evidence](docs/quality/QD-V4103-COMPLIANCE.md)
- [Strict reader performance study](docs/quality/STRICT-JSON-READER-PERFORMANCE-STUDY.md)
- [Canonical JSON performance study](docs/quality/CANONICAL-JSON-PERFORMANCE-STUDY.md)
- [QD-V480-COMPLIANCE: kariricode/serializer](docs/quality/QD-V480-COMPLIANCE.md)
- [QD-V460-COMPLIANCE: kariricode/serializer](docs/quality/QD-V460-COMPLIANCE.md)
- [QD-V433-COMPLIANCE: kariricode/serializer 2.0.0](docs/quality/QD-V433-COMPLIANCE.md)
- [KaririCode\Serializer — Documentation](docs/README.md)

## Security

The serializer writes data and reads payloads; it does not validate
them. Validate what you deserialize, escape formulas in CSV that people
open in spreadsheets, and bound request bodies before reading them. See
[SECURITY.md](SECURITY.md) for the threat model and the ASVS 5.0
mapping.

Report a vulnerability privately, as [SECURITY.md](SECURITY.md) describes;
please do not open a public issue.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for the setup and the code rules.
Questions and bug reports go to
[GitHub issues](https://github.com/KaririCode-PHP/serializer/issues); pull
requests must pass `composer check`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

[MIT](https://github.com/KaririCode-PHP/devkit/blob/main/LICENSE) © Walmir Silva / KaririCode Framework
