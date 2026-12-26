# ADR-012: Remove legacy exception construction in 4.0.0

## Status

Accepted by the maintainer on 2026-12-26 for preparation of the 4.0.0
candidate. Release admission and publication remain separate decisions.

## Date

2026-12-26

## Context

KaririCode Specification 4.10.0 §8.4, §18 and §29.2 require each concrete
exception to be final, to have a private constructor, to carry one code,
and to expose only rule-specific named constructors. ADR-009 preserved
seven public constructors, a multi-code exception and three factories
accepting arbitrary text until the next major release. §32.3 requires
breaking public API changes to use a major release.

## Decision

1. Remove the seven deprecated public constructors. Each of the existing
   concrete exceptions fixes its own code in its private constructor.
2. Remove `InvalidFormatException::invalidParameter()`,
   `MalformedPayloadException::because()` and
   `UnencodableDataException::cannotHold()`. Use a rule-specific factory
   and the existing structured context; diagnostic causes go in the
   previous exception, not in a caller-supplied message.
3. Separate the registry failures: `DuplicateFormatException` (SER_3501),
   `UnknownFormatException` (SER_3502), and
   `InvalidFormatNameException` (SER_3503). `InvalidFormatException`
   retains SER_3504 and its parameter-specific factories. The integer
   codes, configuration family, messages and relevant structured data
   remain unchanged. The common `SerializerException` marker remains.
4. Make the conformance tests enforce private constructors, one unique
   code per concrete type, exhaustive allocation and no free-text
   factories without any grandfathered exception allowance. Exercise the
   new types at the registry/engine boundary and test code, message,
   family, structured fields, previous causes and escaped control
   characters.
5. Make each diagnostic property native readonly per §8.4, initialized
   inside the private constructor. Private constructor argument budgets
   are maintained using internal typed, final readonly parameter objects
   (§13.1); none is exposed in a public signature. Each factory preserves
   the public fields and the prior null/empty defaults.

## Consequences

A 3.x caller catching `InvalidFormatException` for a registry failure
must catch one of the three new types, or deliberately catch the common
`SerializerException` and inspect the code. A caller catching invalid
parameters is unchanged. Direct construction no longer works. A caller
of a removed factory chooses the applicable rule-specific factory. This
migration does not allocate a new numeric code. The subsequent refinement
of property-application failures is separately specified by ADR-003 and
ADR-004 (SER_3524).

This architectural change supersedes the transitional portions of ADR-009
and the shared concrete type in ADR-001 and ADR-004. It does not change
the format grammar, wire payloads, canonical representation or numeric
observation contract. Consumer adoption requires a Composer constraint
compatible with 4.0 and a review of exception catches and factories.

## Verification

Evidence must bind to the exact candidate: full DevKit quality and
conformance, security, mutation and coverage, existing unchanged
performance baseline, documentation, and consumer compatibility on both
supported PHP versions. A candidate is not admitted merely by passing
unit tests or by being merged.


## Alternatives Considered

Retaining deprecated public construction in 3.x would preserve compatibility
but retain the known conformance exceptions. Creating a new arbitrary code
block would needlessly break machine-readable error identities. The major
version instead closes the predeclared migration while preserving existing
numeric codes and failure families.

## References

- KaririCode Specification 4.10.0 §8.4, §18, §29.2 and §32.3.
- ADR-001, ADR-004, ADR-009 and SPEC-001 §9.
