# ADR-003: Opt-in #[Serialize] through the kariricode/contract Inspection Ports; Payloads into Type-Checked Copies

## Status

Accepted — V2.0.0

## Date

2026-11-28

## Context

`#[Serialize]` on a DTO names the wire key of a property and the groups
it belongs to. The earlier lines read and wrote DTOs in ways that were
unsafe:

- **Opt-out.** 1.1.0 and the tarball serialized every property,
  private ones included, unless `#[Serialize(ignore: true)]` said
  otherwise: a property added later — a password hash, an internal flag
  — was published by default.
- **Mass assignment.** Deserialization mapped wire names back through
  the attributes and used any other key as a property name, so a
  payload could set every property of the class, declared or not,
  private or not.
- **Coercion.** Values were written with `ReflectionProperty::setValue()`
  (directly in the tarball, through kariricode/property-inspector 2's
  `PropertyAccessor` in 1.1.0), which converts in coercive mode: `"false"`
  set a bool property to true and `"1e3"` an int property to 1000.
- **No constructor.** The object came from
  `newInstanceWithoutConstructor()`, so properties the payload lacked
  stayed uninitialized and the class's defaults for promoted properties
  never applied.

kariricode/property-inspector 3.0 moved the inspection contracts into
kariricode/contract 2.12 (`PropertyInspector`, `PropertyAttributeHandler`,
`PropertyChangeApplier`). The inspector reports only properties that
carry the attribute asked for; the applier writes values into a copy.

### Prior Art

- kariricode/property-inspector ADR-006 (copy-on-write applier) and
  ADR-008 (object-typed inspection API); kariricode/contract ADR-007.
- kariricode/sanitizer ADR-003 and kariricode/transformer ADR-003: the
  same ports, the same copies.
- OWASP Mass Assignment Cheat Sheet: allow-list the bindable fields.

## Decision

1. `#[Serialize(name:, groups:)]` opts a property in. Properties without
   it are never written and never set; `ignore` is gone. An empty name
   or groups that are not a list of non-empty strings throw
   `InvalidAttributeException` (SER_3505).
2. `AttributeSerializer` takes a `SerializerEngine`, a contract
   `PropertyInspector` and a contract `PropertyChangeApplier`.
   `Core\SerializedProperties` (the handler) keeps the values of the
   properties the call's groups select, by wire name; a property
   without groups belongs to every call, and two selected properties
   under one wire name throw.
3. `serialize()` walks nested objects that declare `#[Serialize]`,
   inside arrays too, with the same groups, and refuses a reference
   cycle; other objects go to the engine, which converts backed enums
   and `SerializableData` or refuses the rest (ADR-002). An object whose
   class declares no `#[Serialize]` property throws.
4. `hydrate(array, target, groups)` writes the values the array holds
   for the target's declared, selected properties into a copy of the
   target, one property at a time through the applier;
   `deserialize(payload, target, format, groups)` decodes and hydrates.
   The target is an instance the application built, so its constructor
   ran and its defaults stand for what the payload lacks. A nested
   object the target holds is hydrated from a nested map; lists stay
   arrays. Keys no declared property maps to are ignored. The target's
   declarations are read by reflection on its class, with the values of
   its initialized properties only (`SerializedProperties::of()`): the
   inspector refuses an annotated property that is not initialized, and
   a target is often an empty instance whose typed properties are not
   (amended 2026-12-06; until then a target without defaults was
   refused).
5. Before a value is written, `Core\PropertyType` checks it against the
   property's settable type (the set hook's parameter, or the declared
   type) as `strict_types` would: an int fits int and float, a string
   fits string, a class type takes instances; a backed enum type also
   takes the value of a case and gets the case. A value that does not
   fit throws `PayloadMismatchException` (SER_3523) naming the payload
   path, the property and the value's type.

   Refined for the 4.0.0 candidate by the maintainer on 2026-12-26:
   an applier failure implementing the Contract `Runtime` family, after
   the value fits, is a dependency failure, not a proven payload error.
   Throw `PropertyApplicationException` (SER_3524, Runtime) naming only
   the path and property; retain the original exception as its cause.
   A set hook's own exception in another family propagates unchanged
   according to the inspection contract. Do not infer a client fault
   from an applier's Runtime message (Specification 4.10.0 §8.4, §29.2).
   The 4.0.0 candidate requires Contract ^2.16 and Exception ^2.1.10
   (the existing verified lock). The prior minimum Contract 2.12.0
   lacked the explicit API classification of the inspection ports, as
   demonstrated by the PHP 8.5 lowest-dependency CI. The stable tier
   gate is kept intact; the lower bounds now match the verified graph.

6. kariricode/property-inspector is a `suggest`. The `object`
   parameters of `AttributeSerializer` and the handler are pinned by the
   conformance suite as accepted deviations.

## Consequences

### Positive

- Nothing is published or settable unless declared; groups give one DTO
  a different surface per endpoint, on the way out and in.
- Readonly DTOs work; the caller's objects are never modified.
- A payload cannot smuggle a type past the DTO: no coercion, enums by
  their values.

### Negative

- **Breaking:** every serialized property needs `#[Serialize]`;
  `deserialize()` takes an instance instead of a class name.
- XML, CSV and query strings read strings only, so their DTOs declare
  strings or convert first (kariricode/transformer, kariricode/mapper).
- A nested DTO is filled only when the target holds an instance of it;
  lists of DTOs are not rebuilt.

## Alternatives Considered

- **Read the target through the inspector:** it requires initialized
  annotated properties, which an empty target does not have.
- **Coerce scalars for text formats** ("41" to 41, "true" to true):
  every coercion rule is a policy the mapper owns; doing it here would
  make two places disagree.
- **Build objects from a class name through the constructor:** needs
  argument mapping and casting — kariricode/mapper's job.
- **Keep opt-out with `ignore`:** the safe default is to publish
  nothing nobody chose.

## References

- OWASP Mass Assignment Cheat Sheet; OWASP ASVS 5.0 V15.3.3.
- PHP RFC "Scalar Type Hints v5" (strict mode), "Property hooks"
  (`ReflectionProperty::getSettableType()`).
- kariricode/property-inspector ADR-006, ADR-008; kariricode/contract
  ADR-007.
- SPEC-001 §7.
