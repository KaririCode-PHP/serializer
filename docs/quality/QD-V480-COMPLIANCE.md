# QD-V480-COMPLIANCE: kariricode/serializer

Quality record against KaririCode Specification 4.8.1 (§29.4), written from
measured runs: the CI run of `main` at `44adc9d72891a97a4edfb3b8b810cd016539d44c`
(2026-12-22), [run 51069257560](https://github.com/KaririCode-PHP/serializer/actions/runs/51069257560), on PHP 8.4.29 with
KaririCode Devkit 1.9.0 (`kcode.phar`, SHA-256
`a60e91f4e53086d371afae19967cfca9de83092665de304c2cfe7f8d24176d4b`) and the
tools locked in `devkit.lock`. The component version is 3.3.0, whose code is that of this revision.

**Status: PASS** — every §29.1 check that applies ran and passed.

**Standards:** Specification 4.8.1; ARFA 1.3 level 1; ASVS 5.0 level 2 (`composer.json`, `extra.kariricode`).

## Gates (§29.1)

| Check | Command | Budget | Measured | Result |
|---|---|---|---|---|
| Code style | `composer cs-check` | 0 files to fix, @PER-CS3x0 | Found 0 of 84 files to fix | pass |
| Static analysis | `composer phpstan` | level max, 0 errors, no baseline | no errors | pass |
| Type coverage | `composer psalm` | error level 1, 0 errors, no baseline | no errors | pass |
| Complexity | `composer complexity` | §13 budgets | 202 methods within the §13 budgets of the Specification 4.8.0; 0 accepted breaches | pass |
| Algorithmic cost | `kcode perf:audit` | 0 findings outside the baseline | 41 file(s) in 109 ms, 0 finding(s), 0 accepted by the baseline | pass |
| Instruction counts | `composer perf-cachegrind` | every lane within 1% of the baseline (§13.4) | serializer-serialize 177,393,689 (opcache, +0.50%) and 140,028,385 (jit, +0.21%) instructions per steady pass against 3.2.1 measured on the same build, PHP 8.4.28, with `opcache.file_update_protection=0` (local run; ADR-009). That build counts more than the baseline's for 3.2.1 too: see Reproduction | pass |
| Unit tests | `composer test` | every suite passes; failOn* set | 672 tests, 12913 assertions | pass |
| Mutation | `composer mutation` | MSI and covered MSI ≥ 80% | covered-code MSI 99%, mutation code coverage 100%, 13 escaped | pass |
| Security | `composer security` | no advisory; secret scan clean | no advisory, secret-scan: 0 finding(s) | pass |
| Specification | `kcode spec:check` | 0 failed | passed (7 passed, 1 warning(s), 0 failed, 0 incomplete) | pass |
| Examples (§17.3) | `kcode docs:examples:run` | 0 failed | 5 examples: 3 passed, 0 failed, 2 illustrative not run. | pass |

PHPStan and Psalm run without a baseline, and the `perf:audit` baseline is empty. `psalm.xml` suppresses `NoInterfaceProperties` (see the file).

The warning of `kcode spec:check` says that kcode 1.9.0 checks against the
4.8.0 manifest it bundles while the component declares 4.8.1, a patch that
changes no rule (E-093). The PER-CS rule set takes its canonical name,
`@PER-CS3x0`, which clears the second warning of the run.

## Reproduction

CI repeats every row above but the instruction counts on each push to `main`
and on each pull request. CI does not install Valgrind: `composer
perf-cachegrind` runs where it is installed, against the baseline in
`tools/quality/devkit-instructions.json` (PHP 8.4.28, OPcache with and
without the JIT; ADR-009).

Counts compare on one PHP build only (§13.4). The local run used the
deb.sury.org package of PHP 8.4.28 for Ubuntu 24.04, where 3.2.1 counts
176,512,220 (opcache) and 139,731,137 (jit): 4.87% and 4.45% above the
baseline, with the `src/` of 3.1.0, which the baseline counted. `kcode`
therefore reports every version as regressed there, and the row compares
3.3.0 with 3.2.1.

## Not automated

Open, not scored (E-006):

- G2: the content criteria C1–C5 of the documentation, beyond the examples
  that run.
- G3: a manual review for P0 issues.
- The coverage floors of §19.5: CI does not publish a coverage report.

## Open items

| Item | Owner |
|---|---|
| Signed tag for the release (§32.2) | author |
