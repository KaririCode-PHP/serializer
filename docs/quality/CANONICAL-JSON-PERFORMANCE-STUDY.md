# Bounded CanonicalJson cursor performance study

Date: 2026-12-27. Status: development candidate, not release admission.
This addresses [issue 21](https://github.com/KaririCode-PHP/serializer/issues/21)
independently of the strict JSON reader. No canonical representation,
depth boundary, validation precedence, public API, formal benchmark or
performance tolerance is changed.

The released iterative writer saves and removes a frame for every child,
including scalars. The candidate retains the active container and its
cursor in local variables. A frame is saved only when descent suspends
its parent; completing a child restores the parent's original cursor and
path. Canonical ordering and depth accounting continue to use the same
sorted names and number of active ancestors. No recursive fallback is
introduced.

## Paired steady-pass evidence

Exact historical diagnostic workload `canonical-lane.php`, SHA-256
`81930f0ca66acfd70e6676d36e3e1a09ba2dac752b78d365a7271629a7dfbbe6`,
was recovered unchanged. PHP 8.4.29 / Valgrind 3.24.0; PCOV and Xdebug
instrumentation disabled, OPcache enabled, tracing JIT separately enabled
and verified by the script. The same shallow document ran 1,000 times;
the same alternating object/list tree at depth 512 ran 20 times.
Every output was checked byte for byte. An additional run with exactly
2,000 or 40 repetitions respectively subtracts the one-pass instruction
count to isolate one steady pass, as in the DevKit method. The same
inputs, source binding, expected bytes, runner and modes were used in all
three comparisons.

| Lane | Original recursive `3bda5b4` | Released bounded `v4.0.0` | Candidate | vs released bounded |
| --- | ---: | ---: | ---: | ---: |
| Shallow OPcache | 91,948,820 | 129,014,941 | 107,838,414 | −16.4140% |
| Shallow JIT | 72,085,029 | 96,063,867 | 79,451,439 | −17.2931% |
| Deep OPcache | 115,199,412 | 159,825,351 | 136,458,008 | −14.6205% |
| Deep JIT | 93,924,810 | 120,694,554 | 101,601,586 | −15.8192% |

The independently reproduced original values are close to the earlier
[QD-V4100](QD-V4100-COMPLIANCE.md) table. The candidate is faster than the
signed bounded writer in all four lanes; it remains 8.17–18.45% above
the unsafe recursive reference. This does not claim recursive parity
or waive the formal performance gate. Full instructions including startup
also improved in every lane.

The canonical output digests remained identical throughout:

- Shallow: `9255ae85366d870d97344e6f141531e7291862a6910e402c1e9fd453afd542ab`.
- Deep: `f067b781e6675aa499f57acef9d854ca23bb351bcbc6ee5e51a55fee78a9fd25`.

The unmodified mandatory Serializer `serializer-serialize` lane also
passed, with 159,931,415 versus 159,600,421 OPcache (+0.2074%) and
123,557,431 versus 127,949,431 JIT (−3.4326%), zero GC runs and unchanged
1% tolerance. This supplemental benchmark does not replace that gate.

## Behavior and gate checks

Local exact development quality passed: 794 tests, 32,316 assertions,
PHPStan maximum, Psalm 1, and coding style. Complexity: 249 methods, zero
accepted breaches. Genuine Xdebug 3.4.5 focused 42 tests/550 assertions
passed, including depth 512 and first-error path. The targeted mutation
run generated 69 mutants, 67 direct kills, one escape (the root ancestor
count changed from zero to -1, equivalent within the documented positive
container-depth precondition) and one timeout (mutated terminal break
removed), MSI 98.55%, 100% mutation code coverage. The unmutated suite
passed. Errors and timeouts are not direct kills.

An independent deterministic 10,000-input differential against exact
released source compared canonical bytes or rejection codes/messages:
`5ac987076d3f0af894408b165002db76ff59856a306447a7936c406f145a2fdb`
in both runs. The fixtures include sibling resumption, nested maps/lists,
scalar roots, numeric rounding and depth checks.

## Reproduction

The repository now retains a formatted copy of the historical diagnostic
with a repetition multiplier, without changing the value construction,
expected bytes or order. It is separate from the formal DevKit lane.
Extract the selected exact revision and copy the script beside its
`source` directory; use the same verified runtime Composer autoloader for
all three comparisons. For the candidate use its exact commit, not
uncommitted changes. The diagnostic checks the reflected source file and
requested OPcache/JIT state.

```bash
mkdir -p /tmp/canonical-lane/source
git archive v4.0.0 src | tar -xf - -C /tmp/canonical-lane/source
cp tools/quality/canonical-lane-diagnostic.php /tmp/canonical-lane/
# Record each run's I refs, then subtract one-pass from two-pass counts.
valgrind --tool=cachegrind --cache-sim=no --cachegrind-out-file=/dev/null \
  php -d pcov.enabled=0 -d xdebug.mode=off -d opcache.enable_cli=1 \
  -d opcache.file_update_protection=0 -d opcache.jit=disable \
  -d opcache.jit_buffer_size=0 /tmp/canonical-lane/canonical-lane-diagnostic.php \
  "$PWD/vendor/autoload.php" shallow opcache 1
valgrind --tool=cachegrind --cache-sim=no --cachegrind-out-file=/dev/null \
  php -d pcov.enabled=0 -d xdebug.mode=off -d opcache.enable_cli=1 \
  -d opcache.file_update_protection=0 -d opcache.jit=disable \
  -d opcache.jit_buffer_size=0 /tmp/canonical-lane/canonical-lane-diagnostic.php \
  "$PWD/vendor/autoload.php" shallow opcache 2
```

Repeat for `deep`, and for `jit` with `opcache.jit=tracing` and
`opcache.jit_buffer_size=64M`. Compare exact `3bda5b4`, `v4.0.0` and the
candidate, not a reconstructed approximation. The independent differential
is reproduced on a verified release and candidate as follows:

```bash
git show v4.0.0:src/Core/CanonicalJson.php > /tmp/canonical-v4.php
php tools/quality/canonical-cursor-differential.php vendor/autoload.php /tmp/canonical-v4.php
php tools/quality/canonical-cursor-differential.php vendor/autoload.php
```

Full exact CI and applicable admission gates remain required before merge
or release. The historical release evidence stays unchanged.
