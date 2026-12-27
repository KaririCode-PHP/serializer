# ADR-011: Opt-in Exact JSON Number Observation

## Status

Accepted by the maintainer on 2026-12-25. The additive API is implemented
on the main branch (PR #18, commit `785c2a01d157df4b8453a850ebc91971fcbb9939`).
It remains unreleased. The integration and its CI do not establish security
admission, consumer conformance, or a signed release.

## Date

2026-12-25

## Context

ADR-010 intentionally decodes fractions and exponent notation to binary64.
RFC 8785 intentionally canonicalizes the resulting value, not the original
number spelling. These are compatibility promises, not defects.

The AI Knowledge K1 entry gate requires exact comparisons on original JSON
numbers before conversion to storage types. Examples include dimensions
from 1 through 16000, indices from 0 through 9007199254740991, and coordinates
within the closed interval [-18014398509481984, 18014398509481984].
A comparison of the already-decoded float cannot establish those conditions:
`18014398509481984.1` rounds to the upper endpoint. A native integer
subsequently cast to float can also lose the information needed for admission.

A clean diagnostic of Serializer 3.3.0, revision
`0e0b60c4c934fe565af17bbe3b0ccec122b3ac6b`, used 28 controls on PHP
8.4.29 and 8.5.14 and an independent exact decimal oracle. Ten inputs
would falsely pass deliberately naive rounded-value predicates. There is
no released K1 implementation or demonstrated production bypass.

## Decision

1. Preserve the entire ADR-010 contract. Add a separate opt-in strict read
   operation that returns the same decoded value plus immutable observations
   of its original number tokens. The existing `read()`, format parameter,
   canonical encoding and digest semantics remain unchanged.
2. Reuse the validated reader walk; do not introduce another JSON parser.
   Each observation includes the exact byte offset and token bytes, and
   a root-relative sequence of segments. An object member segment is a
   decoded string name, an array segment is an integer index. A root number
   has an empty path. Observations appear in source order. No observations
   are returned on any failure. There is no public observer callback.
3. Require an explicit positive maximum input byte count and aggregate
   path segment budget from the caller, in addition to the existing depth
   parameter. Refuse excess before exposing a result; count every numeric
   observation and every path segment toward the aggregate work budget.
   Byte lengths and offsets are zero-based source bytes, never characters.
   Bound work and storage by input bytes and explicit budgets. Do not
   expose source text in errors, logs or diagnostic messages.
4. Provide exact integer classification and comparison with a native signed
   integer bound using the number lexeme. Compare mathematically, without
   a float conversion or expanding a decimal by its exponent. Decimal
   spellings and exponent spellings may denote integers; signed zeros
   compare equal. Existing strict-reader refusals still apply. The caller
   owns policy bounds and subsequent conversion to storage types.
5. Keep the observation and decoded value coupled in one immutable result.
   No canonical digest can recover an original token, and neither a
   digest nor a successful read grants authorization. Authorization and
   application semantics remain with their owners.
6. Establish the exact public signatures, exception factories and failure
   codes in the implementation slice, within existing Serializer taxonomy,
   before code review. Follow Specification §§13, 17, 29 and 32 and ADR-004.
   The API is additive: require no new runtime dependencies or changes to
   other consumers.

## Verification obligations

- **J-5:** Every numeric value of an accepted document has exactly one
  observation, and every observation points to the same raw number token.
  Exercise root values, nested arrays and objects, numeric object names,
  escapes, NUL in names, UTF-8 and JSON Pointer metacharacters.
- **J-6:** Observed reading equals a normal strict read, including object
  versus array shapes, signs of floating zero and failures for duplicate
  names, malformed input, incompatible numbers and depth. Test unchanged
  canonical text and digests on both paths.
- **J-7:** Exact integer classification and comparisons agree with an
  independent decimal oracle; cover signed zero, fractional values
  immediately adjacent to bounds, equivalent exponent spellings, extreme
  exponents, and PHP_INT_MIN/MAX. No exponent-sized allocation is permitted.
- **J-8:** Exceeding either input or aggregate observation budget refuses
  the complete read. Test exact limits, over-limit cases, deep and wide
  documents, multiple paths, and failures after earlier numbers. No
  partial observation or source data escapes through the error path.
- **J-9:** Verify old reader API and canonical output compatibility,
  applicable mutation and security controls, memory and performance
  evidence, and the existing instruction budget on the unchanged lane.
  Include deliberate observation loss, path/offset alteration, repeated
  paths, sign/truncation and exponent handling defects as negative controls.
- K1 and AI Platform P1 must independently validate their consumption
  contracts; this ADR cannot certify either consumer or latent storage
  and schema behavior.

## Consequences

- Existing callers continue to receive identical values and canonical
  digests without requesting observations.
- Opt-in callers must supply explicit work limits and account for
  the extra observation memory. This is not a general arbitrary-precision
  JSON representation and does not expand the existing strict acceptance set.
- A separate research-only arithmetic probe compared 91,089 generated
  token/bound cases with Python Decimal on each PHP version and eight
  extreme-exponent controls (10,000 exponent digits) with explicit expected
  results. PHP 8.4 and 8.5 agreed. This establishes feasibility, not reader
  implementation, compatibility or performance admission.

## Alternatives Considered

- Read floats and compare: false acceptance at strict bounds.
- Accept only native integer spellings: rejects valid equivalent wire
  representations and does not solve fractional coordinate bounds.
- Change canonical encoding: incompatible with stored digests and RFC 8785.
- Parse again in each AI component: duplicates grammar, increases attack
  surface and violates shared-mechanism ownership.

## References

- ADR-010 and [SPEC-002 §5](../spec/SPEC-002-format-reference.md#5-strict-json-and-canonical-text).
- RFC 8259 §6; RFC 8785 §3.2.
- [AI Knowledge ADR-003 at the reviewed revision](https://github.com/KaririCode-PHP/ai-knowledge/tree/cf80e32df4941459a632ce64f00ad2d10ffec5bf/docs/adr).
- [AI Platform shared mechanism ownership](https://github.com/KaririCode-PHP/ai-platform/blob/33be3f74826ca816ccfee004d788216a37194ad2/docs/adr/ADR-002-shared-mechanism-owners.md).
