# QD — Serializer Exception 3 and Specification 4.11.0 migration

Status: candidate; not admitted. Date: 2026-12-28.

## Scope and authority

The maintained Exception 3.0.1 distribution replaces the end-of-life 2.x
line. The runtime source and formal performance reference are unchanged.
The dependency requirement is breaking; the release version and signed
publication remain subject to maintainer admission. The published version
continues to be 4.0.1.

- Specification v4.11.0, source `21e853c`, E-101 (§17.2 and §33).
- DevKit v1.15.0, PHAR SHA-256
  `27d68088e0d467b7c1f2a3349dab10608198415d88ef086192c7b56169a1bc9a`.
- Previous measured dependency candidate: [PR 25](https://github.com/KaririCode-PHP/serializer/pull/25),
  `d1db06b7ec8f8ec0644e538902b35bca273b032a`.
- [Dependency migration evidence](EXCEPTION-3-COMPATIBILITY.md) and
  [historical release evidence](QD-V4103-PATCH-4101.md).

## Automated controls

The earlier strict dependency candidate passed 798 tests / 32,390 assertions,
52 executable examples (two illustrative), and strict Composer validation.
The 4.11.0 documentation and metadata successor was then checked locally
with the same pinned toolchain and installed dependencies: style, PHPStan,
PHPUnit (798/32,390), Psalm level 1, specification check (8/8, zero warnings),
documentation verification/lint/references/examples (52/52, two illustrative),
complexity (249 methods, zero breaches), performance audit (55 files, zero
findings), strict Composer validation and locked dependency audit passed.
The parallel Psalm process could not create a Unix socket in this environment;
the official DevKit single-threaded invocation completed without errors.
This is an execution-mode limitation, not a suppressed finding.
The full exact-successor campaign, hosted CI and admission remain separate.

## Not automated

E-101 README review of the successor to PR 25's dependency-only tree:
the introduction describes the actual wire representation and DTO
capabilities without framework or service prerequisites; Overview maps the
principal use cases and application boundaries; Features covers the public
format engines and registry, plain data, strict JSON and numeric observation,
canonical JSON, XML, CSV, query strings, immutable attributed DTOs, typed
errors, configuration, service provider, pipeline adapters and event results.
Representative guides and executable examples are linked. The published
version is distinguished from the candidate; quality and release evidence
remains under Conformance. There is no translated README in this repository.
The repository's engineering reviewer accepts this editorial scope;
independent G3 and complete G2 docblock review remain open.

## Admission disposition

| Gate | Status | Reason |
| --- | --- | --- |
| G1 | BLOCKED | Local checks above passed; full exact-successor campaign pending |
| G2 | BLOCKED | E-101 reviewed; full independent documentation disposition pending |
| G3 | NOT_RUN | Independent no-P0 review pending |
| G4 | PASS | Existing ARFA 1.3 L1 and ASVS 5.0 L2 declarations retained |
| G5 | NOT_RUN | Complete anti-pattern disposition pending |
| G6 | NOT_RUN | Exact-candidate independent security admission pending |

No gate or threshold is relaxed. A green ordinary CI is not an admission
verdict. Signed publication is not established.
