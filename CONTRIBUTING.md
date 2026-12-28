# Contributing to KaririCode Serializer

Part of the KaririCode Framework. Contributions follow **ARFA 1.3 (Level 1)**
and the current [KaririCode Specification V4.10.3](https://github.com/KaririCode-PHP/specification/tree/f59288c5ddefe818ded1db41fed4fe1a9058468b).
A pull request is mergeable only after its exact candidate satisfies all
applicable gates. `composer check` alone is not release admission.

## Requirements

- PHP 8.4+ with the dom, libxml and mbstring extensions, and Composer 2
- [KaririCode Devkit](https://github.com/KaririCode-PHP/devkit) (`kcode`)
  1.14.0, verified against its signed tag, pinned source commit, published
  SHA-256 and build attestation using the CI installer; pcov or Xdebug for
  mutation testing

The read-only CI job token is confined to the two fixed public DevKit tag
metadata requests. Asset downloads and the attestation verifier do not receive
that token. Denied, redirected or unverifiable metadata stops installation;
the synthetic transport test is not release-provenance evidence.

```bash
git clone https://github.com/KaririCode-PHP/serializer.git
cd serializer
composer install     # the runtime dependencies, from composer.lock
kcode init           # the toolchain pinned in devkit.php, into .kcode/ (ADR-007)
composer check       # cs-check, phpstan, psalm, complexity, the three suites, mutation
composer security    # validate, audit of both locks, secret scan, fail-closed suite
```

## Quality Gates

| Gate | Command | Must report |
|---|---|---|
| Tests | `composer test` (`kcode test --testsuite=unit` for one suite) | OK, no warnings, notices, risky tests or deprecations |
| Conformance | `composer test-conformance` | OK |
| PHPStan, level max, strict and PHPUnit rules, cognitive complexity ≤ 15, `src` and `tests` | `composer phpstan` | `[OK] No errors` |
| Psalm, error level 1 | `composer psalm` | `No errors found!` |
| PER Coding Style | `composer cs-check` (`composer cs-fix` to apply) | 0 files to fix |
| Complexity (§13) | `composer complexity` (`kcode complexity`) | cyclomatic ≤ 10, nesting ≤ 3, parameters ≤ 4; `tools/complexity-baseline.json` may only shrink |
| Mutation testing | `composer mutation` | MSI ≥ 80 and covered MSI ≥ 80 |
| Security | `composer security` (`kcode secret:scan`) | valid manifest and lock, no advisories in either lock, no secrets, the fail-closed suite (`kcode test --group=fail-closed`) OK |
| SBOM | `composer sbom` (`kcode sbom`) | CycloneDX 1.5 written to `sbom.cdx.json` |

A surviving mutant is either killed with a test or documented as equivalent
in the applicable candidate-bound quality record. Historical quality records
are preserved under `docs/quality/`.

## Code Standards

1. `declare(strict_types=1)` in every file; one class, interface, enum or
   trait per file.
2. Concrete classes are `final`; encoders, contexts, results, events,
   the attribute and settings are `final readonly`.
3. No `toArray()`/`fromArray()`/`jsonSerialize()`, no getters without logic
   (public readonly properties instead), no Manager/Helper/Util names.
4. No global or static mutable state: encoders are shared across
   requests, so they keep nothing between calls; code that touches
   libxml restores its settings.
5. Encoders write plain data or refuse it with
   `UnencodableDataException` and the path, and read a payload whole or
   refuse it with `MalformedPayloadException` — never a partial or
   rewritten result; they read their parameters through the typed
   readers, so a mistake throws `InvalidFormatException` on the first
   call (ADR-001, ADR-002, ADR-004).
6. Patterns anchor with `\A` and `\z`; comparisons are strict; scalars
   become text through `Core\ScalarText`.
7. Every exception carries a code from block 3500–3599 and implements
   `Exception\SerializerException` (ADR-004); `src` throws no SPL
   exception, and messages never quote values or payload text.
8. Calls with three or more arguments name them (Spec V4.10.3 §30).
9. A new built-in format gets an encoder in `Core/Encoder/`, a registration
   in `InMemoryEncoderRegistry::withDefaults()`, a section in SPEC-002
   and a suite with what it writes, reads, refuses and round-trips.

### Documentation

- Every type has a docblock with its role, preconditions, thread safety,
  side effects, an example and references (Spec V4.10.3 §17).
- No tautological docs ("Gets the…", "Serializes the…", "Represents a…")
  and no `{@inheritDoc}`.

### Testing

- Every behaviour change comes with a test; every bug fix with a regression
  test that fails on the previous code.
- Encoder suites go through the engine: data providers of what is
  written, read, refused (with the exact message and path) and round
  trips; the parameters with values of the wrong type and out of range.
- Multibyte and invalid UTF-8 input for every text format, both sides of
  every bound (the default `depth` included), and payloads built to
  break the grammar.
- Build exceptions inside a test, not in a data provider, so coverage and
  mutation testing attribute them to it.

## Architecture Decisions

Read `docs/adr/` before structural changes. New decisions get an ADR named
`ADR-NNN-title.md` with the sections Status, Date, Context (with Prior
Art), Decision, Consequences (Positive, Negative), Alternatives Considered
and References.

## Pull Request Process

1. Branch from `main`.
2. Write the failing test first.
3. Implement, then run `composer check`.
4. Add an entry under `[Unreleased]` in `CHANGELOG.md`.
5. Reference the ADRs and SPEC sections your change touches.
