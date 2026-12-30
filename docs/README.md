# KaririCode\Serializer — Documentation

## Architecture

```
array data ─────────────────────────────► SerializerEngine::serialize(data, format, parameters)
                                             │  EncoderRegistry::resolve(format) ─► Encoder
object + #[Serialize] ─► AttributeSerializer │  FormatContext (defaults, then the call's parameters)
   PropertyInspector (kariricode/contract)   │  PlainData: backed enums, SerializableData; the rest refused
   SerializedProperties (the handler) ───────┤  SerializationStartedEvent ─► observer
                                             │  Encoder::encode(plain data) ─► payload
                                             └  SerializationResult ─► caller; SerializationCompletedEvent ─► observer

payload ────────────────────────────────► SerializerEngine::deserialize(payload, format, parameters)
                                             │  Encoder::decode ─► array (strict grammar, MalformedPayloadException)
array ─► AttributeSerializer::hydrate ───────┤  declared properties only, PropertyType (no coercion)
   PropertyChangeApplier ─► a copy ◄─────────┘

JSON text ─► StrictJsonReader ─► JsonObject, list or scalar ─► CanonicalJson ─► the text RFC 8785 gives it

encoders: JsonEncoder (StrictJsonReader when strict), XmlEncoder (XmlBuilder, XmlTree), CsvEncoder (CsvReader), QueryStringEncoder (QueryStringParser)
kariricode/processor-pipeline ─► SerializationProcessor (array to payload), DeserializationProcessor (payload to array)
kariricode/contract container ─► SerializerServiceProvider: registry, engine, AttributeSerializer
```

## Index

| Document | Subject |
|---|---|
| [ADR-001](adr/ADR-001-encoders-registry-and-parameters.md) | Encoders behind a registry, one format each; parameters through typed readers |
| [ADR-002](adr/ADR-002-plain-data-or-a-refusal.md) | Plain data or a refusal: what the serializer writes and returns |
| [ADR-003](adr/ADR-003-attributes-through-the-inspection-ports.md) | Opt-in `#[Serialize]` through the kariricode/contract Inspection ports; payloads into type-checked copies |
| [ADR-004](adr/ADR-004-error-codes-and-families.md) | Error codes SER 3500–3599 on the exception families |
| [ADR-005](adr/ADR-005-xml-without-document-types.md) | XML without document types; attributes, text and lists |
| [ADR-006](adr/ADR-006-observer-and-contract-integrations.md) | The observer, the contract Processor, Serializer and ServiceProvider |
| [ADR-007](adr/ADR-007-toolchain-through-kcode.md) | Quality gates through KaririCode Devkit |
| [ADR-008](adr/ADR-008-csv-and-query-strings-without-losses.md) | CSV per RFC 4180 and query strings without `parse_str()` |
| [ADR-009](adr/ADR-009-specification-4.8.1-failures-and-a-serialize-lane.md) | Specification 4.8.1: one rule per named constructor, typed failure data, a serialize lane |
| [ADR-010](adr/ADR-010-strict-json-and-one-canonical-text.md) | Strict JSON, and one canonical text per JSON value (RFC 8785) |
| [ADR-011](adr/ADR-011-opt-in-exact-json-number-observation.md) | Opt-in exact numeric observations, released in 4.0.0; normal strict reads and canonical digests remain unchanged |
| [ADR-012](adr/ADR-012-remove-legacy-exception-construction.md) | 4.0.0 release: remove legacy exception construction |
| [SPEC-001](spec/SPEC-001-serialization-engine.md) | The engine: registry, context, plain data, results, events, attributes, integrations |
| [SPEC-002](spec/SPEC-002-format-reference.md) | The four formats; strict JSON and canonical text |
| [CONFORMANCE-V4100-DISPOSITION](quality/CONFORMANCE-V4100-DISPOSITION.md) | The conformance review of 4.0.0 against Specification 4.10.0 |
| [ASVS-V5-L2-DISPOSITION](quality/ASVS-V5-L2-DISPOSITION.md) | Component-level ASVS 5.0 L2 evidence and open requirements |
| [Strict JSON reader performance study](quality/STRICT-JSON-READER-PERFORMANCE-STUDY.md) | The instruction regression a consumer measured in the strict reader, and its correction in 4.0.1 |
| [QD-V4120-COMPLIANCE](quality/QD-V4120-COMPLIANCE.md) | Quality record of this version against Specification 4.12.0 |
| [QD-V4110-COMPLIANCE](quality/QD-V4110-COMPLIANCE.md) | Quality record of 5.1.0 against Specification 4.11.0 |
| [QD-V4103-COMPLIANCE](quality/QD-V4103-COMPLIANCE.md) | Quality record of 4.0.0 against Specification 4.10.3 |
| [QD-V4100-COMPLIANCE](quality/QD-V4100-COMPLIANCE.md) | Measurements taken before 4.0.0 against Specification 4.10.0 |
| [QD-V480-COMPLIANCE](quality/QD-V480-COMPLIANCE.md) | Measured gate results of 3.3.0 against Specification 4.8.1 |
| [QD-V460-COMPLIANCE](quality/QD-V460-COMPLIANCE.md) | Measured gate results of 3.0.0 against Specification 4.6 |
| [QD-V433-COMPLIANCE](quality/QD-V433-COMPLIANCE.md) | Quality record against Spec V4.3.3 |
| [Canonical JSON cursor performance study](quality/CANONICAL-JSON-PERFORMANCE-STUDY.md) | The instructions of the canonical writer before and after its correction in 4.0.1 |
| [QD-V4103 patch 4.0.1](quality/QD-V4103-PATCH-4101.md) | Combined performance patch and measured controls |
