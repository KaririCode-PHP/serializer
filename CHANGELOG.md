# Changelog

All notable changes to `kariricode/serializer` are documented here. The
format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and the project uses [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [5.2.0] - 2026-12-30

### Added

- The package accepts `kariricode/contract` 3.0 next to 2.x: the constraint is
  `^2.16 || ^3.0`. Contract 3.0 changes no type that this package uses, so
  `src/` is the one of 5.1.0. With Contract 3.0, Composer installs
  `kariricode/exception` 3.1 or later, the first release that accepts it.

  **Upgrade note:** nothing to do for this package. Composer may now install
  Contract 3.0, which removes 25 types and renames four queries. If your own
  code uses the interfaces of `kariricode/contract`, require the major version
  you need in your `composer.json`, for example
  `"kariricode/contract": "^2.18"`. The steps to move are in
  [Upgrade to Contract 3.0](https://github.com/KaririCode-PHP/contract/blob/v2.18.0/README.md#upgrade-to-contract-30).

### Changed

- The package declares KaririCode Specification 4.12.0
  (`extra.kariricode.spec`), and its quality record is
  [QD-V4120-COMPLIANCE](docs/quality/QD-V4120-COMPLIANCE.md).

## [5.1.0] - 2026-12-29

### Security

- Query strings: reading takes time in line with the number of names. Before,
  it grew with the square of that number, and a query string of 1 MB could hold
  a worker for minutes.
- XML: reading a document that repeats an element takes time in line with the
  number of elements, not with its square.
- All formats, `CanonicalJson` and `PlainData`: a long key that holds many
  numbers, strings, enums or arrays is no longer copied once per value to
  prepare an error message. Data of 1 MB in this shape took several seconds,
  also when reading with an observer. A written query string still repeats the
  name in every pair, because the format does.
- Query strings: a name with tens of thousands of bracket pairs is refused as
  too deep, as the `depth` parameter promises, or nests when `depth` allows it.
  Before, it became one flat key. This is the one exception to the
  compatibility promise in this version (ADR-008).

### Fixed

- CSV: a null or an empty string in a record with one field is written as two
  enclosures (`""`). Before, it was a blank line, and the record was missing
  when the file was read back.

### Changed

- For the development of this package only: `composer security` also runs the
  tests in which hostile input must end in a refusal.

### Documentation

- SECURITY.md and the README name the costs that remain: many attributes on one
  XML element and very many different names in one XML document, which come from
  libxml, and names chosen to collide in PHP's hash table.
- The README names more limits: what each format loses on the way back, that a
  parameter name a format does not know is ignored, and that a call without
  groups covers every declared property.

## [5.0.0] - 2026-12-28

### Breaking changes

- Require the maintained Exception 3.x line (minimum 3.0.1). The end-of-life
  2.x line is no longer accepted. This is a breaking dependency requirement;
  public exception families and runtime source remain unchanged. The
  committed lock uses Exception 3.0.1 and Contract 2.17.2.
  CI verifies the lowest supported dependency combination and the published
  Contract 2.17.2 / Exception 3.0.1 distribution on PHP 8.5.

### Documentation

- Adopt Specification 4.11.0 and its capability-first README structure.
- Document the Exception 3 migration, unchanged serialization behavior,
  and the supported installation and upgrade paths.

### Engineering

- Pin and verify DevKit 1.15.0 without changing the performance baseline
  or quality budgets.

## [4.0.1] - 2026-12-27

### Performance

- Avoid redundant native whitespace scans in the validated strict JSON
  reader for compact punctuation, preserving exact values, observed numeric
  tokens and offsets, duplicate-name refusal and the bounded iterative walk.
- Retain the active CanonicalJson container in local state and save its
  cursor only on child-container descent. Preserve canonical order,
  output bytes, depth limits and first-error paths without recursion.

### Engineering

- Add the independent strict-reader and canonical-writer performance
  studies and deterministic differential controls. The formal instruction
  workload, prior reference, tolerance, runtime dependencies and CI
  configuration are unchanged.

## [4.0.0] - 2026-12-27

### Engineering

- Adopt admitted DevKit 1.14.0 and its first-party cognitive-complexity
  extension (Specification 4.10.1, E-099). Remove the abandoned analyser
  without changing other locked packages, analysis paths or quality budgets.

### Fixed

- Write nested XML and query strings without consuming a PHP call frame
  for each container; preserve order, diagnostics and the engine depth
  boundary under Xdebug.

### Security

- Reject active array-reference cycles in the XML and query-string
  write traversals, allowing a completed reference to be used by a sibling.

- Bound UTF-8 error diagnostics, including direct public calls and failed
  JSON encoding of circular arrays, without changing the successful encode
  path. Track active array references and allow their reuse across siblings.
  Distinguish native recursion, depth and other encoding failures from UTF-8
  errors; preserve the native cause without attempting an unrelated walk.

### Breaking changes

- SerializationResult data now contains the detached normalized plain-data
  snapshot used by the encoder, rather than caller-owned references or
  objects. Backed enums become their values and SerializableData objects
  become their public-property maps. Completion events share the same
  immutable result, and deserialization observers snapshot decoded data
  without changing the returned array.

- Complete the ADR-009 migration (ADR-012): private fixed-code exception
  constructors and removal of three deprecated free-text factories. Split
  registry failures into three final exception types, retaining their numeric
  codes and configuration family. Callers should migrate registry catches;
  parameter failures retain `InvalidFormatException`. Diagnostic fields are
  native readonly, with their existing public types and values preserved.

- Classify property applier Runtime failures as `PropertyApplicationException`
  (SER_3524), preserving the original cause. `PayloadMismatchException`
  (SER_3523) remains for proven input incompatibility.
- Require Contract ^2.16 and Exception ^2.1.10, matching the existing
  verified runtime lock and its explicit public API tiers.

- Traverse strict JSON with explicit container frames instead of recursive PHP
  calls, preserving the declared depth, decoded values, original number
  observations and all existing refusals.
- Traverse query-string bracket paths iteratively, preserving declared depth,
  named-key replacement, native numeric append order and overflow refusal.
- Write canonical JSON using explicit container traversal, preserving canonical
  bytes, depth limits and first-error paths without recursive PHP call frames.
- Normalize plain data and locate invalid UTF-8 iteratively, retaining depth
  and object-cycle refusals, insertion order and first invalid paths.
- Traverse attributed serialization and hydration without native recursion,
  preserving depth and cycle checks, property application order and copies.

- Confine the existing read-only workflow token to DevKit tag metadata requests;
  reject denied and redirected responses without relaxing provenance checks.

### Changed

- Adopt the signed and admitted DevKit 1.13.0 and target Specification
  4.10.0 while retaining the existing manifest declaration and admission gates.

### Added

- Opt-in `StrictJsonReader::readObserved()` retains exact numeric tokens,
  typed paths and byte offsets with mandatory input and observation budgets
  (ADR-011). Each observation classifies integers and compares with native
  signed integer bounds without rounding. Existing strict reads and
  canonical text retain their established semantics.

## [3.3.0] - 2026-12-22

Strict JSON, and one canonical text per JSON value (ADR-010). Nothing
changes for a caller of 3.2.

### Added

- `StrictJsonReader::read()` reads one JSON text and refuses what
  `json_decode()` changes in silence: an object that repeats a name, and a
  number that is not the one written. Objects come back as `JsonObject`, a
  new value, so `{}` and `[]` stay apart (ADR-010).
- `CanonicalJson::of()` writes the one text RFC 8785 gives a JSON value, for
  digests and signatures that any other implementation can check (ADR-010).
- Parameter `strict` of the `json` format, on reading; false unless set.
- `MalformedPayloadException::jsonRepeatsAName()` and
  `jsonNumberWouldChange()`, with the byte in `$offset`, and
  `UnencodableDataException::canonicalIntegerInexact()`.

### Changed

- The example of `MalformedPayloadException` throws the named constructor of
  a rule, no longer `because()`, which is deprecated.

## [3.2.1] - 2026-12-20

### Changed

- SECURITY.md: private vulnerability reports go to security@kariricode.org,
  and a "Policy boundaries" section states what the policy covers.
  Documentation only; no runtime changes.

## [3.2.0] - 2026-12-18

### Added

- `SerializerServiceProvider` is declared under `extra.kariricode.providers` of composer.json,
  so kariricode/framework 6.1 boots it when the package is installed
  (framework ADR-021); an application that builds it with its own
  configuration passes that instance, which takes the place of the
  declared class.

## [3.1.0] — 2026-12-17

Conformance with KaririCode Specification 4.8.1 (ADR-009). Nothing a 3.0
caller uses is removed; codes stay, and no message repeats a rejected value
or a parser's own words.

### Added

- One named constructor per rule (§8.4, E-073): nine on
  `InvalidFormatException` (`parameterNotAString()`, `parameterOutOfRange()`,
  `csvCharacterInvalid()`, `xmlRootNotAName()`…), eleven on
  `MalformedPayloadException` (`csvRecordWidthDiffers()`,
  `xmlNotWellFormed()`, `jsonNotParsable()`, `payloadEmpty()`…) and nineteen
  on `UnencodableDataException` (`referenceCycle()`, `floatNotFinite()`,
  `objectNotPlain()`, `csvNestedArray()`…); SPEC-001 §9 lists them.
- Typed failure data, `public private(set)`, on every exception:
  `$format`, `$parameter`, `$givenType`, `$minimum`, `$maximum`, `$path`,
  `$record`, `$fields`, `$headerFields`, `$payloadLine`, `$depth`,
  `$property`, `$class`, `$name`, `$serviceId`, `$resolvedType`.
- Instruction lane `serializer-serialize`, with OPcache and with JIT, its
  baseline in `tools/quality/devkit-instructions.json` and `composer
  perf-cachegrind` (§13.4); 3.1.0 counts within 0.01% of 3.0.0 on it.
- `ExceptionShapeTest` in the conformance suite; the exception test checks
  each rule's code, message and data.

### Changed

- Every call site throws the named constructor of its rule;
  `FormatContext::invalid()`, `CsvReader::malformed()` and
  `PlainData::describe()` go, so each exception reports the line that found
  the fault (E-074).
- No message repeats a rejected value: an integer out of range, the length
  of a CSV character or the case of a pure enum. A JSON payload that does
  not parse says so, and `json_decode()`'s reason stays in the previous
  exception (E-047). Messages are not part of the compatibility promise
  (§32.3).
- Seventeen inline overrides name the analyser limitation beside them; four
  that changed nothing go, with two imports they alone used (E-077).
- The PER-CS rule set takes its canonical name, `@PER-CS3x0`; a test drops
  its `test` prefix (§19.8).
- CI runs KaririCode Devkit 1.9.0 from its release PHAR, checked by
  SHA-256; `composer.json` declares Specification 4.8.1.

### Deprecated

- `InvalidFormatException::invalidParameter()`,
  `MalformedPayloadException::because()` and
  `UnencodableDataException::cannotHold()`, which take a text: use the named
  constructor of the rule. All three go in 4.0.0.
- The public constructors of the seven exceptions, inherited from their
  `kariricode/exception` base: each class now declares it with
  `@deprecated 3.1.0 Private in 4.0.0`.

## [3.0.0] — 2026-12-16

The folders of `src/` follow the project structure of the KaririCode
Specification (§31). No behaviour changes: the moved classes keep their
names and their code, and only their namespaces change.

### Changed

- **Breaking:** only the roles of §31 stay at the top of `src/`
  (`Contract`, `ValueObject`, `Core`, `Configuration`, `Exception`,
  `Event`, `Integration`, `Provider`, plus `Enum` and `Attribute`); the
  folders of the domain move under `Core/`. Update the imports:

  | 2.x | 3.0 |
  |---|---|
  | `KaririCode\Serializer\Encoder\` | `KaririCode\Serializer\Core\Encoder\` |
  | `KaririCode\Serializer\Result\` | `KaririCode\Serializer\Core\Result\` |

- The tests mirror the new folders.
- The lock moves to kariricode/contract 2.16.0 and kariricode/exception
  2.1.10.

### Added

- `tests/Conformance/ProjectStructureTest.php` keeps the folders of
  `src/` and `tests/` to §31, and `NamedArgumentsTest.php` keeps the calls
  to §30, on every run.

## [2.0.1] — 2026-12-16

Declares KaririCode Specification 4.6.0. Nothing in the public API is
added, removed or renamed.

### Changed

- `composer.json` declares KaririCode Specification 4.6.0
  (`extra.kariricode.spec`), and `docs/quality/QD-V460-COMPLIANCE.md`
  records the gates it asks for.
- Every public type carries one tier of Specification §32.3 (`@api` or
  `@internal`); the README gains the Compatibility and Limits sections.
- The PHP examples of the README run in CI (`kcode docs:examples:run`).
- CI runs KaririCode Devkit 1.8.0 with the Specification 4.6 gates
  (`spec:check`, `perf:audit`), installs kcode with a verified checksum
  and pins every action by commit SHA.
- The README follows the KaririCode layout, with one license line.

## [2.0.0] — 2026-11-28

A new line, built from the September 2026 component tarball (whose
docblocks called it 3.1.0; never published) and the published 1.1.0
(March 2026), and brought to KaririCode Specification V4.3.3. The
tarball's code was ahead (RFC 4180 reading with `fgetcsv()`, XML read
without network access, events actually emitted); 1.1.0 had the larger
test suite. Read the upgrade notes below before updating from either.

### Spec V4.3.3 conformance (2026-11-28)

**Breaking**

- PHP 8.4 with the dom, libxml and mbstring extensions. Requires
  `kariricode/contract` ^2.12 and `kariricode/exception` ^2.0.3;
  `kariricode/property-inspector` ^3.0 is a suggestion for attribute
  serialization, no longer a requirement (ADR-003).
- `Encoder`: `format()` replaces `getFormat()` and `supports()` is gone;
  an encoder receives plain data (ADR-001, ADR-002).
- `SerializationContext`: the properties `$format` and `$parameters`
  replace `getFormat()` and `getParameters()`; `parameter()` replaces
  `getParameter()`; typed readers `stringParameter()`, `boolParameter()`
  and `intParameter()` with a range; `withFormat()` and
  `withParameters()` are gone. `SerializationContextImpl` is
  `Core\FormatContext`, built with `new`.
- `SerializerEngine`: all constructor arguments are optional
  (`new SerializerEngine()` registers the four formats); `registry` and
  `configuration` are public properties; an `observer` closure receives
  events.
- `SerializationResult`: `data` replaces `originalData`; `getPayload()`,
  `getFormat()`, `getOriginalData()` and `getPayloadSize()` are the
  properties `payload`, `format`, `data` and `payloadSize()`.
- Data that is not plain is refused instead of written as something
  else: objects other than backed enums and kariricode/contract
  `SerializableData`, pure enum cases, INF and NAN, nesting past `depth`
  (512 unless set), reference cycles (ADR-002).
- `#[Serialize]` opts a property in: properties without it are no longer
  serialized, and `ignore` is gone. `AttributeSerializer` takes a
  contract `PropertyInspector` and `PropertyChangeApplier`; its
  `deserialize()` takes a target instance instead of a class name and
  returns a copy of it, writing only declared properties with values
  that fit their types; `hydrate()` does the same from an array; the
  target's declarations are read from its class, so its typed
  properties may be uninitialized (ADR-003). An object whose class
  declares no `#[Serialize]` property throws.
- `ProcessorBridge`, which returned a `SerializationResult`, is replaced
  by `Integration\SerializationProcessor` (contract `Processor` and
  `Serializer`, the payload) and `Integration\DeserializationProcessor`
  (the array); `SerializerServiceProvider` implements the contract
  `ServiceProvider` instead of offering factory methods (ADR-006).
  `SerializationStartedEvent` and `SerializationCompletedEvent` carry an
  `Operation`; the completed event has no `$timestamp`.
- Exceptions carry SER codes 3500–3599 on the kariricode/exception
  families (ADR-004): `InvalidFormatException`,
  `InvalidAttributeException`, `UnencodableDataException`,
  `MalformedPayloadException`, `PayloadMismatchException`,
  `ConfigurationException`, `UnsupportedInputException`;
  `SerializationException` is removed.
- Text formats write booleans as `true` and `false` (`false` was an
  empty string in XML and CSV and `0` in query strings), null as an
  empty value (query strings dropped the key), floats in their shortest
  exact form with `.0` when integral (all three rounded to 14 digits,
  so 0.1 + 0.2 became 0.3).
- CSV ends records with CRLF unless `line_break` is "\n", quotes a field
  only when it holds the separator, the enclosure or a line break, and
  refuses records with other keys, ragged records and nested arrays
  (ADR-008).
- XML writes integer keys as `<item>` as before, but reads `<item>`
  siblings back as a list, attributes as `@name` keys and text beside
  elements as `#`; keys that are not XML names and text with characters
  XML 1.0 forbids are refused (ADR-005).
- Query strings are read by `Core\QueryStringParser` instead of
  `parse_str()`: names keep their dots and spaces (ADR-008).
- JSON reads big integers as strings by default (JSON_BIGINT_AS_STRING)
  and writes 1.0 as 1.0 (JSON_PRESERVE_ZERO_FRACTION).

**Added**

- `hydrate()`; deserialization into readonly DTOs, nested DTOs included;
  values of backed enum properties read from their case values.
- Serialization groups on deserialization, to limit what a payload may
  set.
- Nested objects that declare `#[Serialize]` are serialized, in lists
  too; `SerializableData` objects anywhere in the data.
- CSV `escape_formulas`, `bom` and `line_break`; XML attributes and
  text; JSON `flags` and `depth`; a `depth` limit for every format.
- Events emitted to an optional observer (1.1.0 declared them and never
  emitted them).
- The quality gates through KaririCode Devkit, CI, SBOM, security
  checks (ADR-007); a conformance suite of 30 checks.

**Changed**

- Encoders are resolved before any event, and the data is checked before
  the encoder runs, so a failure leaves no half-written output.
- Error messages name formats, parameters, paths of keys and types, never
  values or payload text.

**Fixed**

- CSV read in 1.1.0 split the text at line breaks before parsing, so a
  quoted line break broke the record, and read backslash escapes RFC
  4180 does not have; a record wider than the header made
  `array_combine()` throw a `ValueError` (1.1.0) or was cut (the
  tarball); narrower ones were padded with empty strings.
- `fputcsv()` wrote nested arrays as "Array" with a warning, and fields
  with spaces in quotes.
- XML wrote text that held a control character, or was not UTF-8, as
  an empty element (with a PHP warning for the former), and data with a
  key that was not an XML name as a document with no root element at
  all, with warnings and no exception.
- `parse_str()` turned dots and spaces in names into underscores
  ("user.name" became "user_name") and silently dropped variables past
  `max_input_vars`; `http_build_query()` dropped null values and empty
  arrays.
- 1.1.0 set any property a payload named, including properties without
  `#[Serialize]` and private ones (mass assignment), and coerced values
  through reflection, so "false" set a bool property to true; the
  tarball did the same without groups.
- The 1.1.0 README showed `createSerializer()`, `encode()`,
  `decode()` and `createConfiguration()`, which the code never had.

## [1.1.0] — 2026-03-05

`AttributeSerializer` through kariricode/property-inspector 2; 1.0.0
(the same day) had four encoders and reflection of its own. See the git
history.

## Upgrading from 1.x or the tarball

1. Rename `getFormat()` to `format()` in custom encoders and drop
   `supports()`; read parameters with the typed readers.
2. Build the engine with `new SerializerEngine()` (or pass your
   registry); bind the provider to a container instead of calling its
   factory methods.
3. Put `#[Serialize]` on every property that should be serialized, and
   drop `ignore: true`.
4. Build an `AttributeSerializer` with a `PropertyInspector` and a
   `PropertyChangeApplier` (`composer require
   kariricode/property-inspector`), pass a target instance to
   `deserialize()` and use the copy it returns; declare string
   properties for XML, CSV and query-string payloads, or convert first.
5. Read `$result->payload` and `$result->data`; replace
   `ProcessorBridge` with `SerializationProcessor`.
6. Convert objects to arrays (or implement `SerializableData`) before
   serializing them; catch `SerializerException` or a family instead of
   `SerializationException`.
7. Expect `true`/`false` in text formats, CRLF in CSV, and the shapes of
   SPEC-002 when reading XML and query strings.
