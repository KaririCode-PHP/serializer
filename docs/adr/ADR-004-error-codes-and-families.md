# ADR-004: Error Codes SER 3500–3599 on the Exception Families

## Status

Accepted — V2.0.0

## Date

2026-11-28

## Context

Every earlier line threw one `SerializationException extends
\RuntimeException` for everything: an unknown format, a malformed
payload, data the format could not hold. A caller could not tell a bug
in its setup (fix the code) from a client's bad request (answer 400)
from its own bad data (fix the data), and the messages carried
`json_last_error_msg()` and libxml texts that can quote the payload.

kariricode/exception 2.0 gives each component a block of codes in
`CODE-BLOCKS.md` and six family bases implementing the
kariricode/contract families (Configuration, ContainerFailure,
NotFound, Protocol, Runtime, Validation), each mapped to an HTTP status
at the edge; messages are prefixed `[PREFIX_NNNN]` and identifiers
quoted with control characters neutralized.

### Prior Art

- kariricode/exception ADR-001 (families), ADR-002 (code blocks).
- kariricode/transformer ADR-004 (TRF 3400–3499), the block before this
  one.

## Decision

1. The serializer claims **SER 3500–3599**, the lowest free block of
   100 codes, in kariricode/exception's registry: the registry,
   parameters and attributes 3500–3519, data and payloads 3520–3539,
   container bindings 3540–3549, the integrations 3560–3569.
2. `Exception\SerializerCode` (backed, ARFA 1.3 E-003) lists the
   codes; every exception implements `Exception\SerializerException`:

   | Code | Exception | Family | Raised for |
   |---|---|---|---|
   | 3501 | `DuplicateFormatException` | Configuration | duplicate format (ADR-012) |
   | 3502 | `UnknownFormatException` | Configuration | unknown format (ADR-012) |
   | 3503 | `InvalidFormatNameException` | Configuration | empty format name (ADR-012) |
   | 3504 | `InvalidFormatException` | Configuration | a parameter of the wrong type or value |
   | 3505 | `InvalidAttributeException` | Configuration | `#[Serialize]` written wrongly; an object that declares nothing |
   | 3521 | `UnencodableDataException` | Validation | data the format cannot hold, with its path |
   | 3522 | `MalformedPayloadException` | Protocol | a payload that breaks its format's grammar |
   | 3523 | `PayloadMismatchException` | Validation | a payload value that does not fit its property |
   | 3524 | `PropertyApplicationException` | Runtime | a property applier fails after the payload value fits (4.0.0 refinement, ADR-003) |
   | 3540 | `ConfigurationException` | Configuration | a container binding of the wrong type |
   | 3560 | `UnsupportedInputException` | Validation | a processor given the wrong type |

3. Messages name formats, parameters, paths of keys, classes and types;
   never values or payload text. A malformed payload is described by the
   rule it breaks and, where known, a line or record number; the
   driver's exception (`JsonException`, the applier's) is kept as
   previous.

## Consequences

### Positive

- The edge answers 400 for a malformed body, 422 for data that breaks a
  rule, 500 for setup mistakes, without inspecting messages.
- Logs never receive payload text from this package.

### Negative

- **Breaking:** code that caught `SerializationException` catches
  `SerializerException` or a family.
- The registry row must ship in a kariricode/exception release before
  `CodeBlockRegistryTest` reads it from the installed package; until
  then it checks that the block is free.

## Alternatives Considered

- **Runtime for unencodable data:** Runtime means a dependency failed
  and a retry may help; bad data does not get better on retry.
- **One exception per format:** the family and the code already say what
  happened; the format is in the message.

## References

- KaririCode Specification V4.3.3 §8.1, §8.4, errata E-047.
- kariricode/exception CODE-BLOCKS.md, ADR-001, ADR-002.
- RFC 9110 §15.5.1 (400), §15.5.21 (422).
