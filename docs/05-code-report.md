STATUS: PARTIAL

Next step: none for the code; the sketch (step 7) is written after the stage 6 review. Steps 1 to 6 are done. Step 7 (the sketch) is left for after the stage 6 review.

## Changed files

- `app/Console/Commands/ImportNorthbankReport.php`: command `northbank:import {file}`; reads the file, prints O-1 and O-2, exit 0 (step 1); one transaction with the grouped read of the before totals, the delete and the insert in chunks of 100, O-4 and exit 1 on a database error (step 2); `Cannot read the file` and the O-3 problem list, exit 1 (step 3).
- `app/Northbank/NorthbankFile.php`: bytes to rows by day, or to the list of problems: conversion and mapping, constants `PARTNER`, `HEADER`, `CAMPAIGNS` (step 1); reading rules (a)-(f) and the field rules (step 3).
- `tests/Feature/NorthbankImportTest.php`: T1.1 (`test_first_delivery_reaches_the_dashboard`), T1.2 (`test_own_data_amounts_codes_and_limits`); step 2: T2.1 `test_correction_replaces_whole_days`, T2.2 `test_daily_totals_match_portal`, T2.3 `test_replay_gives_the_same_state`, T2.4 `test_a_replay_writes_the_days_again`, T2.5 `test_failed_write_changes_nothing`, T2.6 `test_an_older_file_wins_and_the_output_shows_it`, T2.7 `test_more_rows_than_one_chunk`; step 3: T3.1 `test_malformed_file_fails_and_leaves_the_report_intact`, M01 and X9 `test_unreadable_path_fails_and_leaves_the_report_intact`, T3.2 `test_malformed_variants` (36 cases of the table, data provider `malformedFiles`), T3.3 `test_accepted_variants` (6 cases, data provider `acceptedFiles`); helpers `import`, `importBytes`, `importBoth`, `assertDay`, `assertLegacy`, `assertCorrectedState`, `assertInitialState`.
- `README.md`: the project's own README (88 lines), replaces the stock one (step 4).
- `composer.json`, `composer.lock`: `laravel/pint` removed from the dev dependencies (step 4).
- `.github/` (4 workflows), `CHANGELOG.md`, `.styleci.yml`: deleted (step 4).
- `HANDOVER.md`: the runbook for Operations (step 5), 84 lines.
- `tests/clean-clone-check.sh`: the clean-clone check (step 6).
- `docs/05-code-report.md`: this report.

## Steps

### Step 1. The first delivery reaches the dashboard: done

Command: `php artisan test --filter=NorthbankImportTest`

Red 1 (tests only): both tests fail with `The command "northbank:import" does not exist.` (`CommandNotFoundException`).
Red 2 (command whose body only returns 0): T1.1 fails, `2026-06-02` returns `"data": []` where J-02-INITIAL is expected; T1.2 fails the same way.
Green: `php artisan test`: `Tests: 5 passed (42 assertions)` (3 starter tests, T1.1, T1.2).
Pint: `vendor/bin/pint --test <the three PHP files>` printed `{"tool":"pint","result":"passed"}`; the same without `--test` changed nothing; tests green again.
By hand, on a migrated empty scratch database (`/tmp/reyo-coder/x.sqlite`): `php artisan northbank:import fixtures/initial.csv; echo $?` printed

    Northbank ZA (northbank-za): fixtures/initial.csv
    Imported. Rows: 4. Reporting days: 2.
      2026-06-02  0 / 0 / 0.00 -> 18 / 4 / 193.45
      2026-06-03  0 / 0 / 0.00 -> 4 / 0 / 0.00
    Unassigned tracking codes: NB-OLD (2026-06-02)
    exit 0

Commit: 4cd9008.

### Step 2. Correction and replay: done

Command: `php artisan test`

Red (code of step 1, tests T2.1 to T2.7 added): `Tests: 6 failed, 3 passed`. T2.1 to T2.6 fail with `UniqueConstraintViolationException`: `SQLSTATE[23000]: Integrity constraint violation: 19 UNIQUE constraint failed: partner_reports.partner, partner_reports.day, partner_reports.code`, as the plan states. T2.7 is green with the code of step 1, as the plan says it must be (single import); it was not broken to see it fail.
Green: `Tests: 12 passed (149 assertions)`.
Extra check by hand of T2.5: with the transaction removed (a temporary edit, restored) only `failed write changes nothing` fails; `Tests: 1 failed, 11 passed`.
Pint: `vendor/bin/pint --test <the three PHP files>` passed; without `--test` changed nothing.
By hand, four imports on a scratch database (`initial`, `replacement`, `initial`, `replacement`): all exit 0; the day lines of 2026-06-02 are `0 / 0 / 0.00 -> 18 / 4 / 193.45`, `18 / 4 / 193.45 -> 18 / 3 / 169.70`, `18 / 3 / 169.70 -> 18 / 4 / 193.45`, `18 / 4 / 193.45 -> 18 / 3 / 169.70`, as the plan lists.
`php artisan test --filter=portal`: `Tests: 1 passed (16 assertions)`.

Commit: see `git log` ("Step 2: ...").

### Step 3. A malformed file fails and leaves the report intact: done

Command: `php artisan test`

Red 1 (code of step 2, tests T3.1, M01/X9, T3.2, T3.3 added): `Tests: 38 failed, 15 passed`. T3.1 fails with `Failed asserting that 0 is identical to 1.`, as the plan states. T3.3 (6 cases) is green at once with the code of step 2: it pins what must stay accepted once validation exists; it is not a test of new behaviour.
Red 2 (validation and rules (a) to (c), (e), (f) written, rule (d) not yet): `Tests: 7 failed, 46 passed`. M29, M30, M31, M33 and M32 fail with `Failed asserting that 0 is identical to 1.` (the file is stored); X8 and M34 fail on their substring (they already exit 1 but with `line 1, header`), as the plan states.
Green (rule (d) added): `php artisan test`: `Tests: 56 passed (689 assertions)`.
Pint: the first `--test` run reported `fully_qualified_strict_types` and `ordered_imports` in the test file (the `#[\PHPUnit\...\DataProvider]` attribute); `vendor/bin/pint <the three files>` fixed it; `--test` then passed; tests green again.
By hand: `php artisan northbank:import fixtures/portal.csv; echo $?` printed `line 1, header: expected "Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)"` and `1`.

The table of the plan has 38 cases; the suite has M01 and X9 in one test and the other 36 cases in the provider (38 in all; M23 is T3.1).

Commit: see `git log` ("Step 3: ...").

### Step 4. README with the documented command: done

Red: `grep -c 'northbank:import' README.md` printed `0`, `grep -c 'Laravel is a web application framework' README.md` printed `1`, `ls -d .github CHANGELOG.md .styleci.yml` listed all three. The lock check as PHP 8.2.0 on the old lockfile (a copy of `composer.json` and of `composer.lock` with `platform-overrides` `{"php":"8.2.0"}` in a scratch directory, `composer install --dry-run --no-scripts --no-interaction`): exit 2, `laravel/pint v1.32.3 requires php ^8.3.0 -> your php version (8.2.0; overridden via config.platform, actual: 8.3.6) does not satisfy that requirement`, the only problem.
Change: `COMPOSER_ALLOW_SUPERUSER=1 composer remove --dev laravel/pint --no-interaction --no-progress` (it ran in under a minute here): `Removing laravel/pint (v1.32.3)`, `No security vulnerability advisories found.`, exit 0. `composer.json` lost only the line `"laravel/pint": "^1.24",`; in `composer.lock` only the pint entry and `content-hash` changed. `git rm -r .github CHANGELOG.md .styleci.yml`; README written, its three samples pasted from real runs on a scratch database (`/tmp/reyo-coder/s4.sqlite`).
Green: `grep -c 'northbank:import' README.md` prints `2`, the stock sentence `0`, `ls -d` of the three paths: `No such file or directory` for each. The lock check as 8.2.0 and as 8.4.0: exit 0 both. `composer validate`: `./composer.json is valid`. `php artisan test`: `Tests: 56 passed (689 assertions)`.
The README has 88 lines (limit 90). Both time cells are `TO BE FILLED BY THE ORCHESTRATOR`: the orchestrator fills them; until then step 6 ends with exit 3.
`.gitattributes` still lists `/.github`, `CHANGELOG.md` and `.styleci.yml` as `export-ignore`; harmless for paths that no longer exist, and the file is not in the plan.

Commit: see `git log` ("Step 4: ...").

### Step 5. HANDOVER.md for Operations: done

Red: `test -f HANDOVER.md` fails (exit 1, the file did not exist).
Written from real runs on a fresh scratch database (`/tmp/reyo-coder/s5.sqlite`, `DB_DATABASE` set for every command): `migrate`, `initial.csv`, `replacement.csv`; `php artisan serve --port=8798`; `curl` of both days printed the bodies J-02-CORRECTED and J-03 of the plan, and the `php -r` sum printed `18 / 3 / 16970` and `4 / 0 / 0`; 16 registrations without the unassigned element, 18 with it; then `replacement.csv` (`18 / 3 / 169.70 -> 18 / 3 / 169.70`, exit 0), `portal.csv` (`line 1, header: ...`, exit 1), `initial.csv` (`18 / 3 / 169.70 -> 18 / 4 / 193.45`, exit 0), `replacement.csv` (`18 / 4 / 193.45 -> 18 / 3 / 169.70`, exit 0). The copy: `cp` of the database file, then `DB_DATABASE=<copy> php artisan northbank:import fixtures/initial.csv` printed `18 / 3 / 169.70 -> 18 / 4 / 193.45`; read back with `tinker`, the original database still has 3 first deposits and 16970 minor units on 2026-06-02 and the copy has 4 and 19345. The port in the handover is 8000 (the default of `php artisan serve`); the run used 8798, because the port is the only difference; step 6 runs the same requests on port 8799.
Green: `test -f HANDOVER.md` succeeds; 84 lines (limit 90); no word about the pipeline or the time.
Not run in this form: `tee -a imports.log` (a shell feature, no output of its own) and the `database is locked` text (run only on the plan's prototype; no test here, as the plan says).

Commit: see `git log` ("Step 5: ...").

### Step 6. The clean-clone check: done

Command: `bash tests/clean-clone-check.sh /home/claude/reyo-partner/app/vendor` (the vendor argument; Composer was not run in these intermediate runs, the script prints that).
Red: the script written with items 1 to 6, 8 and the later items, and in item 7 only `touch database/database.sqlite`, `php artisan migrate`, `php artisan test`, without `cp .env.example .env` and `php artisan key:generate`: exit 1 in 21 s. The failure comes earlier than the plan says: with no `.env` the application runs as production, so `php artisan migrate` stops with `APPLICATION IN PRODUCTION.` and `Command cancelled.`, before `php artisan test` is reached. Run by hand in that clone, `php artisan test` then fails: `Tests\Feature\ExampleTest` and every `NorthbankImportTest` test are red (I did not print the exception name `MissingAppKeyException`; the plan's name for the cause is not confirmed by this output).
Green: with the two lines added, same command: exit 3 in 23 s, output: the status line `?? tests/clean-clone-check.sh`; `composer.lock installs on PHP 8.2.0 (dry run)` and `8.4.0`; `Tests: 56 passed (689 assertions)` inside the clone `Північ банк clone` with CRLF line endings; the six imports with the expected exit codes and substrings; `the endpoint bodies and the sums equal the portal`; `All other checks passed.` and `NOT READY TO SUBMIT: README.md or HANDOVER.md still has 'TO BE FILLED' in it.` The exit 3 is the expected state while the orchestrator has not filled the time cells.
Exit 0 path: the repository copied to a scratch directory (without `vendor/`), the README cells replaced there by a dummy text, the copy's script run with the vendor argument: exit 0, `CLEAN CLONE CHECK PASSED in <dir>`. The repository itself was not changed for this.
After each run no `php artisan serve` process was left.
The script carries comments with its usage and limits. Differences from the plan text: the script prints `All other checks passed.` before `NOT READY TO SUBMIT`; it starts `serve` with `setsid` so the exit trap can stop the whole process group.
The `git diff --exit-code 516f1ad` check (item 2) passed: `routes/web.php` has CRLF in the working copy and LF in git, and git compares the normalised content.

Commit: see `git log` ("Step 6: ...").

## Final check

Not run yet (after the last step).

## What was not checked and why

- PHP 8.2 and 8.4: only 8.3.6 is installed; the code follows the plan's rules for 8.2 (no typed constants, `str_getcsv` with four arguments).
- Other databases and operating systems: only SQLite on Linux.
- The ponytail skill address returned only a paraphrase (a stored copy, not the full text); I worked by level `full` from that paraphrase and the short form in the instruction.

## Departures from the plan and the specifications

None so far.

## Simplifications

- `NorthbankFile::parse` reads the whole file in memory (plan I-2). Limit: a file of hundreds of megabytes; replace by reading in pieces only if such files appear.
- Dates, codes and numbers are checked with one pattern each on the text, no library. Limit: partner formats that need quoted multi-line fields; replace with a CSV library if more partners or such files appear (spec section 1).
- `ImportNorthbankReport::handle` has no handler outside the transaction: an error in `NorthbankFile` itself would be uncaught (exit 1 with a trace). The after totals and the unassigned list are computed in PHP from the file's rows, not read back from the database; they are what the file wrote. Limit: valid while the transaction either writes all rows or fails.
