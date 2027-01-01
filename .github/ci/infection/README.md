# Infection

Infection changes the source code in small ways and runs the tests against each change. A change
that no test notices is an escaped mutant, and it shows a gap that line coverage cannot show.

Name one component for each run:

```bash
composer infection Log
```

Composer stops a script after 300 seconds. Turn the limit off for a large component:

```bash
COMPOSER_PROCESS_TIMEOUT=0 composer infection Http
```

The reports are in `.github/ci/infection/build/<Component>`. `infection.log` lists each escaped
mutant with its diff.

`run-component.sh` states the environment variables that change a run. Set `VALKYRJA_VECTORS_PATH`
to an architecture checkout at the revision that `parity.json` pins. Infection does not start for a
component with vector tests when the variable is missing.

Warning: Infection counts a timeout as a caught mutant. A busy computer causes false timeouts, so
run nothing heavy beside it, and read the timeouts in the log.
