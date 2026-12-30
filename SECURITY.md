# Security Policy — kariricode/serializer

Part of the KaririCode Framework. Security baseline: OWASP ASVS 5.0
level 2 (`extra.kariricode.asvs` in `composer.json`), KaririCode
Specification 4.12.0 §20–§24 and §32. The
[quality record](docs/quality/QD-V4120-COMPLIANCE.md) holds the measurements and
the decisions of this release; those of
[4.0.0](docs/quality/QD-V4103-COMPLIANCE.md) and
[4.0.1](docs/quality/QD-V4103-PATCH-4101.md) are kept.

## Policy boundaries

This policy covers official KaririCode releases and this repository's
published material. An upstream flaw is in scope even if first found in a
downstream application. Use synthetic data in reports; do not send credentials,
customer data, or production dumps.

Application teams review their integrations and operate their own deployments.
This policy does not offer incident response for third-party systems, a fixed
service level, or any additional warranty. It does not change the applicable
license, separate written agreements, or rights and obligations under
applicable law. This policy is not permission to test any system.

## Reporting a vulnerability

E-mail [security@kariricode.org](mailto:security@kariricode.org) with a description, the affected
version and a minimal reproduction. Do not open a public issue for
vulnerabilities.

## Supported Versions

| Version | Status |
|---|---|
| 5.x | Supported from signed publication; requires Exception 3.x |
| 4.x | Supported under the existing policy; requires retired Exception 2.x; migrate to 5.x |
| 3.x | Supported under the existing policy; migrate to 5.x |
| < 3.0 | Not supported |
| 1.1.0 and earlier | Not supported; deserialization sets any property a payload names, and text formats drop or rewrite values (see CHANGELOG, Fixed) |

## Threat Model

The package turns the application's data into payloads and payloads
from anyone into arrays and DTOs: request bodies, uploaded CSV files,
query strings, partner XML. The formats, parameters, attributes and
DTO classes are trusted; payloads are not — their size, nesting,
encoding and every key and value come from whoever sent them. The
threats are a parser that can be made to read files or the network or
to exhaust memory, a payload that sets properties nobody meant to
expose, values silently converted into something else on the way in or
out, a JSON text that two programs read as two values, an export that
turns into code when a spreadsheet opens it, and messages that leak data
into logs.

```
client ─► payload ─► SerializerEngine::deserialize ─► encoder (strict grammar) ─► array ─► validate ─► hydrate ─► copy of a DTO
application data ─► PlainData (plain or refused) ─► encoder ─► payload ─► client, file, partner
```

| Threat | Control in this package | Residual risk | ASVS 5.0 |
|---|---|---|---|
| XML external entities and entity expansion | Any document type declaration is refused, before parsing and after; libxml runs with `LIBXML_NONET` and, when available (PHP 8.4+ with libxml 2.13+), `LIBXML_NO_XXE`; it never enables `LIBXML_NOENT`, `LIBXML_DTDLOAD` or `LIBXML_DTDVALID` | libxml itself parses the payload: keep it patched | V1.5.1 |
| Objects built from untrusted payloads | Decoders return arrays and scalars only (no `unserialize()`, JSON objects as arrays); DTOs are copies of a target the application built, with only its declared properties set | A custom encoder must keep to arrays | V1.5.2 |
| Mass assignment | Only `#[Serialize]` properties are read or written; groups narrow what a payload may set per call; values must fit their property's type without coercion | A declared property is settable: declare only what clients may send, per group | V15.3.3 |
| Values changed in conversion | Plain data or a refusal: objects, INF, NAN and cycles are refused; floats keep every digit; false, null and empty arrays are written or refused; big JSON integers stay strings; CSV records must match the header | XML, CSV and query strings read strings only: convert and validate before use | V2.2.1 |
| One JSON text read as two values, by this package and by another program | `StrictJsonReader`, and the `json` format with `strict`, refuse an object that repeats a name, compared after its escapes, and a number PHP would change | `strict` is off by default, because it refuses what 3.x reads: turn it on where another program reads the same text | V1.5.3 |
| Loss of original numeric evidence or unbounded observation work | The opt-in `StrictJsonReader::readObserved()` (ADR-011) preserves the exact numeric lexemes and typed paths in source order; requires positive `maxInputBytes` and `maxObservationWork`; enforces the configured nesting depth; returns no partial result after rejection | Set limits for the application and validate domain-specific numeric bounds against the observations before using converted values; continue to bound the transport | V1.5.3, V2.2.1 |
| A digest or a signature that fits another request | `CanonicalJson` writes one text per JSON value (RFC 8785): `{}` and `[]` differ, and an integer that a double does not keep is refused, not rounded | It covers what the caller passes: include everything that tells two requests apart, such as the tenant and the operation | — |
| Malformed or oversized payloads | Strict grammars (RFC 8259, XML 1.0, RFC 4180); nesting bounded by `depth` (512) for JSON and query strings, libxml's own limit for XML; query names are not truncated at `max_input_vars`; reading and writing cost in line with the size of the data | The size of a payload is bounded by the transport: bound request bodies and uploads. The attributes of one XML element, very many different names in one XML document and names chosen to collide are the exceptions below | — |
| Formula injection in CSV | Fields are quoted and enclosures doubled per RFC 4180 §2.6–§2.7; `escape_formulas` prefixes ' to string fields that start with =, +, -, @, tab, CR or NUL | Off by default, because it changes data: turn it on for files people open in spreadsheets | V1.2.10 |
| Values leaking through logs | Exception messages name formats, parameters, paths of keys and types, never values or payload text, quoted through kariricode/exception (control characters neutralized); `SerializationStartedEvent` carries no data | `SerializationCompletedEvent` holds data and payload by design: log `payloadSize()`, not the result | V16.2.5 |
| Shared state between requests | Encoders, contexts, results and the engine are immutable; DTOs are hydrated into copies; libxml's internal-errors setting is restored and its buffer cleared around each read; no static state | A registry is mutable until shared: register at boot | V15.4 |

## Availability boundary

- Bound untrusted request bodies and uploads before parsing, irrespective
  of format. In addition to bytes, bound the number and size of records,
  fields, and keys appropriate to CSV and query-string workloads.
- JSON reading, canonicalization, and query-name nesting use configured
  depth limits. UTF-8 error diagnostics enforce the same depth limit and
  refuse active array reference cycles, even on direct invocation.
  JSON canonicalization also sorts object names and encodes each
  value; bound input size and member count before canonicalizing.
- Opt-in numeric observation has explicit positive input-byte and work
  budgets; these do not replace application transport limits.
- XML relies on native libxml parser limits as well as refusing document
  types; the application still owns input bytes and concurrency. libxml 2.9
  compares each attribute of an element with the others, so the time to read
  one element grows with the square of its attributes; libxml 2.13 does not.
  Writing attributes has this cost with both, so bound the number of `@` keys
  in one array when they come from a payload. libxml 2.9 also needs seconds for
  a document of several megabytes that uses hundreds of thousands of different
  names, one more reason to bound the size of the body.
- PHP arrays slow down when many keys fall into the same place of their hash
  table, and a sender can choose such keys. Reading them takes time that grows
  with the square of their number, in every format that turns names into keys,
  as with `json_decode()`. `max_input_vars` does not limit query strings here:
  bound the number of names, or keep the request body small.
- A query string holds the whole name of every value, so a small payload with
  one long name can become a much larger query string. Bound the length of
  names before you convert it.
- Attribute serialization traverses annotated object graphs, refusing cycles
  and nesting beyond the selected depth. Hydration accepts finite maps and
  application-constructed targets; it rejects repeated active pairs of
  payload references and target identities. The caller owns domain-specific
  size and work bounds, including custom inspectors, encoders, and appliers.
- Bound execution time and simultaneous requests at the application or
  worker boundary. A library input limit does not establish availability of
  the surrounding deployment, and timeout handling belongs to that boundary.

A standalone encoded value is not universally sanitized. Apply the validation
and context-specific output encoding appropriate to the eventual interpreter.

## ASVS 5.0

The package declares level 2. The controls above map to these tests:

| Control | Test |
|---|---|
| No document types | `XmlEncoderTest::malformedXmlIsRefused` (document type, external entity, UTF-16, a DTD that does not parse) |
| Declared properties only, typed | `AttributeSerializerTest` (`aPayloadIsWrittenIntoACopyOfTheTarget`, `groupsLimitWhatAPayloadMaySet`, `aValueThatDoesNotFitItsPropertyThrows`), `PropertyTypeTest` |
| Plain data or a refusal | `SerializerEngineTest::whatIsNotPlainDataIsRefusedWithItsPath`, the `unencodable` cases of each encoder suite |
| Strict reading | the `malformed` cases of each encoder suite; `CsvEncoderTest`, `QueryStringEncoderTest` depth cases |
| Strict JSON | `StrictJsonReaderTest`, `DeepStrictJsonReaderTest`, `JsonEncoderTest::strictReadingRefusesWhatPhpWouldChange` |
| Bounded numeric observation | `ObservedJsonTest`, `DeepStrictJsonReaderTest::boundedObservationFailsAfterADeepSuccessfulNumberWhenSiblingExceedsWork` |
| Cost in line with the data | `CostGrowthTest`: every reader and writer, with eight times the data |
| Fail-closed execution | `kcode test --group=fail-closed`: explicit rejection, denied property assignment, and failed-operation isolation cases (§24.2) |
| One text per JSON value | `CanonicalJsonTest`, `CanonicalNumberTest`, `CanonicalDigestTest` |
| Formula escaping | `CsvEncoderTest` (`formulas escaped`), `ApiRoundTripTest::anExportIsWrittenForSpreadsheetsAndReadBack` |
| Messages without values | `ExceptionsTest` |
| Native external entity isolation (§23.8) | `XmlEncoderTest::parserOptionsDisableExternalEntitiesWhereLibxmlSupportsIt`; the pinned modern-libxml CI lane independently requires the native flag |
| libxml state restored | `XmlEncoderTest::libxmlErrorStateIsRestoredAfterARead`, `errorsAlreadyInLibxmlsBufferNeitherConfuseNorSurviveARead` |
| No static state | the conformance rule on static properties and variables |
| No secrets committed | `kcode secret:scan` and its self-test |

## Supply Chain

### Internal dependency remediation

The maintainer approved the following internal policy on 2026-12-26.
It covers runtime and locked engineering dependencies, including
transitive dependencies and the tools used to produce release evidence.

| Risk | Maximum remediation target |
|---|---:|
| Critical or actively exploited | Mitigate within 24 hours |
| High | 7 calendar days |
| Medium | 30 calendar days |
| Low | 90 calendar days |

Start the clock at identification of an applicable vulnerability. Record the
advisory, severity, applicability, affected locked versions, detection date,
owner, mitigation and remediation evidence. Where a fix is unavailable,
document the blocking condition and temporary mitigation; unresolved risk is
not a passing admission control. Review available dependency updates and
advisories at least every 30 days and before release. Record the review date,
lock digests, audit results and planned updates; a clean point-in-time audit
does not establish compliance with historical deadlines.

These are internal engineering targets, not a public service-level promise.
They do not supersede Specification §24 or authorize release with a failed
security gate. This policy implements the documentation requirement of
ASVS 5.0 V15.1.1; V15.2.1 requires separate evidence against these dates.

- Runtime dependencies are `kariricode/contract` (shared interfaces) and
  `kariricode/exception` (the bases of the exceptions), plus the PHP
  extensions dom and libxml (XML) and mbstring (character encodings).
  `kariricode/property-inspector` is suggested, for the `#[Serialize]`
  attributes. No network, file or process access.
- `composer.lock` is committed, resolved from Packagist with a clean
  Composer home, with no path repository. `devkit.lock`, the lock of the
  toolchain, is committed too.
- `composer security` validates the manifest and the lock, audits the
  runtime lock and the toolchain lock (`.kcode/composer.lock`) for
  advisories, scans the tree for secrets and runs the fail-closed suite.
- `composer sbom` writes a CycloneDX 1.5 document; CI keeps it as a build
  artifact.
- The toolchain is pinned in `devkit.php`; CI installs kcode with a
  verified checksum, pins every action by its full commit SHA and runs
  the dependency review on pull requests.
- Release tags are created and signed by the maintainer (Specification 4.12.0 §32.2).

## Hardening checklist for applications

- Bound the size of request bodies and uploads before deserializing.
- Deserialize, then sanitize and validate the array, then hydrate the
  DTO; declare only what clients may set, and use groups per endpoint.
- Turn on `escape_formulas` for CSV that people open in spreadsheets.
- Set `strict` for JSON that another program also reads, and take digests
  and signatures of `CanonicalJson::of()`, not of the text received.
- Set positive input-byte and observation-work limits when using
  `StrictJsonReader::readObserved()`, and check domain numeric bounds
  against original lexemes rather than a rounded floating-point value.
- Register custom encoders at boot, then share the engine; refuse
  document types in any XML encoder you add.
- Redact `SerializationCompletedEvent::$result` before writing it to
  logs.
- Treat the configuration-family registry and parameter exceptions and
  `InvalidAttributeException` as bugs
  in the setup, `MalformedPayloadException` as a 400 and
  `UnencodableDataException` and `PayloadMismatchException` as data that
  breaks a rule. Treat `PropertyApplicationException` (SER_3524) as a
  Runtime failure, not a client error. Preserve its cause for protected
  diagnostics; never expose the dependency exception to the client.
