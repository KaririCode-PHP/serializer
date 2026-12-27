# Strict JSON reader compact-punctuation performance study

Date: 2026-12-27. Status: development candidate; not an admitted release.
Scope: `StrictJsonReader`, not `CanonicalJson` (the latter remains the separate
[issue 21](https://github.com/KaririCode-PHP/serializer/issues/21)). No
change to the grammar, limits, numeric fidelity, observations or public API.

## Measured consumer regression

The signed Serializer 4.0.0 dependency was functionally compatible with
AI Platform's structured-response pipeline, but its unchanged §13.4
`bounded-chat` lane failed with approximately +6.85% OPcache instructions
on the recorded PHP 8.4.29 hosted runtime. See exact [Platform PR 12 run](https://github.com/KaririCode-PHP/ai-platform/actions/runs/52119826806),
[PR 13 run](https://github.com/KaririCode-PHP/ai-platform/actions/runs/52119858935)
and [PR 14 run](https://github.com/KaririCode-PHP/ai-platform/actions/runs/52119895387).
The dependency-only migrations were reverted without rewriting history or
recalibrating the baseline. The pipeline's measured lane calls `read()`,
not the canonical writer.

The previous read traversed validated data with recursive PHP frames; the
current iterative reader must preserve native-stack safety at its documented
depth. The proposed improvement avoids unconditional native whitespace
scans when validated JSON contains compact punctuation. A comma can be
consumed directly, then whitespace is scanned only as needed. The shared
iterative machine, native `json_validate`, duplicate-name checking and
observation enter/leave/order remain unchanged. At these positions in a
validated JSON document only JSON whitespace is below U+0021.

## Same-machine diagnostic

PHP 8.4.29 / Valgrind 3.24.0, admitted DevKit 1.14.1. Workload:
AI Platform `tools/quality/lane-chat.php` at dependency-only candidate
`0c3541b50c21a5e0a2e5bdf555cb64942168bb2f`, including signed-reference
3.3.0 lock from the equivalent predecessor/restoration tree. Both official
Composer packages were installed from their released lock references:
3.3.0 `0e0b60c4c934fe565af17bbe3b0ccec122b3ac6b`,
4.0.0 `79e23991f282210ec2df4ce9e0bc408f0bdffc75`.
Only the candidate reader file was substituted into a disposable 4.0.0
installation for the third measurement. This is a source experiment,
not a released package or hosted consumer admission.

| Exact unmodified lane | OPcache instructions | JIT instructions |
| --- | ---: | ---: |
| Signed 3.3.0 | 11,786,087 | 9,566,884 |
| Signed 4.0.0 | 12,782,743 | 10,073,444 |
| Candidate reader | 11,565,663 | 8,820,864 |
| Candidate vs signed 4.0.0 | −9.52% | −12.43% |
| Candidate vs signed 3.3.0 | −1.87% | −7.80% |

The absolute local instruction counts differ from the recorded hosted
reference, so these same-machine comparisons are diagnostic evidence only.
A formal hosted comparison of the same workload, same pinned tools and
same 1% tolerance remains required before declaring the consumer
regression closed. Neither the workload nor any baseline was changed.

The Serializer's own unmodified instruction gate passed locally: OPcache
159,931,415 against 159,600,421 (+0.2074%); JIT 123,557,431 against
127,949,431 (−3.4326%); zero GC runs in both modes. The mandatory 1%
threshold remains unchanged.

## Behavior checks

Full local quality: 796 tests / 32,360 assertions; PHPStan maximum, Psalm 1,
coding standard and PHPUnit passed. Complexity: 248 methods, zero breaches;
algorithmic audit: 55 files, zero findings. Under genuine Xdebug 3.4.5,
121 focused reader tests / 9,610 assertions passed, including deep traversal.
The focused mutation run generated 143 mutants: 141 direct test kills,
2 escapes, 100% mutation code coverage, MSI 98.6%, no errors or timeouts.
Both survivors are unchanged code (near PHP's maximum validator depth and
array-list normalization), not changed-path survivors.

The independent spacing differential ran 10,000 deterministic synthetic
inputs in both plain and observed modes against the exact released reader
and this candidate. All 20,000 results, including ordinary rejected inputs,
matched the serialized output/refusal digest
`d4d9a46879b9c5fbc6ffdb793b0c06004e46110b2b647c7166d781e6841ff893`.
It also preserves exact observation offsets; the permanent suite covers
compact, before-comma, after-comma and mixed whitespace layouts.

Reproduce the differential from a verified 4.0.0 tag and candidate checkout:

```bash
git show v4.0.0:src/Core/StrictJsonReader.php > /tmp/strict-reader-v4.php
php tools/quality/reader-spacing-differential.php vendor/autoload.php /tmp/strict-reader-v4.php
php tools/quality/reader-spacing-differential.php vendor/autoload.php
```

The official gates use `kcode --no-docker quality`, `kcode --no-docker
complexity src`, `kcode --no-docker perf:audit`, and `kcode --no-docker
perf:cachegrind --json` with each repository's own committed configuration.
No release or admission is claimed by this record.
