# ADR-002: Plain Data or a Refusal

## Status

Accepted — V2.0.0

## Date

2026-11-28

## Context

A serializer is trusted to write what it is given. The earlier lines
wrote something else whenever PHP's functions did:

- Objects: `json_encode()` wrote a `DateTimeImmutable` as its internal
  fields and a plain object as its public properties; XML wrote any
  object as an empty element; `fputcsv()` and `http_build_query()` cast
  or skipped them.
- Scalars: XML and CSV cast `false` to an empty string; all three text
  formats rounded floats to 14 digits (0.1 + 0.2 became 0.3);
  `http_build_query()` dropped null values and empty arrays.
- Text: XML wrote a string with a control character, or one that was not
  UTF-8, as an empty element; JSON threw with no hint of where.
- Nothing bounded the nesting it walked, and a reference cycle among
  objects was json_encode()'s problem.

The kariricode/contract `SerializableData` interface (errata E-001)
marks objects whose public readonly properties are their complete,
safe serialized form, replacing `jsonSerialize()` and `toArray()`.

### Prior Art

- kariricode/transformer ADR-008: conversions are whole or not at all.
- kariricode/contract `SerializableData` and errata E-001.

## Decision

1. `Core\PlainData` walks the data before the encoder sees it and
   leaves plain data: null, booleans, integers, finite floats, strings
   and arrays. A backed enum becomes its value; a `SerializableData`
   object the map of its public properties (`get_object_vars()` from
   outside the class).
2. Everything else is refused with `UnencodableDataException`
   (SER_3521) naming the path of keys and what was found: other objects
   (with their class), pure enum cases, resources, INF and NAN, nesting
   past `depth` (512 unless set; the root array is level 1, as
   json_encode() counts) and reference cycles.
3. Encoders refuse what their format cannot hold, with the path: a
   string or key that is not UTF-8 in JSON and XML, a key that is not an
   XML name, a nested array in a CSV field, an empty array or a
   bracketed key in a query string.
4. `Core\ScalarText` writes scalars the same way in XML, CSV and query
   strings: null as empty, booleans as `true` and `false`, floats with
   `var_export()` (the shortest form that reads back as the same float,
   `.0` when integral), strings unchanged.
5. `SerializationResult` originally held the data as given, payload and
   format. The maintainer-approved 4.0.0 refinement in ADR-006 and
   SPEC-001 §6 replaces caller-owned aliases with a detached normalized
   writing snapshot and detached decoded completion snapshot; decoding
   still returns arrays only.

## Consequences

### Positive

- A payload means what the data meant, or there is no payload and an
  exception says where the data went wrong.
- Every format writes 1.0, false and null the same way.

### Negative

- **Breaking:** data with objects must be converted first — a
  `toArray()` of the application's own, `SerializableData`, or
  kariricode/normalizer.
- JSON cannot tell an empty map from an empty list: both are `[]`.

## Alternatives Considered

- **Normalize objects in the serializer** (dates as ISO 8601, Stringable
  as strings): picking a date format or a string form for the
  application is kariricode/normalizer's job; guessing here would make
  two places decide.
- **Accept JsonSerializable:** a PHP-specific escape hatch the contract
  replaced with `SerializableData`; it would also behave differently in
  each format.

## References

- RFC 8259 §6 (numbers); PHP manual, var_export(), serialize_precision.
- kariricode/contract `SerializableData`, errata E-001.
- SPEC-001 §3; SPEC-002.
