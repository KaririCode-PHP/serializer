# ADR-006: An Observer for Events; the Contract Processor, Serializer and ServiceProvider

## Status

Accepted — V2.0.0

## Date

2026-11-28

## Context

The serializer sits at the edges of the processing family: a request
body becomes an array before sanitizing and validating, a response
array becomes a payload after normalizing. Each earlier line had its
own way in:

- `ProcessorBridge::process(array): SerializationResult` returned a
  result object, which the next step of a pipeline could not use, and
  had no decoding counterpart.
- `SerializerServiceProvider` offered factory methods
  (`createRegistry()`, `createEngine()`, `createAttributeSerializer()`)
  instead of registering services in a container.
- 1.1.0 declared `SerializationStartedEvent` and
  `SerializationCompletedEvent` and never emitted them; the tarball
  emitted them to an optional closure, without telling the two
  directions apart in the completed event.

kariricode/contract 2.12 has `Processor\Processor`,
`Serializer\Serializer` (`serialize(mixed): string`,
`deserialize(string): mixed`) and `DI\ServiceProvider`.

### Prior Art

- kariricode/transformer ADR-006 and kariricode/sanitizer ADR-006: an
  observer closure, a contract Processor and a ServiceProvider.
- PSR-14 (Event Dispatcher): `observer: $dispatcher->dispatch(...)`.

## Decision

1. `SerializerEngine` takes an optional `observer` closure. Each call
   that resolves its encoder emits a `SerializationStartedEvent`
   (format, `Operation::Serialize` or `Deserialize`, timestamp) before
   the encoder runs and a `SerializationCompletedEvent` (the
   `SerializationResult`, the operation, the duration in ms from
   `hrtime()`) after it. Observer exceptions propagate.
2. `Integration\SerializationProcessor` implements the contract
   `Processor` and `Serializer` for one format and parameters:
   `process()` and `serialize()` take an array and return the payload;
   `deserialize()` returns the array. `Integration\DeserializationProcessor`
   implements `Processor`: a string payload in, the array out. Input of
   another type throws `UnsupportedInputException` (SER_3560).
3. `Provider\SerializerServiceProvider` implements the contract
   `ServiceProvider`: it binds `EncoderRegistry` (the four formats),
   `SerializerEngine` (with the provider's configuration and observer)
   and `AttributeSerializer` (with the container's `PropertyInspector`
   and `PropertyChangeApplier`) as singletons; a binding of the wrong
   type throws `ConfigurationException` (SER_3540).

## 4.0.0 snapshot refinement

The maintainer approved detached normalized result data on 2026-12-27.
Serialization retains the values given to the encoder, not a mutable
alias to caller input. A started observer may modify its own source
objects or variables without changing this snapshot; the completion
observer receives the same immutable result object returned by the
engine. Direct result construction applies the existing writing
normalization. A validated PlainDataSnapshot is a typed transfer of that
already checked array, so normal serialization traverses the input
once. Deserialization keeps the existing return value, with a separate
detached completion snapshot only when an observer is registered. A
legacy non-strict JSON number that decoded to INF remains INF in that
read snapshot; strict JSON still rejects it.

## Consequences

### Positive

- A pipeline can read a body, process the array and write a response
  with the same engine; metrics see both directions apart.
- Containers resolve the serializer like the rest of the family.

### Negative

- **Breaking:** `ProcessorBridge` and the factory methods are gone.
- The completed event holds the data and the payload: listeners that
  log must redact.

## Alternatives Considered

- **A PSR-14 dependency:** a closure plugs any dispatcher in without
  one.
- **One processor with a direction flag:** two small classes say what
  they do and keep each `process()` typed.

## References

- kariricode/contract `Processor`, `Serializer`, `DI\ServiceProvider`.
- PSR-14; ARFA 1.3 P5.
- SPEC-001 §6, §8.
