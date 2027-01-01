# PHPUnit

The PHPUnit CI tool directory. Like every tool under `.github/ci/`, it carries
its own `composer.json` and vendor tree, and is driven through the root
`composer.json` script shortcuts rather than invoked directly.

| Root script                      | Runs                                           |
| -------------------------------- | ---------------------------------------------- |
| `phpunit`                        | The suite in four processes, no coverage       |
| `phpunit-coverage`               | The same with **line** coverage — the gate     |
| `phpunit-path-coverage`          | The suite with **branch/path** coverage        |
| `phpunit-path-coverage-parallel` | Branch/path coverage, sharded across processes |
| `phpunit-path-coverage-shard`    | A single named shard                           |
| `phpunit-path-coverage-merge`    | Merge existing shard results and report        |

`phpunit-coverage` is the enforced 100% gate. The branch and path coverage below
does not change it.

The suite in four processes
---------------------------

`parallel-tests.sh` runs the suite in four groups of test directories, one
process for each group. A GitHub runner has four cores. Each group runs in a
random order, and its output names the seed.

A new component needs no change in the script. The last group takes every
directory that no other group names, and the script fails when a test file is in
no group.

`phpunit-coverage` merges the coverage of the groups with `phpcov`. It writes
`build/logs/clover.xml` and `build/cov/coverage.cov`, and outside CI also the
HTML report in `coverage-html/`.

Each group has its own storage directory (see
[Three things to know](#three-things-to-know)). A test that needs the default
storage path sets it:

```php
Directory::$storagePath = 'storage';
```

Run one test directly, without the script:

```bash
cd .github/ci/phpunit
vendor/bin/phpunit --no-coverage ../../../tests/Tests/Unit/Support/Time/MicrotimeTest.php
```

Parallel branch and path coverage
---------------------------------

`phpunit-path-coverage` runs the whole suite in a single process under Xdebug
path instrumentation. That instrumentation is roughly an order of magnitude
slower than line coverage, so the serial run takes **~32 minutes** and exceeds
Composer's default 300s process timeout (it needs `COMPOSER_PROCESS_TIMEOUT=0`).
In practice that meant branch coverage was never actually looked at.

`phpunit-path-coverage-parallel` runs the same work as one process per
component, concurrently, then merges the results:

```bash
composer phpunit-path-coverage-parallel
```

Wall-clock becomes roughly the slowest single shard instead of the sum of all
of them — measured at **190s versus 1942s serially** (10x, on 10 cores), with
the `Http` shard as the floor at ~171s.

### How it works

1. **`phpunit.path-coverage.xml.dist`** declares one `<testsuite>` per
   top-level component, mirroring `src/Valkyrja/<Component>`, plus `Functional`.
   The suites are disjoint and together cover the whole `tests/` tree, so a run
   with no testsuite filter still collects every test exactly once.
2. **`path-coverage-shards.sh`** runs one PHPUnit process per testsuite, capped
   at the CPU count, each writing its own serialized `.cov`.
3. **`phpcov`** merges the shard files into a single coverage set.
4. **`path-coverage-report.php`** prints the merged line and branch totals and
   asserts the thresholds. It computes both totals from the shard files.

Every shard shares the identical `<source>` denominator (all of `src`), and the
merged report is the union of all shards, so a shard cannot quietly drop classes
from the total.

### Options

All are environment variables:

| Variable         | Effect                                                     |
| ---------------- | ---------------------------------------------------------- |
| `JOBS`           | Max concurrent shards (default: CPU count)                 |
| `REQUIRE_LINE`   | Fail if merged line coverage is under this (default 100)   |
| `REQUIRE_BRANCH` | Fail if merged branch coverage is under this (default 100) |
| `GAPS=1`         | List every file below 100% branch coverage, ranked         |

`GAPS=1` is the useful one day to day — it turns "branch coverage is at 99.1%"
into a ranked worklist of files and how many branches each is missing:

```bash
GAPS=1 composer phpunit-path-coverage-parallel
```

A threshold of exactly `100` is asserted as `executed === executable`, so a
rounded 99.99% cannot slip past a "100%" gate.

Shards can also be driven individually, which is what a CI matrix would use —
one job per shard, then a final merge job:

```bash
composer phpunit-path-coverage-shard Http
composer phpunit-path-coverage-merge
```

Everything is written under `build/path-coverage/` (git-ignored): `cov/` holds
the per-shard results, `logs/` the per-shard PHPUnit output, and `merged.cov`
the combined set.

### Three things to know

**The report does not read branches from the merged file.** Xdebug numbers the
blocks of a function differently when the function did not run in the process.
`phpcov` merges on those numbers, so `merged.cov` holds branches that do not
exist. The report joins the blocks of all shards by their line range instead.
Do not read branch counts from `merged.cov` or from the merged clover file.

**Shards need isolated storage.** `Valkyrja\Tests\Abstract\TestCase::tearDown()`
wipes `Directory::storagePath()` after every test. Running shards concurrently
in one working copy would let one shard delete another's fixtures mid-assertion.
`bootstrap.php` therefore honors `VALKYRJA_TEST_STORAGE_PATH`, which the harness
sets per shard. `parallel-tests.sh` and the mutation tests in
`.github/ci/infection` set it for each process. A direct run of `vendor/bin/phpunit`
leaves it unset and uses `tests/storage`.

**A reported gap is not always a missing test, and some gaps are not
reported.** Read the source before you write a test for a gap:

- **First-class callables** — Xdebug records no branch for a call through a
  first-class callable. Line coverage does record the call. Call the method
  directly in the test, or through an array callable:

  ```php
  // Xdebug records no branch of Status::unknown()
  $factory = Status::unknown(...);
  $factory('message');

  // Xdebug records the branches
  $factory = [Status::class, 'unknown'];
  $factory('message');
  ```

- **Blocks on one line** — the report counts the blocks that share a line range
  as one. In each shard, the last of those blocks decides the result. The report
  can therefore miss a gap in an expression that holds several blocks.
- **Exhaustive `match` fall-through** — a `match` without a `default` arm holds
  an `UnhandledMatchError` branch. No test can reach that branch when the arms
  cover every case. The branch can share a line range with the last arm, and the
  report then does not list it. Make the last arm `default` to remove the branch.

### Branch coverage is a 100% target, path coverage is not

The report fails below 100% branch coverage. Set `REQUIRE_BRANCH` to a lower
number to change the threshold for one run.

Path coverage counts every distinct route through a function, which grows
combinatorially. Treat it as information only. The report does not show it,
because paths cannot be merged across shards.
