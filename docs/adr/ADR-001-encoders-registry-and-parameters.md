# ADR-001: Encoders behind a Registry, One Format Each; Parameters through Typed Readers

## Status

Accepted — V2.0.0

## Date

2026-11-28

## Context

Every earlier line resolved encoders by format name through a registry
and passed per-call options in a context, which is the right shape: an
application names formats in configuration, and a new format must not
need changes to the engine. The details made it hard to rely on:

- `Encoder` declared both `getFormat()` and `supports(string)`, two
  sources of truth for one name; the registry used only the first.
- `SerializationContext::getParameter()` returned `mixed`, and each
  encoder cast what it got: a CSV separator of `';;'` reached
  `fputcsv()`, which threw a `ValueError`; `header: 'no'` was cast to
  true; an XML root of `'a b'` made `SimpleXMLElement` emit parse warnings
  before it failed.
- `SerializationContextImpl::create()` (1.1.0) and a public constructor
  (the tarball) built the same value two ways; `withFormat()` and
  `withParameters()` existed for callers that never needed them.

### Prior Art

- kariricode/transformer ADR-001 and kariricode/sanitizer ADR-001: rules
  behind a registry of aliases, parameters read through typed readers
  that throw for the application's mistakes.
- Symfony Serializer: encoders selected by format, with a context array.

## Decision

1. `Contract\Encoder` has `format()` (one non-empty name, the same on
   every call), `encode(array, SerializationContext): string` and
   `decode(string, SerializationContext): array`. `supports()` is gone.
2. `Contract\EncoderRegistry` keeps one encoder per name.
   `InMemoryEncoderRegistry::withDefaults()` registers `json`, `xml`,
   `csv` and `query_string`; registering a name twice or an empty name,
   and resolving an unknown one, originally threw `InvalidFormatException`
   (SER_3501 to SER_3503). ADR-012 assigns one concrete exception per code
   for 4.0.0: `DuplicateFormatException`, `UnknownFormatException` and
   `InvalidFormatNameException`.
3. `Contract\SerializationContext` exposes `$format` and `$parameters`
   and reads parameters with `stringParameter()`, `boolParameter()` and
   `intParameter()` with an optional range; a value of the wrong type or
   out of range throws `InvalidFormatException` (SER_3504) naming the
   format and the parameter. `Core\FormatContext` implements it and is
   built with `new`.
4. The engine resolves the encoder before anything else, so an unknown
   format fails before any event or output; parameters reach the
   encoder over the configured defaults (`pretty` from
   `prettyPrint`).
5. Encoders are `final readonly` and stateless: one instance serves
   every request.

## Consequences

### Positive

- A mistake in setup shows on the first call with a coded message, not
  as a PHP warning or a silently different output.
- Adding a format is one class and one `register()` call.

### Negative

- **Breaking:** custom encoders rename `getFormat()` to `format()` and
  drop `supports()`; code that built contexts calls `new FormatContext`.

## Alternatives Considered

- **Keep `supports()` for aliases** ("form" for query strings): one name
  per encoder is simpler, and an alias is a second registration of the
  same instance away.
- **Validate parameters in the engine:** only the encoder knows which
  parameters it reads; the typed readers keep the checks next to the
  use.

## References

- KaririCode Specification V4.3.3 §8.5 (fail fast on configuration).
- kariricode/transformer ADR-001; kariricode/sanitizer ADR-001.
- SPEC-001 §2–§5; SPEC-002.
