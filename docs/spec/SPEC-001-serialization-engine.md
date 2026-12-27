# SPEC-001: KaririCode\Serializer 4.0 — The Engine

- **Version:** 4.0.0 candidate
- **Standards:** KaririCode Specification 4.10.0 target; ARFA 1.3 level 1 (Structural); OWASP ASVS 5.0 level 2 target; admission pending
- **Error code block:** SER 3500–3599 (ADR-004)

## 1. Purpose

Write plain data as payloads of a format and read payloads back into
arrays; serialize DTOs by their `#[Serialize]` properties and hydrate
copies of DTOs from payloads. What a format cannot hold is refused with
its path, a payload that breaks its grammar is refused with its line or
record, and setup mistakes are refused on the first call. The formats
are specified in SPEC-002.

## 2. Architecture

```
src/
├── Attribute/      Serialize
├── Configuration/  SerializerConfiguration
├── Contract/       Encoder, EncoderRegistry, SerializationContext
├── Core/           SerializerEngine, FormatContext, InMemoryEncoderRegistry, PlainData, ScalarText;
│   │               AttributeSerializer, SerializedProperties, PropertyType;
│   │               CsvReader, QueryStringParser, XmlBuilder, XmlTree (used by the encoders);
│   │               StrictJsonReader, CanonicalJson, CanonicalNumber (JSON values, SPEC-002 §5)
│   ├── Encoder/    JsonEncoder, XmlEncoder, CsvEncoder, QueryStringEncoder
│   └── Result/     SerializationResult
├── Event/          SerializationStartedEvent, SerializationCompletedEvent, Operation
├── Exception/      SerializerCode, the marker SerializerException and ten final exceptions
├── Integration/    SerializationProcessor (Processor and Serializer), DeserializationProcessor (Processor)
├── Provider/       SerializerServiceProvider (kariricode/contract ServiceProvider)
└── ValueObject/    JsonObject
```

```
serialize(data, format, parameters)
  ├── format ??= configuration->defaultFormat; encoder = registry->resolve(format)   (UnknownFormatException)
  ├── context = FormatContext(format, [pretty from configuration] + parameters)
  ├── snapshot = PlainDataSnapshot::writing(data, format, depth)                     (UnencodableDataException)
  ├── SerializationStartedEvent(format, Operation::Serialize) ─► observer
  ├── payload = encoder->encode(snapshot.data, context)                              (UnencodableDataException)
  ├── SerializationResult(snapshot, payload, format)
  └── SerializationCompletedEvent(result, Operation::Serialize, durationMs) ─► observer

deserialize(payload, format, parameters)
  ├── encoder = registry->resolve(format ?? defaultFormat)
  ├── SerializationStartedEvent(format, Operation::Deserialize) ─► observer
  ├── data = encoder->decode(payload, FormatContext(format, parameters))             (MalformedPayloadException)
  └── if observer exists: snapshot = PlainDataSnapshot::decoded(data, format, depth)
      SerializationCompletedEvent(SerializationResult(snapshot, payload, format), Operation::Deserialize, durationMs) ─► observer
```

## 3. Encoders and Plain Data

`Encoder::format(): string` names the format;
`encode(array $data, SerializationContext $context): string` writes;
`decode(string $payload, SerializationContext $context): array` reads.

| ID | Invariant |
|---|---|
| E-1 | An encoder holds no state between calls; built-in encoders are `final readonly`. |
| E-2 | `encode()` receives plain data: null, booleans, integers, finite floats, strings and arrays of those, nested at most `depth` levels. |
| E-3 | `encode()` writes the data whole or throws `UnencodableDataException` with the path of keys; it never drops, casts or cuts a value. |
| E-4 | `decode()` returns arrays and scalars only, never objects, and reads the payload whole or throws `MalformedPayloadException` naming the rule broken; messages never quote the payload. |
| E-5 | Parameters are read through the context's typed readers, so a wrong type or value throws `InvalidFormatException` on the first call. |

`Core\PlainData` builds the plain data the engine hands to `encode()`:

| Value | Becomes |
|---|---|
| null, bool, int, string | itself |
| finite float | itself |
| array | an array of its items, keys kept |
| `BackedEnum` | its value |
| kariricode/contract `SerializableData` | the map of its public properties, walked further |
| INF, NAN | refused: "a float that is not finite" |
| a pure enum case | refused: "the case Class::Name, which has no value" |
| any other object, a closure | refused: "an object of class …" |
| a resource | refused: "a resource (…)" |
| nesting past `depth` | refused: "nesting deeper than the depth limit (N)" |
| a `SerializableData` that contains itself | refused: "a reference cycle" |

`depth` (an int from 1 to 2147483647, 512 unless set) counts arrays,
the root array being level 1 and a `SerializableData` object a level of
its own. Paths join keys with dots (`items.0.price`); the root is "the
root".

The UTF-8 diagnostic traversal, `PlainData::firstInvalidUtf8()`, follows
the same array depth rule (default 512), including direct calls. It refuses
an active array reference cycle before descending again; references reused
in separate completed branches are allowed. JSON error diagnostics use the
configured encoder depth. The native JSON error code selects the diagnostic:
only a UTF-8 failure invokes the UTF-8 walk. Recursion and depth failures are
refused at the root when the native codec supplies no path; other native
encoding failures retain their original cause and a fixed diagnostic. An
invalid string or key still reports the first
path in traversal order. These controls prevent a failed JSON operation or
direct diagnostic call from performing an unbounded recursive walk.

## 4. The Context

`SerializationContext` exposes `$format` and `$parameters`, and reads
parameters:

| Method | Returns | Throws (SER_3504) |
|---|---|---|
| `hasParameter(name)` | whether the call set it | — |
| `parameter(name, default)` | the value, or the default when absent | — |
| `stringParameter(name, default)` | a string | another type |
| `boolParameter(name, default)` | a bool | another type |
| `intParameter(name, default, minimum, maximum)` | an int within the range | another type; a value out of range |

The engine builds a `Core\FormatContext` per call: `['pretty' => true]`
when the configuration asks for pretty output (serialize only), then the
call's parameters over it.

## 5. The Registry

`EncoderRegistry::register(Encoder)`, `resolve(format)`, `has(format)`,
`formats()`. `InMemoryEncoderRegistry::withDefaults()` registers `json`,
`xml`, `csv` and `query_string`, in that order.

| Mistake | Exception |
|---|---|
| a format registered twice | `DuplicateFormatException` SER_3501 |
| resolving a format nobody registered | `UnknownFormatException` SER_3502 |
| an encoder whose `format()` is empty | `InvalidFormatNameException` SER_3503 |

## 6. Results, Configuration and Events

`SerializationResult(data, payload, format)`, with `payloadSize()` in
bytes. The 4.0.0 maintainer-approved snapshot refinement (2026-12-27)
requires a detached, normalized view rather than the caller's original
data. `serialize()` normalizes once before the started event, writes
that snapshot and returns the same result object delivered in its
completed event. Backed enums and SerializableData maps follow §3.
Caller-held references and mutable objects cannot change it later.

Direct result construction from an array applies the same writing
normalization and checks, with an optional explicit depth. A validated
PlainDataSnapshot may be supplied instead to avoid redundant conversion.
The completed event of `deserialize()` snapshots the decoded values only
when an observer exists, preserving the actual returned array and scalar
semantics, including non-finite numbers produced by legacy non-strict
JSON decoding. The read snapshot permits at least 512 levels and any
valid larger configured depth; this does not lower a decoder's own
bound or change its successful return value.

`SerializerConfiguration(defaultFormat: 'json', prettyPrint: false)`:
the format of calls that pass none, and `pretty` by default for
`serialize()`.

The observer (`?Closure`, called with the event object) receives, per
call that resolved its encoder and checked its data:

| Event | Properties | When |
|---|---|---|
| `SerializationStartedEvent` | `format`, `operation` (`Operation::Serialize` or `Operation::Deserialize`), `timestamp` (Unix seconds, float) | before the encoder runs |
| `SerializationCompletedEvent` | `result`, `operation`, `durationMs` (monotonic) | after the encoder returned |

A call that fails before its encoder runs emits nothing; one whose
encoder throws emits only the started event. Observer exceptions
propagate.

## 7. Attributes

`#[Serialize(?string $name = null, array $groups = [])]` on a property
opts it in; `name` is its key in payloads (the property name unless
set), `groups` the calls it belongs to (every call when empty).

`AttributeSerializer(engine, PropertyInspector, PropertyChangeApplier)`:

| Method | Does |
|---|---|
| `serialize(object, format, groups, parameters): SerializationResult` | inspects the object for `#[Serialize]`, keeps the properties the groups select, walks nested objects that declare `#[Serialize]` (in arrays too) and serializes the map |
| `hydrate(array data, object target, groups): object` | reads the target's declarations from its class (`SerializedProperties::of()`: the values of initialized properties only, so its typed properties may be uninitialized) and writes the values `data` holds for the selected properties into a copy of the target, one property at a time through the applier; the target itself when nothing applies |
| `deserialize(string payload, object target, format, groups): object` | `hydrate(engine->deserialize(payload, format), target, groups)` |

| ID | Invariant |
|---|---|
| A-1 | Only properties with `#[Serialize]` are read or written. |
| A-2 | A property with groups is selected when the call asks for none or for one of its groups; a property without groups always is. |
| A-3 | Two selected properties under one wire name throw `InvalidAttributeException`; so does an object whose class declares no `#[Serialize]`. |
| A-4 | A value is written only when it fits the property's settable type without coercion (`Core\PropertyType`); a backed enum property takes the value of a case. Otherwise `PayloadMismatchException` (SER_3523) names the payload path, `Class::$property` and the value's type. An applier Runtime failure after the check throws `PropertyApplicationException` (SER_3524), retaining the cause and naming only the path and property. Other hook exception families propagate unchanged (ADR-003; Specification 4.10.0 §8.4). |
| A-5 | A nested map is hydrated into the object the target's property holds, when it holds one that declares `#[Serialize]`; lists stay arrays; keys no selected property maps to are ignored. |
| A-6 | The target and every object passed in are never modified. |
| A-7 | A reference cycle among nested objects throws `UnencodableDataException`. |

## 8. Integrations

| Class | Contract | Input | Output |
|---|---|---|---|
| `SerializationProcessor(engine, format, parameters)` | `Processor`, `Serializer` | an array (`process()`, `serialize()`); a payload (`deserialize()`) | the payload; the array |
| `DeserializationProcessor(engine, format, parameters)` | `Processor` | a string payload | the array |

Input of another type throws `UnsupportedInputException` (SER_3560). A
null format means the engine's default.

`SerializerServiceProvider(configuration, observer)` binds, as
singletons: `EncoderRegistry` (the four formats), `SerializerEngine`
(that registry, the configuration and observer) and
`AttributeSerializer` (the container's `PropertyInspector` and
`PropertyChangeApplier`). A binding of the wrong type throws
`ConfigurationException` (SER_3540).

## 9. Errors

| Code | Exception | Family |
|---|---|---|
| 3501 duplicate format | `DuplicateFormatException` | Configuration |
| 3502 unknown format | `UnknownFormatException` | Configuration |
| 3503 unnamed format | `InvalidFormatNameException` | Configuration |
| 3504 invalid parameter | `InvalidFormatException` | Configuration |
| 3505 | `InvalidAttributeException` | Configuration |
| 3521 | `UnencodableDataException` | Validation |
| 3522 | `MalformedPayloadException` | Protocol |
| 3523 | `PayloadMismatchException` | Validation |
| 3524 | `PropertyApplicationException` | Runtime |
| 3540 | `ConfigurationException` | Configuration |
| 3560 | `UnsupportedInputException` | Validation |

Each named constructor states one rule (ADR-009, ADR-012). Registry failures
use `DuplicateFormatException::duplicateFormat()`,
`UnknownFormatException::unknownFormat()` and
`InvalidFormatNameException::emptyFormat()`. `InvalidFormatException`:
`parameterNotAString`,
`parameterNotABoolean`, `parameterNotAnInteger`, `parameterOutOfRange`,
`csvCharacterInvalid`, `enclosureSameAsSeparator`, `lineBreakInvalid`,
`xmlRootNotAName`, `jsonFlagsPartialOutput`. `MalformedPayloadException`:
`queryNestsTooDeep`, `queryAppendsPastTheLastKey`, `csvEnclosureNeverClosed`,
`csvEnclosureFollowedByText`, `csvHeaderRepeatsAName`, `csvRecordWidthDiffers`,
`xmlDeclaresADocumentType`, `payloadEmpty`, `xmlNotWellFormed`,
`jsonNotParsable`, `jsonRootNotAContainer`, `jsonRepeatsAName`,
`jsonNumberWouldChange`. `UnencodableDataException`: one per shape a format
cannot hold, from `queryKeyAmbiguous` to `canonicalIntegerInexact`.
The transitional `invalidParameter()`, `because()` and `cannotHold()`
are removed in 4.0.0. Each concrete constructor is private and fixes its
unique code. Messages name formats, parameters, paths, positions
and types, never values or a parser's own words; a handler reads the typed
properties (`$format`, `$parameter`, `$path`, `$record`, `$payloadLine`,
`$offset`, `$givenType`…).
