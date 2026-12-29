# ASVS 5.0 level 2 component disposition

**Revision reviewed first:** `cc92f092c1d98a7cddea5fae158710377ce4813c`. **Review status at that revision:** incomplete, with one requirement blocked. The review of 4.0.0 below closed it: 31 component PASS, 222 NOT_APPLICABLE, none blocked.

The scope is the Serializer PHP library, not the consuming deployment. The
253 level 1/2 requirements are enumerated from the official ASVS 5.0 English
catalog. A component PASS is bounded to the responsibility and evidence
described. NOT_APPLICABLE means no such component responsibility; it does
not waive the requirement for a consuming application. The dependency maintenance disposition and independent reviewer acceptance remain open; this is not a release
certificate. The G6 scan and fail-closed tests are tied to the exact candidate
in QD-V4100-COMPLIANCE.md.

Source: [OWASP ASVS 5.0.0](https://github.com/OWASP/ASVS/tree/v5.0.0/5.0/en).

Counts: 30 component PASS, 1 BLOCKED, 222 NOT_APPLICABLE.

## Subsequent maintenance evidence (2026-12-27)

The exact DevKit 1.14.0 migration candidate
`70908c9df5fa2c125953ad9981cb97529de5f42d` removes the abandoned analyser
and retains every other locked package version and reference. Its
independently pinned [G6 run 52026464759](https://github.com/KaririCode-PHP/serializer/actions/runs/52026464759)
passed all six providers with no findings, both Composer audits complete,
and 185 fail-closed tests / 481 assertions. The source archive SHA-256 is
`f78d16a73ae28dd38f74a1bc15bb73efb306c8f81f2e108540494fd93a2c828b`
and the canonical evidence SHA-256 is
`0d45d491d0f90983bec125be42ecf9faca3781ce48702a3db5cf310f5d276a56`.
An independent local recomputation with the admitted 1.14.0 PHAR
returned the same valid, passing decision. This resolves the identified
abandoned-package maintenance blocker in that lock, not the need for
exact-candidate security evidence on subsequent changes. The historical
dispositions below remain scoped to cc92f09.

## 4.0.0 measured candidate review (2026-12-27)

For exact runtime `698203e`, the [current quality record](QD-V4103-COMPLIANCE.md)
links the independently verified ecosystem owner G6 evidence. Both
locked Composer providers, both OpenGrep providers, Gitleaks and
Psalm taint completed with zero findings. The fail-closed suite passed
190 tests / 490 assertions and the original toolchain maintenance
finding is resolved: DevKit 1.14.0 removes the abandoned analyser,
retains all other locked package versions and references, and preserves
the numerical 1.3.0 cognitive reference. The current component-scoped
disposition of 15.1.2 is PASS, not a waiver. The 253 applicable level
1/2 entries are now reviewed as 31 component PASS and 222
NOT_APPLICABLE; none is blocked for the measured runtime. The owner
approved the independent scopes and dispositions on 2026-12-27.
The new depth-safe write and detached result/event controls reinforce
the previously documented 1.4.1, 15.2.2 and 16.5.3 evidence without
changing applicability. This is not a claim about a consuming
deployment and does not transfer the exact G6 verdict to a later
metadata or source revision. The historical table below records its
original measured scope.

## Applicable controls

| ASVS | Level | Disposition | Evidence and scope |
|---|---:|---|---|
| 1.1.1 | 2 | PASS | StrictJsonReaderTest, QueryStringEncoderTest and XmlEncoderTest: single format-specific decode; no implicit recursive decoding. |
| 1.1.2 | 2 | PASS | Encoder suites for JSON, CSV, XML and query strings: output is format-specific; a downstream interpreter requires its own context encoding. |
| 1.2.1 | 1 | PASS | XmlEncoderTest and XmlBuilder: XML node/attribute text encoded by DOM; HTML, CSS and HTTP header contexts belong to consumers. |
| 1.2.2 | 1 | PASS | QueryStringEncoderTest: names and values encoded for query components; URL scheme selection and dispatch are not package functions. |
| 1.2.3 | 1 | PASS | JsonEncoderTest, CanonicalJsonTest: native JSON encoding on string values; strict structure and escaped characters. |
| 1.3.2 | 1 | PASS | Runtime source review, six-provider G6: no evaluation of payloads as code; DTO target selected by trusted caller. |
| 1.3.6 | 2 | PASS | XmlEncoderTest: DOCTYPE refused and native non-network/no-XXE flags; no outbound fetch API. |
| 1.3.10 | 2 | PASS | CanonicalNumber uses a fixed sprintf format; exception diagnostics use fixed rule text and quoted fields (ExceptionShapeTest, ExceptionsTest). |
| 1.4.1 | 2 | PASS | PHP managed runtime, bounded iterative traversals and native Xdebug depth suites; no native pointer arithmetic in src. |
| 1.4.2 | 2 | PASS | CanonicalNumberTest, ObservedJsonTest, StrictJsonReaderTest, QueryStringEncoderTest: integer limits and precision; index overflow rejected. |
| 1.4.3 | 2 | PASS | XmlEncoderTest restores libxml state and releases error buffer; StrictJsonReaderTest failure isolation and managed PHP object/array lifetime. |
| 1.5.1 | 1 | PASS | XmlEncoderTest: rejects DOCTYPE and external entities, requires native NO_XXE when supported; CI modern libxml proof. |
| 1.5.2 | 2 | PASS | AttributeSerializerTest and XmlEncoderTest: no payload-selected arbitrary PHP object creation, annotated trusted target copied and typed. |
| 2.1.1 | 1 | PASS | SPEC-001, SPEC-002 and SECURITY.md define grammars, supported values, typed attributes and limits. |
| 2.2.1 | 1 | PASS | All format encoder suites, PropertyTypeTest, ObservedJsonTest: grammar, explicit parameter and value limits, refusal of invalid types. |
| 2.2.2 | 1 | PASS | StrictJsonReader and AttributeSerializer enforce server-side grammar and property checks independently of client. |
| 13.1.1 | 2 | PASS | SECURITY.md supply-chain and threat model identify no runtime network/file/process access; dependencies and optional property inspector identified. |
| 14.2.3 | 2 | PASS | No network clients or tracking; serializer outputs only to caller; XML external entities and networking refused by XmlEncoderTest. Application chooses recipients. |
| 15.1.1 | 1 | PASS | SECURITY.md owner-approved internal remediation and update policy. |
| 15.1.2 | 2 | BLOCKED | Exact SBOM (116 components, 217 edges, no unresolved requirements), pinned locks and independent two Composer audits. Both runtime libraries are maintained, but one locked engineering dependency is abandoned; see DevKit issue 115. The inventory is complete, maintenance is not. |
| 15.1.3 | 2 | PASS | SECURITY.md availability boundary documents depth, bytes, work, transport and concurrency responsibilities. |
| 15.2.1 | 1 | PASS | Dated review, 2026-12-26, under the newly effective owner policy: both locked audits clean, no identified applicable advisory has exceeded a remediation target. Ordinary update candidates and the abandoned engineering dependency are recorded below. This establishes the current disposition, not historical compliance before the policy existed. |
| 15.2.2 | 2 | PASS | Bounded component scope: observed JSON byte/work limits, strict depth and reference-cycle tests, XML restrictive parser, and the supplemental nine low-memory refusals plus two successful reuse controls below. Caller owns transport byte limits, CSV record limits and concurrent workload budgets; this is not deployment availability evidence. |
| 15.2.3 | 2 | PASS | Exact git archive inventory and .gitattributes exclude tests, examples under docs, tools, development configs and CI. Consumer deploys without development packages. |
| 15.3.1 | 1 | PASS | AttributeSerializerTest: only explicitly annotated fields and selected groups; plain arrays are explicitly selected by caller. |
| 15.3.3 | 2 | PASS | AttributeSerializerTest and PropertyTypeTest: annotation, group and type checks before writing copied trusted target. |
| 15.3.5 | 2 | PASS | PropertyTypeTest, StrictJsonReaderTest, CanonicalNumberTest, QueryStringEncoderTest: type and strict bounds, no silent type coercion. |
| 16.2.5 | 2 | PASS | SECURITY.md explicitly distinguishes diagnostic data from opt-in payload-bearing events; ExceptionsTest verifies no payload value in fixed diagnostics. Consumer owns logging configuration. |
| 16.4.1 | 2 | PASS | ExceptionShapeTest and ExceptionsTest: diagnostic fields quoted through kariricode/exception; no logger sink in package. |
| 16.5.1 | 2 | PASS | ExceptionShapeTest and ExceptionsTest: fixed sanitized exception messages, original cause retained for trusted diagnostics; HTTP error boundary must not expose previous or stack. |
| 16.5.3 | 2 | PASS | 185 fail-closed tests, 481 assertions; failed decoding and property application are not successful results, original target retained. |

## Non-applicable controls by responsibility

| ASVS IDs | Disposition | Scope justification |
|---|---|---|
| 1.2.4 | NOT_APPLICABLE | No database or SQL/NoSQL query execution. |
| 1.2.5 | NOT_APPLICABLE | No OS command execution. |
| 1.2.6 | NOT_APPLICABLE | No LDAP operations. |
| 1.2.7 | NOT_APPLICABLE | No XPath expression evaluation. |
| 1.2.8 | NOT_APPLICABLE | No LaTeX processor. |
| 1.2.9 | NOT_APPLICABLE | No untrusted regular-expression construction; regex patterns are fixed. |
| 1.3.1 | NOT_APPLICABLE | No HTML/WYSIWYG sanitizer; an XML/JSON serializer is not an HTML sanitizer. |
| 1.3.3 | NOT_APPLICABLE | No arbitrary dangerous interpreter or general-purpose sanitizer; format-specific encoding covered by 1.1.2, 1.2.1–3. Application applies context requirements. |
| 1.3.4 | NOT_APPLICABLE | No SVG execution or sanitizer. |
| 1.3.5 | NOT_APPLICABLE | No scriptable stylesheet/template/markup execution. |
| 1.3.7 | NOT_APPLICABLE | No executable templates. |
| 1.3.8 | NOT_APPLICABLE | No JNDI queries. |
| 1.3.9 | NOT_APPLICABLE | No Memcached client. |
| 1.3.11 | NOT_APPLICABLE | No SMTP/IMAP or mail client. |
| 2.1.2 | NOT_APPLICABLE | No domain-specific combination rules such as postal addresses; caller owns business validation. |
| 2.1.3 | NOT_APPLICABLE | No per-user/global business policy; technical limits documented under 15.1.3. |
| 2.2.3 | NOT_APPLICABLE | No cross-field business semantics; package validates formats and property types, not application domain combinations. |
| 2.3.1 | NOT_APPLICABLE | No user workflow or business process ordering. |
| 2.3.2 | NOT_APPLICABLE | No business-limit or quota policy; technical limits reviewed under 15.2.2. |
| 2.3.3 | NOT_APPLICABLE | No business persistence or transaction manager; target-copy failure isolation is covered in 16.5.3. |
| 2.3.4 | NOT_APPLICABLE | No resource booking or business locks. |
| 2.4.1 | NOT_APPLICABLE | No service endpoint, user identity or request-rate control; workload limits split between package and consuming application (15.2.2). |
| 3.2.1, 3.2.2, 3.3.1, 3.3.2, 3.3.3, 3.3.4, 3.4.1, 3.4.2, 3.4.3, 3.4.4, 3.4.5, 3.4.6, 3.5.1, 3.5.2, 3.5.3, 3.5.4, 3.5.5, 3.7.1, 3.7.2 | NOT_APPLICABLE | No web frontend, browser DOM, cookies, or client-side rendering. |
| 4.1.1, 4.1.2, 4.1.3, 4.2.1, 4.3.1, 4.3.2, 4.4.1, 4.4.2, 4.4.3, 4.4.4 | NOT_APPLICABLE | No HTTP, GraphQL or WebSocket server/client, headers, transport framing or endpoints. |
| 5.1.1, 5.2.1, 5.2.2, 5.2.3, 5.3.1, 5.3.2, 5.4.1, 5.4.2, 5.4.3 | NOT_APPLICABLE | No file upload, archive unpacking, storage, serving or filesystem path APIs. The caller provides in-memory bytes. |
| 6.1.1, 6.1.2, 6.1.3, 6.2.1, 6.2.2, 6.2.3, 6.2.4, 6.2.5, 6.2.6, 6.2.7, 6.2.8, 6.2.9, 6.2.10, 6.2.11, 6.2.12, 6.3.1, 6.3.2, 6.3.3, 6.3.4, 6.4.1, 6.4.2, 6.4.3, 6.4.4, 6.5.1, 6.5.2, 6.5.3, 6.5.4, 6.5.5, 6.6.1, 6.6.2, 6.6.3, 6.8.1, 6.8.2, 6.8.3, 6.8.4 | NOT_APPLICABLE | No identity, credentials, authentication, passwords, MFA or account recovery. |
| 7.1.1, 7.1.2, 7.1.3, 7.2.1, 7.2.2, 7.2.3, 7.2.4, 7.3.1, 7.3.2, 7.4.1, 7.4.2, 7.4.3, 7.4.4, 7.4.5, 7.5.1, 7.5.2, 7.6.1, 7.6.2 | NOT_APPLICABLE | No session creation, token lifecycle or session binding. |
| 8.1.1, 8.1.2, 8.2.1, 8.2.2, 8.2.3, 8.3.1, 8.4.1 | NOT_APPLICABLE | No authorization engine or access-control subject/resource model. Attribute allowlisting is covered under 15.3.3; application authorizes data before passing it. |
| 9.1.1, 9.1.2, 9.1.3, 9.2.1, 9.2.2, 9.2.3, 9.2.4 | NOT_APPLICABLE | No JWT or self-contained security token issuance or validation. |
| 10.1.1, 10.1.2, 10.2.1, 10.2.2, 10.3.1, 10.3.2, 10.3.3, 10.3.4, 10.4.1, 10.4.2, 10.4.3, 10.4.4, 10.4.5, 10.4.6, 10.4.7, 10.4.8, 10.4.9, 10.4.10, 10.4.11, 10.5.1, 10.5.2, 10.5.3, 10.5.4, 10.5.5, 10.6.1, 10.6.2, 10.7.1, 10.7.2, 10.7.3 | NOT_APPLICABLE | No OAuth/OIDC endpoints, tokens, consent, clients or identity providers. |
| 11.1.1, 11.1.2, 11.2.1, 11.2.2, 11.2.3, 11.3.1, 11.3.2, 11.3.3, 11.4.1, 11.4.2, 11.4.3, 11.4.4, 11.5.1, 11.6.1 | NOT_APPLICABLE | No cryptographic primitives, key generation, encryption or digest calculation in src. CanonicalJson returns canonical bytes; the caller chooses and applies cryptography. |
| 12.1.1, 12.1.2, 12.1.3, 12.2.1, 12.2.2, 12.3.1, 12.3.2, 12.3.3, 12.3.4 | NOT_APPLICABLE | No network/TLS transport or certificates. |
| 13.2.1, 13.2.2, 13.2.3, 13.2.4, 13.2.5, 13.3.1, 13.3.2, 13.4.1, 13.4.2, 13.4.3, 13.4.4, 13.4.5 | NOT_APPLICABLE | No runtime service authentication, secrets store, web server, remote resource configuration or deployment mode. Runtime dependency/communication scope is covered under 13.1.1; XXE under 1.5.1. |
| 14.1.1, 14.1.2, 14.2.1, 14.2.2, 14.2.4, 14.3.1, 14.3.2, 14.3.3 | NOT_APPLICABLE | No persistent data store, cache, HTTP endpoint, browser or application-specific sensitivity classification. The caller selects data and protection policies; no outbound network (14.2.3). |
| 15.3.2 | NOT_APPLICABLE | No outbound HTTP client or redirect behavior. |
| 15.3.4 | NOT_APPLICABLE | No proxy/middleware or trusted IP fields. |
| 15.3.6 | NOT_APPLICABLE | No JavaScript runtime or generated executable JavaScript. |
| 15.3.7 | NOT_APPLICABLE | No combination of HTTP request inputs from different sources. Query-string duplicate/append behavior is explicitly documented by SPEC-002 and tested; caller owns HTTP parameter-pollution policy. |
| 16.1.1, 16.2.1, 16.2.2, 16.2.3, 16.2.4, 16.3.1, 16.3.2, 16.3.3, 16.3.4, 16.4.2, 16.4.3, 16.5.2 | NOT_APPLICABLE | No logs, log transport, logging configuration, authentication or external-resource clients; the caller owns event handling and application logs. Diagnostic and fail-closed controls are covered separately. |
| 17.1.1, 17.2.1, 17.2.2, 17.2.3, 17.2.4, 17.3.1, 17.3.2 | NOT_APPLICABLE | No WebRTC or real-time communication implementation. |

## Dated dependency and resource review

Review date: 2026-12-26. Candidate and lock digests are listed in the
[exact runtime QD](QD-V4100-COMPLIANCE.md). Both locked Composer audits and
both `composer outdated --locked --format=json` diagnostics completed
with exit 0. The latter identified 44 update candidates: two runtime
compatible updates (Contract 2.16.0 to 2.17.2 and Exception 2.1.10 to 2.2.2)
and 42 engineering updates (19 compatible, 23 potentially major).
These are recorded for separate compatibility and admission review, not
an instruction to update the current candidate. The next routine review
is due within 30 days and a review is required before release. The two
outdated reports have SHA-256 digests
`d471a8cbaaaa70e4e5a31cfedb13d5aad82bae2c86c9e194fff198646d139ee6` and
`53361563168f7b44c3fd4388bdcb1138f6e06d016768423d079f89476dffca35`.

The engineering dependency tomasvotruba/cognitive-complexity 1.2.0 is
abandoned according to the package repository metadata. Its suggested
successor is not equivalent: a controlled run with PHPStan 2.3.7 accepted
a method scoring 16 where the existing rule rejects it. The maintenance
finding is tracked in [DevKit issue 115](https://github.com/KaririCode-PHP/devkit/issues/115).
The existing numeric gate remains active. No library or threshold was
changed for this review. No known applicable vulnerability is reported;
the maintenance status is separately BLOCKED under 15.1.2.

Supplemental availability probe on the exact runtime, PHP 8.4.29 with
16 MiB memory ceiling: nine expected refusals (UTF-8 reference cycle,
direct JSON cycle, engine reference cycle, strict JSON depth, observed JSON
depth, observed byte budget, observed work budget, query depth and XML
entity expansion); two positive post-failure reuse controls. Peak memory
was 4 MiB and all refusals completed within 4.7 ms in this environment.
This complements the DevKit suite, not replaces it. The source and output
SHA-256 digests are
`7758fc9076436e13f071578ac8fe589aca6dc6b05b70beeab8ac75bae5094bfd` and
`348101c23386efd60d21f36c4324d40b138f959b9059e41dab4060ed590b8a7a`.
The in-memory public formats do not own HTTP ingress, request rates, CSV
record budgets or process scheduling; application limits remain mandatory.
No availability guarantee for a consuming deployment is inferred.

## Open evidence

- 15.1.2: Resolve the abandoned locked engineering dependency under DevKit issue 115, without weakening cognitive-complexity enforcement.
- Independent G2/G3 and current G5 review; no admission inferred from this map.
