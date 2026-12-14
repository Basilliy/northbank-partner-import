STATUS: PARTIAL

Next step: Step 2 (correction and replay). Steps 4 to 7 change no PHP file; step 7 (the sketch) is left for after the stage 6 review.

## Changed files

- `app/Console/Commands/ImportNorthbankReport.php`: command `northbank:import {file}`; reads the file, prints O-1 and O-2, stores the rows, exit 0 (step 1).
- `app/Northbank/NorthbankFile.php`: bytes to rows by day (conversion and mapping, constants `PARTNER`, `HEADER`, `CAMPAIGNS`) (step 1).
- `tests/Feature/NorthbankImportTest.php`: T1.1 (`test_first_delivery_reaches_the_dashboard`) and T1.2 (`test_own_data_amounts_codes_and_limits`), helpers `import`, `importBytes`, `assertDay`, `assertLegacy`.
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

Commit: see `git log` ("Step 1: ...").

## Final check

Not run yet (after the last step).

## What was not checked and why

- PHP 8.2 and 8.4: only 8.3.6 is installed; the code follows the plan's rules for 8.2 (no typed constants, `str_getcsv` with four arguments).
- Other databases and operating systems: only SQLite on Linux.
- The ponytail skill address returned only a paraphrase (a stored copy, not the full text); I worked by level `full` from that paraphrase and the short form in the instruction.

## Departures from the plan and the specifications

None so far.

## Simplifications

- `NorthbankFile::parse` treats the first line as the header and checks nothing; a well-formed file is assumed. Limit: any bad file stores wrong values or ends in an uncaught error. Replace in step 3 with the reading rules and field rules (that step is the replacement).
- `ImportNorthbankReport::handle` has no transaction, no delete, one insert for all rows, one `IN` query for all days, no error handling. Limit: a second import of the same day fails on the unique key; a large file can exceed the bound-value limit of a database. Replace in step 2 (transaction, delete, chunks of 100, O-4).
