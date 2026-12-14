# 02. Plan: Northbank ZA in Partners Summary

Stage 2. Sources: `docs/00-task.md` (R-n), `docs/01-analysis.md` (F, A, D, I, V, L, E, W, M/T, P; a bare number such as 5.3, 6.2 or "section 7" is a section of it), `docs/01-grilling.md`, `SPEC.md` (its acceptance checks are AC1..AC8 here, in the order of its list; S-3 and S-4 are the signature options of 6.1). "(run)" marks the output of code I ran on a scratch copy in `/tmp/reyo-planner`: a prototype of the command, 47 feature tests, 15 deliberately wrong variants of the prototype, a two-process run and a clean-clone run. The list is at the end. The prototype fixes expected results; it is not the implementation. Nothing in the repository was changed except this file. Git was not touched.

## Approach

One Artisan command, `northbank:import {file} {--override}`, reads one file whole and validates all of it. Then, in one database transaction, it compares each reporting day with the delivery log, replaces the whole days in `partner_reports` and writes the delivery. The endpoint, the starter table and the starter test stay as they are; the log is two new tables. The steps are cut by value: first what the exercise names (import, correction, replay, failed import: steps 1 to 3), then the candidate's delivery log and override (4, 5), then the documents and the clean-clone check (6 to 8), last the sketch (9). After step 3 the required core is whole and tested, whatever happens to the rest. Every behaviour is driven by a feature test that reads the unchanged endpoint.

Rejected, one line each:
- A reconcile command (portal CSV against the endpoint, with an exit code): R-37 asks for a comparison in the handover; the program form is the optional extension the candidate did not choose (D-4). The pass or fail form is test T2.2.
- A dry-run option (6.1 S-3): not in the exercise or the decisions. "Validate without writing" is a run against a copy of the database (step 7).
- The log already in step 1: the required core would depend on the candidate's extension.
- Update-or-insert per (day, code), or replacing everything the partner has: both contradict the portal (A-01); T2.1 fails on each (run).
- Recognising a file by its bytes: A-21; T3.3 and T4.3 fail on it (run).
- A code per kind of failure: R-32 asks for "a failure". Only "refused" has to be told apart (6.2).

## Common rules

**Names fixed by this plan.** Command `northbank:import`; option `--override`; partner key `northbank-za` (A-03); tables `partner_deliveries`, `partner_delivery_days`; exit codes 0 (accepted or replay), 1 (failed), 2 (refused). Exit 1 is also what a crash, a missing argument or an unknown option returns (F-19, run); only a refusal returns 2. The option is `--override`, not the `--force` the grilling gave as an example: in Artisan `--force` already means "run when in production" (`php artisan migrate --help`).

**Notation.** An element of the endpoint response is written `[campaign, registrations, first_deposits, commission_minor]`. The bodies of 5.3:
J-EMPTY = no elements. J-02-INITIAL = `[null,3,1,2000] [101,10,2,12345] [202,5,1,5000]`. J-02-CORRECTED = `[null,2,0,-75] [101,11,2,12045] [202,5,1,5000]`. J-03 = `[101,4,0,0]`. J-LEGACY = `[7,4,1,1250]` for `partner=legacy&day=2026-06-02`.
H = the header line of F-14 followed by `\n`. B = the row `02/06/2026,NB-A,1,0,1.00`. "Both deliveries" = `fixtures/initial.csv`, then `fixtures/replacement.csv`, each with exit 0.

**How tests work.**
1. Feature tests in the existing PHPUnit suite, run by `php artisan test`, with `RefreshDatabase` on the in-memory database (F-11). Every test first inserts the `legacy` row of F-07 and, after its last import, asserts J-LEGACY (AC1, A-31).
2. What the dashboard sees is read only by `getJson('/reports/partners-summary?partner=northbank-za&day=<day>')` with `assertOk()` and `assertExactJson(['data' => [...]])`, the elements written as literals in ascending campaign order, null first (F-03, F-08). No test reads `partner_reports` to decide a result.
3. The delivery log has no endpoint. Tests of steps 4 and 5 read the two log tables directly, and only for what the dashboard cannot show.
4. The command runs in the test process: `Artisan::call('northbank:import', ['file' => $path])`, with `'--override' => true` added where stated. The return value is the exit code: assert it with `assertSame` in every call. The text is `Artisan::output()`: assert substrings on it. Arguments always as an array: a path with a space breaks the string form.
5. Not `$this->artisan(...)`: it runs only when the object is destroyed or `run()` is called (run: 0 rows before `run()`, 4 after), and of two `expectsOutputToContain` that match the same output line only the first is satisfied (run: `Output does not contain "delivery 2"` on correct output). Not a separate PHP process: it would get its own empty in-memory database.
6. An exception that escapes the command reaches the test as an error, not as exit code 1 (P-13). So a test that expects exit 1 also proves the command caught the error and reported it.
7. Fixture paths come from `base_path('fixtures/...')` inside the test method. A data provider runs before the application exists (run: `Call to undefined method ...Container::basePath()`): there use a path relative to `__DIR__`, or pass only bytes.
8. Every other file is built inside the test from a double-quoted string with `\n` or `\r\n` escapes and written to the system temp directory; it is removed afterwards. No heredoc and no multi-line literal: a checkout with other line endings changes their bytes (P-9, F-12). No such file is committed.
9. Expected numbers are the literals of this plan. None is computed by application code (P-13). Delivery numbers are never hard-coded: a test reads the ids from `partner_deliveries` in ascending order and names them d1, d2, d3, d4.
10. Order inside a step: write the tests of the step, run them, see the red stated here, write the smallest code that makes them green, run the whole suite. The red output actually seen goes into the code report of stage 5. If the red differs from the one stated here, stop and report it; do not adjust the test to get the stated red.

**Forbidden.** Changing `routes/web.php`, the starter migration, `tests/Feature/PartnerSummaryTest.php`, `fixtures/*`, `SPEC.md`, `docs/00-task.md`, `docs/01-*`. A float anywhere on the path of an amount. A date-parsing function for the reporting day. Any setting or environment variable that turns the override on (6.1 S-4). Catching an error without a non-zero exit code and a message. Altering or deleting a row of the log.

**Output contract.** `<file>` is the argument as typed. Totals are `<registrations> / <first deposits> / <commission>`. Commission is the minor units as text, built with integers: sign, whole part, `.`, two digits (`-75` → `-0.75`, `0` → `0.00`, `-70` → `-0.70`). "Before" is the sum of the stored rows of this partner and day before the write (`0 / 0 / 0.00` when none), "after" the sum of the file's rows. Day lines ascend by day. `<m>` is always the delivery with the highest id that holds the day; `<accepted_at>` and `<file_name>` are its fields. Parts in `[ ]` exist from the step named.
- O-1, first line of every run: `Northbank ZA (northbank-za): <file>`
- O-2 accepted, exit 0. Steps 1 to 3: `Imported. Rows: <r>. Reporting days: <d>.`; from step 4: `Accepted as delivery <n>[ with --override, step 5]. Rows: <r>. Reporting days: <d>.` Then one line per day: `  <day>  [<state>  ]<before> -> <after>[  (replaces delivery <m>)]`, where the last part is printed for the states correction and superseded; an unchanged day prints `  <day>  unchanged  <totals>`. Last line: `Unassigned tracking codes: <code> (<day>), <code> (<day>)`, ordered by day, then code, or `Unassigned tracking codes: none`.
- O-3 replay, exit 0 (step 4): `Replay: these figures are already current. No new delivery.`, then per day `  <day>  unchanged  <totals>  (delivery <m>)`.
- O-4 refused, exit 2 (step 4): `Refused: this file would bring back figures that a later delivery replaced. Nothing was changed.`; per superseded day `  <day>  superseded  now <totals> (delivery <m>, <accepted_at> UTC, <file_name>); this file: <totals>`; per other day `  <day>  <state>`; last line `To accept this file anyway, run the same command with --override.`
- O-5 unreadable or malformed, exit 1 (step 3): `Cannot read the file. Nothing was changed.`, or `Malformed file: <k> problem(s). Nothing was changed.` followed by one line per problem (texts in step 3).
- O-6 failed write, exit 1 (step 2): `Import failed: <message of the error>`, then `Nothing was changed.` The error with its stack trace also goes to the application log (`storage/logs/laravel.log`).

## Steps

### Step 1. The first delivery reaches the dashboard

1. **Does and why.** Adds the command for a well-formed file: read it, convert each row, store the rows under `northbank-za`, print O-1 and O-2, exit 0. A second run and a bad file are not handled yet. R-30, R-34, R-20..R-26, I-1, I-7, A-02, A-09, A-10, A-13, A-17; AC1, AC2.
   Conversion, by text only: day `DD/MM/YYYY` → the same digits as `YYYY-MM-DD`; code stored as delivered; campaign 101 for exactly `NB-A`, 202 for exactly `NB-B`, otherwise NULL; counts → integers; amount → the digits without the point as one integer, then the sign (`123.45` → 12345, `-0.75` → -75).
2. **First test, T1.1 (E1).** Import `fixtures/initial.csv`. Expect exit 0; `2026-06-02` = J-02-INITIAL; `2026-06-03` = J-03; `2026-02-06` = J-EMPTY; J-LEGACY. Red 1: `CommandNotFoundException: The command "northbank:import" does not exist.` (run). It shows the test calls the command by its documented name. Red 2, with a command whose body only returns 0: `2026-06-02` returns no elements (F-04) where J-02-INITIAL is expected. It shows the assertions read what the command stored. Green: all bodies as listed.
3. **Scenarios.**
   - T1.1 also: the output contains `NB-OLD (2026-06-02)` (A-02) and `0 / 0 / 0.00 -> 18 / 4 / 193.45` (E1).
   - T1.2, own data: the fixtures cannot catch a float (P-1), the sign split (P-2), a lenient code match (A-13) or the merge of several unknown codes (P-13). File = H and the rows `01/07/2026,NB-A,1,0,1.15`; `02/07/2026,NB-A,1,0,0.57`; `03/07/2026,NB-A,1,0,19.99`; `04/07/2026,NB-A,1,0,8.20`; `05/07/2026,NB-A,1,0,-1.75`; `06/07/2026,NB-A,1,0,-0.00`; `07/07/2026,NB-A,1,0,90071992547409.93`; `13/07/2026,NB-Q,2,1,0.10`; `13/07/2026,NB-Z,3,0,-0.30`; `13/07/2026,nb-a,1,0,0.01`; `13/07/2026,NB-B,1,1,1.00`; `13/07/2026,NB-A,007,0,007.50`. Expect exit 0 and (run): days 2026-07-01..07 each one element `[101,1,0,m]` with m = 115, 57, 1999, 820, -175, 0, 9007199254740993; `2026-07-13` = `[null,6,1,-19] [101,7,0,750] [202,1,1,100]`.
   - Negative, in T1.1: `2026-02-06` stays empty, so the day was not read month first (P-4).
4. **Pitfalls of the test.** Registrations alone cannot tell states apart (P-13): always assert whole bodies. Both fixture days are valid month first; only the body of `2026-06-02` and the empty `2026-02-06` show the order. T1.2 fails on each of: `(int)(x*100)` (114 for `1.15`), rounding a float (the 07/07 amount), whole × 100 + cents (`-1.75` → -25), upper-casing the code, reading the month first (run, variants `float`, `round`, `split`, `nocase`, `monthfirst`). A day bound as a date object leaves every body empty (P-5). `assertExactJson` rejects a number sent as a string (F-08).
5. **Loud failure.** Nothing is caught at this step: a missing file or an unexpected value ends in an uncaught error, exit 1 with a stack trace (F-19). Steps 2 and 3 replace that with O-5 and O-6. A missing `file` argument: Symfony prints `Not enough arguments (missing: "file").`, exit 1 (run).
6. **Database entity.** None new. The step writes `partner_reports` (F-06): `day` as the plain text `YYYY-MM-DD`, the same form the starter test stores (F-07, P-5).
7. **Check.** `php artisan test`: the 3 starter tests (F-09), T1.1 and T1.2 pass. By hand on a migrated empty database: `php artisan northbank:import fixtures/initial.csv; echo $?` ends with `0`.

### Step 2. Correction and replay: whole days are replaced, all or nothing

1. **Does and why.** For every reporting day in the file, all stored rows of `northbank-za` for that day are removed and the file's rows stored, in one transaction; other days and other partners are not touched; a failed write changes nothing and is reported as O-6. R-18, R-19, R-27, R-28, R-31 (same file again), I-4, I-5, I-6, A-01, A-19, A-20, P-7, P-8; AC3, AC4, AC5 (its dashboard part).
2. **First test, T2.1 (E3).** Both deliveries. Expect `2026-06-02` = J-02-CORRECTED, `2026-06-03` = J-03, J-LEGACY, and the output of the second run contains `18 / 4 / 193.45 -> 18 / 3 / 169.70`. Red with the code of step 1: the second run dies with `UniqueConstraintViolationException ... UNIQUE constraint failed: partner_reports.partner, partner_reports.day, partner_reports.code` (run). It shows the second file hits the keys of the first, which is the situation the step is about. Green: the bodies above.
3. **Scenarios.**
   - T2.2 portal (AC4, A-20). The method name contains `portal`. After both deliveries read `fixtures/portal.csv` in the test: split on `\r\n` or `\n`, check the header of F-14, check that exactly 2 data lines were read. For each line get the endpoint body of that day and sum the three keys over its elements. Compare with the portal line; its `commission_zar` becomes minor units in the test by removing the point (`169.70` → 16970). Also assert the literals: `2026-06-02` = 18 / 3 / 16970, `2026-06-03` = 4 / 0 / 0.
   - T2.3 replay (E2, E4). `initial.csv` twice: exit 0 both times, J-02-INITIAL and J-03. Both deliveries, then `replacement.csv` again: exit 0, J-02-CORRECTED and J-03.
   - T2.4 a replay restores the days (I-6). After both deliveries set `registrations` to 99 in the stored `NB-A` row of 2026-06-02 (a direct update; the only place a test writes Northbank rows). `replacement.csv` again: exit 0, `2026-06-02` = J-02-CORRECTED.
   - T2.5 failed write (I-4, P-8). After both deliveries create in the test `CREATE TRIGGER t_fail BEFORE INSERT ON partner_reports WHEN NEW.code = 'NB-FAIL' BEGIN SELECT RAISE(ABORT, 'forced write failure'); END`. Import H + `02/06/2026,NB-A,99,9,999.99` + `03/06/2026,NB-A,7,7,7.00` + `03/06/2026,NB-FAIL,1,0,1.00`. Expect exit 1; output contains `forced write failure` and `Nothing was changed`; `2026-06-02` = J-02-CORRECTED, `2026-06-03` = J-03, J-LEGACY. Then `DROP TRIGGER t_fail` and import the same file: exit 0, `2026-06-03` = `[null,1,0,100] [101,7,7,700]` (run). Red before the transaction and the catch exist: an uncaught `QueryException` with `forced write failure`; with a catch and no transaction the two bodies differ from the expected ones, because the old rows are already gone (run, variant `notx`).
4. **Pitfalls of the test.** A replay test passes under update-or-insert too; only T2.1 tells the readings of A-01 apart (P-13): update-or-insert leaves `[null,5,1,1925]` on 2026-06-02 (run, variant `upsert`; 21 / 4 / 189.70 in A-01), and replacing all the partner's rows empties 2026-06-03 (run, variant `replaceall`). T2.2 would pass on an empty loop: hence the count of 2 lines and the literals. It must not use the application's amount conversion. T2.5 is the only test that fails without a transaction: validation (step 3) never lets a bad row reach the write. The trigger lives inside the test's transaction and disappears with it (run). Under `RefreshDatabase` the command's transaction is nested in the test's; the rollback still restores the rows (P-8, run). T2.5 leaves an entry in `storage/logs/laravel.log`: that is the log line of O-6, not a defect.
5. **Loud failure.** A database error during the write: O-6, exit 1, the error in the application log, rows unchanged. The operator sees the database message, for example `UNIQUE constraint failed` or `no such table`.
6. **Database entity.** None new. Rows of `partner_reports` are deleted and inserted per whole day, never updated in place; ids may change (I-6).
7. **Check.** `php artisan test --filter=portal` passes; the whole suite passes. By hand: import both fixtures; the second run prints `2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70`.

### Step 3. A malformed file fails and leaves the report intact

1. **Does and why.** The whole file is validated before the transaction starts. Any problem: all problems are listed (O-5), exit 1, nothing written. R-32, I-2, I-3, V-1..V-10, A-05..A-09, A-13; AC6 (its dashboard part).
   Reading rules. (a) One UTF-8 BOM at the start is dropped. (b) The bytes are split into lines on CRLF or LF; line numbers are physical and start at 1. (c) A line of zero characters is skipped anywhere, and still counted. (d) Every other line is one CSV record: comma, double quote as the quote character, no escape character; a line break inside quotes ends the record. (e) The first such line is the header and must equal the five names of F-14 in order. (f) Fields are never trimmed.
   Field rules, on the text; digits are `0`-`9` only and each pattern covers the whole field. Report Date: two digits, `/`, two digits, `/`, four digits, and a real calendar day (day first). Tracking ID: at least one character, and no space, tab, CR, LF, NUL or vertical tab at either end. Sign Ups, First Depositors: 1 to 10 digits, value at most 2147483647. Net Commission (ZAR): optional `-`, 1 to 16 digits, `.`, 2 digits. A pair of day and code may occur once.
   Problem texts, `<v>` = the field as read: `the file is empty` (no non-empty line); `the file has no data rows`; `line <n>, header: expected "<the five names joined by commas>"` (then no row is checked); `line <n>: expected 5 fields, got <k>` (then no field of that line is checked); `line <n>, Report Date: not a real DD/MM/YYYY day: "<v>"`; `line <n>, Tracking ID: empty or with surrounding white space: "<v>"`; `line <n>, Sign Ups: not a whole number from 0 to 2147483647: "<v>"` (the same text for `First Depositors`); `line <n>, Net Commission (ZAR): not an amount with exactly two decimals: "<v>"`; `line <n>, Tracking ID: day and code repeat line <m>: "<v>"` (checked only when the day and the code of the line are valid). Every field of every 5-field line is checked; problems are listed in line order, within a line in column order.
2. **First test, T3.1 (E5, W4).** After both deliveries import `broken.csv` = H + `02/06/2026,NB-A,99,9,999.99` + `03/06/2026,NB-A,7,7,7.00` + `03/06/2026,NB-B,1,0,12.3`. Expect exit 1; output contains `line 4, Net Commission (ZAR)` and `Nothing was changed`; `2026-06-02` = J-02-CORRECTED; `2026-06-03` = J-03; J-LEGACY. Then import H + `04/06/2026,NB-A,1,0,1.00`: exit 0, `2026-06-04` = `[101,1,0,100]` (run). Red with the code of step 2: `Failed asserting that 0 is identical to 1`. The conversion of step 1 checks nothing, so `12.3` becomes 123, the file is stored, and 2026-06-02 shows 99 / 9 / 99999 for campaign 101 (run, variant `novalidate`). That is the failure R-32 forbids. If the code of step 1 stops on the value instead, the red is that uncaught error: record which one was seen. Green: as listed.
3. **Scenarios.**
   - T3.2 malformed variants (5.5, M01..M24), each as one case: after both deliveries, import, expect exit 1, the substring below and `Nothing was changed` in the output, `2026-06-02` = J-02-CORRECTED, `2026-06-03` = J-03. Unless bytes are given, the file is H + B with one field replaced.

     | Cases | Bytes | Substring |
     |---|---|---|
     | M01 | a path that does not exist | `Cannot read the file` |
     | M02; M03 | zero bytes; H alone | `the file is empty`; `the file has no data rows` |
     | M04; M05; M06 | `Report Date` renamed `Date`; the first two header names swapped; B without a header | `line 1, header` |
     | M07; M08 | `02/06/2026,NB-A,1,0`; B + `,x` | `line 2: expected 5 fields, got 4`; `... got 6` |
     | M09; M10; M11 | date `31/02/2026`; `2026-06-02`; `2/6/2026` | `line 2, Report Date` |
     | M12; M13; M15; X1 | Sign Ups `-1`; `3.0`; `99999999999`; `2147483648` | `line 2, Sign Ups` |
     | M14 | First Depositors empty | `line 2, First Depositors` |
     | M16..M20; X2; X3; X4 | amount `12.3`; `"1,234.56"` in quotes; `R12.30`; `12.345`; `+1.00`; `1e3`; `.50`; `12345678901234567.00` | `line 2, Net Commission (ZAR)` |
     | M21; X5 | Tracking ID empty; ` NB-A` with a leading space | `line 2, Tracking ID` |
     | M22 | H + B + `02/06/2026,NB-A,2,0,2.00` | `line 3, Tracking ID: day and code repeat line 2` |
     | M24 | `fixtures/replacement.csv` without its last 3 bytes | `line 4, Net Commission (ZAR)` |
     | X6 | H + `31/02/2026,NB-A,x,0,1` + `02/06/2026,NB-A,1,0` + an empty line + `02/06/2026, NB-A,1,0,1.00` | `Malformed file: 5 problem(s)`; `line 2, Report Date`; `line 2, Sign Ups`; `line 2, Net Commission (ZAR)`; `line 3: expected 5 fields, got 4`; `line 5, Tracking ID` |

     M23 is T3.1. X1..X6 are mine; all rows of the table were run on the prototype.
   - T3.3 tolerated variants of `replacement.csv` (V-9, T1..T5), each after both deliveries: exit 0, J-02-CORRECTED and J-03. T1 every `\n` replaced by `\r\n`; T2 a BOM in front; T3 the final newline removed; T4 two extra `\n` at the end; T5 the data rows in reverse order; X7 an empty line after the header and one between the rows, with the first row written `"02/06/2026","NB-A",11,2,120.45` (run).
4. **Pitfalls of the test.** A bad row in first place passes without "validate first"; `broken.csv` has two valid rows for two days before it (P-13). On an empty table "intact" proves nothing: every case starts from both deliveries. M17 tells a CSV reader from a split on commas (that would report 6 fields). X6 tells "all problems" from "the first problem" and physical line numbers from counted records. A CRLF file committed to git comes back with LF (F-12): T1 must be built in the test. In PCRE `$` also matches before a final line feed (run: `/^\d{2}$/` matches `"12\n"`); the rules mean the whole field. SQLite stores any text in an integer column (P-6): no database error would catch M13.
5. **Loud failure.** Unreadable (missing, a directory, no permission) or malformed: O-5 with every problem, its line, column and value; exit 1; the sentence `Nothing was changed.` The override never changes this (step 5).
6. **Database entity.** None.
7. **Check.** The suite passes. By hand: `php artisan northbank:import fixtures/portal.csv; echo $?` prints `line 1, header: expected "Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)"` and `1`.

### Step 4. The delivery log: an older file is refused

1. **Does and why.** Adds the two log tables and the decision per reporting day (L-5, L-6), inside the transaction of step 2 and before the rows are touched. For each day of the valid file compute its fingerprint and read the day's entries of this partner. No entry: *new*. The entry with the highest delivery id has the same fingerprint: *unchanged*. Otherwise, any entry of that day (whole history) has the same fingerprint: *superseded*. Otherwise: *correction*. Then: a superseded day → O-4, exit 2, nothing written. All days unchanged → the rows of the days are still replaced by the file's (I-6, T2.4), no log entry, O-3, exit 0. Otherwise → rows replaced, one `partner_deliveries` row and one `partner_delivery_days` row per day of the file (unchanged days included, L-7), O-2, exit 0. D-2, R-31, I-8, I-9, L-1..L-8, L-10..L-12, A-21..A-26, A-29, A-31; AC5, AC6 (log parts), AC7.
2. **First test, T4.1 (W1.3, E6).** Both deliveries, then `initial.csv`. Expect exit 2; output contains `2026-06-02  superseded`, `delivery <d2>`, `2026-06-03  unchanged` and `--override`; `2026-06-02` = J-02-CORRECTED; `2026-06-03` = J-03; J-LEGACY; the ids in `partner_deliveries` are still [d1, d2]. Red with the code of step 3: `Failed asserting that 0 is identical to 2`; the run stored the old figures and the dashboard would show J-02-INITIAL, 18 / 4 / 193.45 (reading (a) of A-04; run, variant `nolog`). Green: as listed.
3. **Scenarios.**
   - T4.2 what the log holds after both deliveries (W1.2). Pin the clock with `travelTo('2026-06-10 08:00:00')` before the imports. `partner_deliveries`: two rows; `partner` = `northbank-za`; `file_name` = the path passed; `file_sha256` = `hash_file('sha256', <that path>)` computed in the test; `is_override` false (SQLite returns 0 and 1: compare as integers); `accepted_at` = `2026-06-10 08:00:00`. `partner_delivery_days`, ordered by delivery and day: (d1, 2026-06-02, displaced NULL), (d1, 2026-06-03, NULL), (d2, 2026-06-02, d1). The fingerprint of (d1, 2026-06-03) is the literal `6a09652c84444e5e8c2f3a8f90ed3f91928391d8c5f8eaf2b570d5d2bf523e44`, the SHA-256 of `4:NB-A|4|0|0\n` (run).
   - T4.3 the same figures in other bytes, and parts of files, after both deliveries. W6: `initial.csv` re-saved with a BOM, CRLF and its data rows reversed → exit 2. W8: H + the three 02/06/2026 rows of `initial.csv` + `04/06/2026,NB-A,1,0,1.00` → exit 2 and `2026-06-04` = J-EMPTY. W7: H + `03/06/2026,NB-A,4,0,0.00` → exit 0, output contains `Replay`. After all three: J-02-CORRECTED, J-03, ids still [d1, d2].
   - T4.4 a later delivery restates a day (W10). After both deliveries import `cumulative.csv` = the bytes of `replacement.csv` + `03/06/2026,NB-A,5,1,10.00\n`: exit 0, ids [d1, d2, d3], `2026-06-03` = `[101,5,1,1000]`, the days of d3 have displaced NULL (02) and d1 (03). Then `replacement.csv`: exit 0, `Replay`, `delivery <d3>`, three ids. Then `initial.csv`: exit 2, output contains `2026-06-02  superseded` and `2026-06-03  superseded`, `2026-06-02` = J-02-CORRECTED.
   - T4.5 first deliveries in the wrong order are accepted (W5, L-12). `replacement.csv`: exit 0, `2026-06-03` = J-EMPTY. `initial.csv`: exit 0, output contains `2026-06-02  correction` and `2026-06-03  new`, J-02-INITIAL, J-03.
   - T4.6 a failed write of the log (L-10, L-11; not verified in the analysis, section 10). T2.5 becomes two cases: its own trigger, and `CREATE TRIGGER t_fail BEFORE INSERT ON partner_delivery_days BEGIN SELECT RAISE(ABORT, 'forced write failure'); END`. Both: exit 1, bodies unchanged, ids [d1, d2], no `partner_delivery_days` row with a delivery id above d2 (run).
   - Added to earlier tests: T2.3 and T2.4: after the repeated run the ids are unchanged and the output contains `Replay` (AC5, W3). T3.1: ids unchanged after `broken.csv`, three ids after the good file (AC6, W4). T3.2: ids unchanged. T3.3: output contains `Replay`, ids unchanged.
4. **Pitfalls of the test.** "`initial.csv` again is refused" also passes when files are compared by bytes; W6 and T3.3 do not (run, variant `fpbytes`). Only W10 tells the per-day rules apart: its replay step fails when "any later delivery contained the day" counts as superseded (A-23), its last step fails when only the previous delivery is searched (run, variants `anylater`, `prevonly`). A refusal test that checks only the exit code does not show that nothing changed (P-13): bodies and ids are asserted. `file_sha256` is computed in the test from the file on disk, never a literal: a CRLF checkout changes the bytes of the fixtures (run: another digest in the CRLF clone). The fingerprint literal stayed the same there (run). Ids are read, not assumed.
5. **Loud failure.** Refused: O-4, exit 2. Log tables missing because `php artisan migrate` was not run: O-6 with `no such table: ...`, exit 1 (run). Two overlapping runs on SQLite (I-9, P-10): one is accepted; the other fails with O-6 `... database is locked ...`, exit 1, nothing damaged, and is simply run again, now judged against the new log (run: two processes on one database file). This follows from check and write sharing one transaction; there is no automated test of it (Not doing).
6. **Database entity.** `partner_deliveries` and `partner_delivery_days`, with the fingerprint; the full description in "Data model" is part of this step.
7. **Check.** The suite passes. By hand on a migrated empty database: import `initial.csv`, `replacement.csv`, `replacement.csv`, `initial.csv`; the exit codes are 0, 0, 0, 2 and the last output starts with O-1, then `Refused:`.

### Step 5. The override

1. **Does and why.** With `--override`, a valid file that has a superseded day is accepted as in step 4: a new delivery with `is_override` true; each superseded or corrected day records the displaced delivery. Without a superseded day the option changes nothing and leaves no mark. D-3, L-9, A-27, 6.1 S-4; AC8.
2. **First test, T5.1 (W2.3..W2.5, E7).** Both deliveries; `initial.csv` with the option: exit 0; output contains `with --override`; J-02-INITIAL, J-03, J-LEGACY; ids [d1, d2, d3]; `is_override` false, false, true; the days of d3: 2026-06-02 displaced d2, 2026-06-03 NULL. Then `replacement.csv` without the option: exit 2, output contains `delivery <d3>`, J-02-INITIAL, three ids. Then `replacement.csv` with the option: exit 0, J-02-CORRECTED, d4 with `is_override` true, its 2026-06-02 displaced d3. Then `replacement.csv` with the option again: exit 0, `Replay`, four ids. Red with the code of step 4: `InvalidOptionException: The "--override" option does not exist.` (run with another option name). Green: as listed.
3. **Scenarios.**
   - T5.2 the option where it is not needed (W11). On an empty log, `initial.csv` with the option: exit 0, the output does not contain `with --override`, one delivery with `is_override` false. Again with the option: exit 0, `Replay`, one id.
   - T5.3 a malformed file stays malformed (L-6). In T3.1 and in every case of T3.2 the same file is imported a second time with the option: exit 1, same bodies, ids unchanged.
4. **Pitfalls of the test.** Figures alone miss D-3: the mark and the displaced delivery are asserted in the log (P-13). W2.4 passes even when only the previous delivery is searched (run); the whole-history rule rests on T4.4. T5.2 would pass if the mark were never written; T5.1 covers that.
5. **Loud failure.** The option cannot be turned on by a setting. Each use is visible twice: `with --override` in the output and `is_override` in the log. Who used it is not recorded (A-28; a question in `SPEC.md`).
6. **Database entity.** No new one; uses `is_override` and `displaced_delivery_id`.
7. **Check.** The suite passes. By hand, continuing the check of step 4: `php artisan northbank:import fixtures/initial.csv --override; echo $?` prints `Accepted as delivery 3 with --override.` and `0`.

### Step 6. README with the documented command

1. **Does and why.** Replaces the stock `README.md` (D-6, F-18) with the project's own and documents the command (R-33; `SPEC.md` says the options are in the README). Removes `.github/`, `CHANGELOG.md` and `.styleci.yml` (Differences, 5). R-38, P-14.
2. **First test.** `grep -c 'northbank:import' README.md` prints 0 (red: the command is documented nowhere) and `grep -c 'Laravel is a web application framework' README.md` prints 1. Green: at least 1, and 0.
3. **Scenarios: the content, at most 80 lines.** What this is, in three sentences, with links to `SPEC.md`, `HANDOVER.md` and `docs/`. Requirements (R-07, R-08). Setup from a clone, exactly: `composer install`; `cp .env.example .env`; `php artisan key:generate`; `touch database/database.sqlite`; `php artisan migrate`; `php artisan test`. The command: `php artisan northbank:import {file} [--override]`; the argument; the option and when it has an effect; the four outcomes with exit codes 0, 0, 1, 2, and that exit 1 also covers a crash or a usage error; that the messages go to standard output (F-19); the meaning of the totals `a / b / c`; one sample output per outcome. The malformed and tolerated lists of `SPEC.md`. That replayed figures do not come back without the option.
4. **Pitfalls.** Sample output typed by hand drifts from the code: paste the output of real runs on a fresh database. A clone has no `.env`; without the two key commands every feature test fails with `MissingAppKeyException` (run).
5. **Loud failure.** A wrong command in the README shows in step 8, which runs the setup block as written.
6. **Database entity.** None.
7. **Check.** The two greps; step 8 passes with this README.

### Step 7. HANDOVER.md for Operations

1. **Does and why.** A new `HANDOVER.md` in the repository root. R-37, R-15, R-02, R-03, D-1, A-11, A-12, A-16, A-22, section 7.
2. **First test.** `test -f HANDOVER.md` fails. Green: the file exists and step 8 runs its commands.
3. **Scenarios: the content, at most 90 lines, in this order.**
   - Run it: `php artisan migrate`; the two imports in the order of R-27; `php artisan serve` in a second terminal; the two `curl -s 'http://127.0.0.1:8000/reports/partners-summary?partner=northbank-za&day=...'` requests with the bodies they return.
   - Repeat, older file, override, each with its pasted output and exit code: `replacement.csv` again (0, replay); `initial.csv` (2, refused); `initial.csv --override` (0; the day now shows the first delivery, 18 / 4 / 193.45, and no longer matches the portal); `replacement.csv` (2); `replacement.csv --override` (0; back to the portal's figures) (W2).
   - Comparison with the portal: the table of AC4 (dashboard against portal, both days, three figures, minor units), the sentence that unassigned codes are included (18 with them, 16 without, `SPEC.md` question 3), and two ways to repeat it: `php artisan test --filter=portal`, and the two `curl` requests.
   - Reading the log: `php artisan tinker --execute='dump(DB::table("partner_deliveries")->get()->all(), DB::table("partner_delivery_days")->get()->all());'` (run: `tinker --execute` works here).
   - Proposed checks before the year-long backfill, from section 7 and `SPEC.md` question 5: portal totals for every day first; agree the order of the files before the first one (A-22, W5); run all files on a copy first (`cp database/database.sqlite /tmp/copy.sqlite`, then `DB_DATABASE=/tmp/copy.sqlite php artisan northbank:import <file>`; run: the variable redirects the command); reconcile every day on all three figures; list every unassigned code and have it confirmed (A-16); look for calendar days without rows; keep a copy of the database file to return to; expect no refusal and no override, and explain each one.
   - Known limits: a file cut at a line end is valid (T6, W9); a day the partner withdrew stays (A-19); rows changed by hand are not noticed (A-30); the log knows the order of acceptance only (A-22).
   - Unfinished, and how each would be verified (R-15): the backfill itself; overlapping runs (expected as in step 4 item 5; verify with two processes on one database file, the first held between check and write); other databases (P-12: run the suite on MySQL and PostgreSQL); PHP 8.2 and 8.4 (run the suite); who ran an override (A-28); a trail of failed and refused runs (A-26); the partner key, the null campaign on the dashboard and "enable" (outside the repository: `SPEC.md` questions 2, 3, 6).
   - Time (D-1): a table with two rows, "Candidate's active time" and "Working time of the AI agents", and the sentence that the three hours were counted on the first. The agents' figure is the sum of the agent stage intervals in `docs/worklog.md` at the time of writing, with the time of the last row counted. The worklog holds no figure for the candidate's active time: write the cell as `TO BE FILLED` and name it in the code report. It is filled from the worklog before the submission.
4. **Pitfalls.** A comparison table copied from `SPEC.md` proves nothing by itself: the bodies under the `curl` commands are pasted from the run. Commands that differ from those in step 8 are untested: copy them from there.
5. **Loud failure.** Step 8 ends with exit 3 while `TO BE FILLED` is in the file.
6. **Database entity.** None.
7. **Check.** The commands of the first two parts are the commands of step 8, items 7 to 9, in the same order (the script only adds a port and the setup); a reader can run them top to bottom on a fresh clone.

### Step 8. The clean-clone check

1. **Does and why.** One script, `tests/clean-clone-check.sh`. It finds the repository from its own location and takes one optional argument: the path of an installed `vendor/` to copy when Composer cannot download. It rebuilds the project the way a stranger gets it and under conditions our machines do not have. It is run by the coder at the end of stage 5, by the reviewer at stage 6 and by the candidate on their own machine. R-09, R-11, R-38, D-6, F-12, F-17, P-9, P-14.
2. **First test.** The script itself. Red: write it first without the lines `cp .env.example .env` and `php artisan key:generate`; its `php artisan test` fails with `MissingAppKeyException` (run). That shows the check sees what is outside git. Add the two lines: green, last line `CLEAN CLONE CHECK PASSED`.
3. **Scenarios: what it runs, in this order** (items 1 to 10 run on the prototype: passed, about 4 seconds with a copied `vendor/`):
   1. `set -euo pipefail`; `umask 077` (strict umask: files 600, directories 700).
   2. Print `git --no-optional-locks -C <repo> status --porcelain` under the heading "not committed yet": what git does not have.
   3. Copy the repository without `vendor/` and `node_modules/` to `<tmp>/snapshot` (tar pipe); there `git add -A` and commit with `-c user.name=check -c user.email=check@example.invalid`, `|| true`. The repository's own git is only read.
   4. `git clone -q --no-checkout <tmp>/snapshot "<tmp>/Північ банк clone"` (a space and non-Latin letters); in the clone write `* text=auto eol=crlf` to `.git/info/attributes`, then `git checkout -q`: every text file gets Windows line endings.
   5. Fail unless `fixtures/initial.csv` contains a CR; fail if `.env`, `vendor` or `database/database.sqlite` exists (files outside git did not travel).
   6. `composer install --no-interaction --no-progress`, or copy the given `vendor/` and print that Composer was not checked.
   7. `cp .env.example .env`; `php artisan key:generate`; `touch database/database.sqlite`; `php artisan migrate` (a fresh database); `php artisan test`.
   8. Seven imports, each failing the script unless the exit code is the one given: `initial.csv` 0; `replacement.csv` 0; `replacement.csv` 0; `initial.csv` 2; `initial.csv --override` 0; `replacement.csv` 2; `replacement.csv --override` 0 (W1, W2).
   9. Start `php artisan serve --port=8799` in the background, wait until it answers, stop it on exit. Fetch both days with `curl -s`. Fail unless the bodies equal, byte for byte, `{"data":[{"campaign":null,"registrations":2,"first_deposits":0,"commission_minor":-75},{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}` and `{"data":[{"campaign":101,"registrations":4,"first_deposits":0,"commission_minor":0}]}` (5.3).
   10. Fail if `git status --porcelain` in the clone prints anything: the run left a file git would pick up.
   11. Fail if `README.md` still has the stock sentence of step 6 or `HANDOVER.md` is missing. If `HANDOVER.md` contains `TO BE FILLED`: print `NOT READY TO SUBMIT` and exit 3. Otherwise print `CLEAN CLONE CHECK PASSED in <dir>`.
4. **Pitfalls.** `.gitattributes` forces LF (F-12), so a plain clone never has CRLF; the override in `.git/info/attributes` is what produces it (run: `routes/web.php`, `artisan` and `.env` had CRLF, the suite passed). A copied `vendor/` hides a broken `composer.lock`: one run without the argument is required before the submission. A bridge copy can carry wrong file modes; the clone gets its modes from git and the umask.
5. **Loud failure.** Every failing command stops the script with its own output and a non-zero exit code; the script's own checks print `FAIL: <what>`. Exit 3 means only the time figures are missing.
6. **Database entity.** None; the check creates its own database file in the clone.
7. **Check.** `bash tests/clean-clone-check.sh` ends with `CLEAN CLONE CHECK PASSED`, or with exit 3 while the time figure is open. Separately, `git diff --exit-code <baseline commit> -- routes/web.php tests/Feature/PartnerSummaryTest.php database/migrations/2026_01_01_000000_create_partner_reports.php fixtures` prints nothing (A-14, AC1); the baseline commit is the one named in `docs/worklog.md`, 13:56. I did not look at the repository's git; on the scratch repository the same command printed nothing although `routes/web.php` has CRLF there (run).

### Step 9. The sketch (optional extension)

1. **Does and why.** A document, `docs/sketch-reporting-bottleneck.md`, at most 60 lines; this step also adds the link to it in `README.md` and `HANDOVER.md`, not earlier: how to measure a reporting bottleneck and decide whether ClickHouse or a Rust worker would help. Written last, after the review of stage 6 (D-4). R-39, R-41, D-5.
2. **First test.** `test -f docs/sketch-reporting-bottleneck.md` fails. Green: the file exists and passes the fact check of item 7.
3. **Scenarios: the outline.**
   - What exists (repository facts only): one grouped sum per request over rows selected by partner and day; the unique index of F-06 covers that filter by its first two columns; the endpoint writes a session row per request when the session driver is `database` (F-05); the fixtures hold 7 report rows for 2 days (F-15); nothing was measured under load.
   - What to measure before any decision, in this order: response time of the endpoint at the size of a year of days; inside it, the time of the query (with its plan) against the time of the framework and the session write; the duration of an import and how long it blocks readers; how often and in what shapes the dashboard asks.
   - When ClickHouse would help: reports that scan and aggregate large volumes, where a row store takes too long. The candidate's two cases and figures go here, as in `docs/01-grilling.md` question 5: logs moved from files on the servers to ClickHouse, about 5 to 10 GB per feature; a marketing report on 20 to 40 GB, 40 minutes to an hour on PostgreSQL, at most 20 minutes on ClickHouse.
   - When it would not: this endpoint reads one day of one partner by a key; replacing whole days and the delivery log need one transaction. State these as reasoning.
   - A Rust worker: only if the measurement shows the time is spent in parsing and validating large files in PHP, not in the database. Reasoning only.
   - The decision rule: the measured numbers and the thresholds that would trigger each option, with the thresholds left as named blanks for the company's volumes.
4. **Pitfalls.** The simpler model tends to add plausible facts. Allowed about the candidate: only the two cases and the figures above. Not allowed: experience with Rust (the grilling has none), company names, any other figure, any measurement of this application that was not run. General statements about ClickHouse or Rust are worded as expectations.
5. **Loud failure.** None at run time. A sentence outside the allowed facts is a defect for the stage 6 review.
6. **Database entity.** None.
7. **Check.** Read the file against item 4: every number in it is one of 5, 10, 20, 40, "an hour", 7, 2. Then run step 8 again.

## Data model

**`partner_reports`** (existing, F-06; not altered). Written for `northbank-za` only by the command (A-30): the rows of a day are deleted and inserted together. Read by the endpoint (F-02) and by the command for the "before" totals.

**`partner_deliveries`**: one row per accepted delivery (L-1, L-2).
- `id`: integer primary key, auto-increment. The delivery number; a higher number is a later delivery.
- `partner`: text, not null. Today always `northbank-za` (A-31).
- `file_name`: text, not null. The file argument as typed. Audit only.
- `file_sha256`: 64 lower-case hex characters, not null. SHA-256 of the bytes read. Audit only; no decision uses it (A-21).
- `is_override`: boolean, not null, default false. True only when `--override` was given and at least one day of the file was superseded (L-9).
- `accepted_at`: date and time in UTC (F-11), stored as `YYYY-MM-DD HH:MM:SS`, not null, taken from the application clock so that a test can pin it. For display; the order is by `id` (P-16).
- Keys: the primary key only. No unique key: the same bytes can be two deliveries (L-9). No further index: rows are reached by `id`.
- Written once, when a file is accepted, in the transaction that replaces the rows. Never updated or deleted (L-11). Read by the command, by operators through the handover query, and by tests.

**`partner_delivery_days`**: one row per delivery and reporting day of its file (L-2).
- `id`: integer primary key, auto-increment.
- `delivery_id`: not null, foreign key to `partner_deliveries.id`, delete restricted.
- `day`: text `YYYY-MM-DD`, not null; the same form as `partner_reports.day`.
- `fingerprint`: 64 lower-case hex characters, not null. SHA-256 of this text: the file's rows of the day ordered by tracking code in byte order; per row `<byte length of the code>:<code>|<registrations>|<first deposits>|<commission minor units>` and `\n`; integers in decimal without leading zeros, with `-` when negative. The campaign, the order of rows, line endings and the file name are not in it (L-3, A-29).
- `displaced_delivery_id`: nullable, foreign key to `partner_deliveries.id`. The delivery with the highest id that held this day when this delivery replaced its figures with different ones (states correction and superseded). NULL for new and unchanged.
- Unique key (`day`, `delivery_id`): one row per delivery and day. It is also the index of the two lookups of step 4: the latest entry of a day, and the day's whole history searched for a fingerprint. Both are joined to `partner_deliveries` to keep to the partner.
- Written with its delivery, in the same transaction. Never updated or deleted.

**Relations.** A delivery has one or more days (1 to N, foreign key; both sides are written together and the log is never removed). A day entry may point at the delivery it displaced (N to 0..1, foreign key). SQLite enforces both: `foreign_key_constraints` is on by default (`config/database.php:40`). Between the log and `partner_reports` there is no foreign key: the starter table is not altered (A-14) and has no column to hold one. The relation is by (partner, day): the stored rows of a day are the figures of the delivery with the highest id for that day (L-11). It holds because rows and log change in one transaction and only through the command; T2.5 and T4.6 test that.

## Coverage

| Requirement or check | Step, test |
|---|---|
| AC1; R-35, A-14 | J-LEGACY in every test; starter test in the suite; step 8 item 7 (`git diff`) |
| AC2; R-30, R-20..R-26 | Step 1: T1.1, T1.2 |
| AC3; R-18, R-19, R-27 | Step 2: T2.1 |
| AC4; R-02, R-28 | Step 2: T2.2; step 7 (table); step 8 (bodies over HTTP) |
| AC5; R-31 | Step 2: T2.3, T2.4; step 4 (log part) |
| AC6; R-32 | Step 3: T3.1, T3.2, T3.3; step 2: T2.5; step 4: T4.6 |
| AC7; D-2 | Step 4: T4.1..T4.5 |
| AC8; D-3 | Step 5: T5.1, T5.2, T5.3 |
| R-33 | Step 6 (README); names in Common rules |
| R-34, R-36 | Every test reads the endpoint: import T1.1; correction T2.1; replay T2.3; failed import T3.1 |
| R-37, R-03, A-11 | Step 7 |
| R-15 | Step 7, "Unfinished" |
| R-14, R-43, D-1 | Step 7, "Time"; step 8 exit 3 |
| R-09, R-11, R-12, R-38, D-6 | Step 8 |
| R-39, R-41, D-4, D-5 | Step 9 |
| R-29a, R-29b | Done before this plan: `SPEC.md` is final and is not changed. P-15 ("before coding" in the history) is the orchestrator's commit order; no step can check it |
| R-01 | The partner key `northbank-za` in every test; whether the dashboard uses it is outside the repository (A-03) |
| R-00, R-04..R-08, R-10, R-13, R-16, R-17, R-40, R-42 | Context or not chosen; nothing to build |

## Not doing

- The backfill itself and any batch tool (A-11). A reconcile command and a dry-run option (see Approach).
- An automated test of overlapping runs: it needs two processes and a database file, which the in-memory suite cannot give. The behaviour was run once on the prototype and is recorded as unfinished in the handover.
- Who ran an import or an override; a trail of failed and refused runs; a command to read the log; a check of rows against the log (A-26, A-28, A-30; `SPEC.md` "Not in this change").
- Other partners, currencies, databases (A-18, P-12). Re-mapping history when a code is assigned (A-15).
- The exact 64-bit bound of V-7: amounts are limited to 16 digits before the point, which always fits.
- Reading large files in pieces: the file is read whole (I-2); nothing larger than five lines exists.
- Any change to the endpoint, the starter table, the starter test or `SPEC.md`.

## Open for stage 3

- Where the command, the reading and validation, the day decision and the mapping live; class, file and test class names. The method name of T2.2 keeps `portal`.
- How a CSV record is parsed. PHP 8.4 deprecates the CSV functions without an explicit escape argument (analysis, section 10; not verified here, PHP 8.3 only).
- Migration file names (they must sort after `2026_01_01_000000`) and the column types behind the logical description.
- How the transaction is opened. With SQLite's default `DEFERRED` mode (`config/database.php:44`) an overlapping run fails as in step 4 item 5; another mode would make it wait. Both satisfy I-9; the handover text follows the choice.
- Whether any Composer package is added. The prototype needed none. If one is added, `composer.lock` changes and is committed.

## Differences from the analysis

1. **P-16 names the wrong sequence.** It says W2.4 shows that the history lookup must cover more than the previous delivery. In W2.4 the previous delivery is the one with the figures. A prototype that searched only the previous delivery passed W2.4 and failed only at the last step of W10 (run, variant `prevonly`). The plan rests the rule on T4.4.
2. **The reference fingerprint is not byte-safe.** `simulate3.php` hashes `json_encode` of the rows. For a tracking code with bytes that are not UTF-8 `json_encode` returns false (run), so every such day gets one fingerprint and a changed day would look unchanged. V-5 allows such a code. The plan defines a length-prefixed text instead (Data model) and pins it with one literal in T4.2.
3. **Two files that came with the exercise have CRLF in the working copy**: `routes/web.php` and `docs/00-task.md` (run: `grep -rlI $'\r'`). F-12 and F-13 do not record it. Git stores them with LF, so "byte for byte" (A-14) cannot be shown by a checksum between the working copy and a clone. The plan checks it with `git diff` against the baseline commit (step 8 item 7).
4. **A clone cannot run the tests as R-09 lists them.** `composer create-project` writes `.env` and the key; a clone has neither, and every feature test, the starter one included, fails with `MissingAppKeyException` (run). The README setup therefore has two more commands (step 6).
5. **Three leftovers of the setup.** `.github/`, `CHANGELOG.md` and `.styleci.yml` are marked `export-ignore` (`.gitattributes:9-11`). They are here because Composer cloned the skeleton with git (`docs/worklog.md`, 13:48). F-18 and P-14 name only `CHANGELOG.md`. `.github/workflows` holds four workflows of the Laravel organisation, one with a nightly schedule; in a public repository (D-6) they would be active. Step 6 removes the three paths. Not verified: that an archive install leaves them out; no archive could be downloaded here. If the candidate wants them kept, step 6 loses one sentence and nothing else changes.
6. **I-9 with the log is now run**, on the prototype (section 10 lists it as not verified): the result is in step 4 item 5.

## Runs behind this plan

All in `/tmp/reyo-planner`, temporary. `app/`: a copy of the project with a prototype command, its migration and `tests/Feature/NorthbankProtoTest.php` (47 tests, 555 assertions, all green) and `ProbeTest.php` (deferred `$this->artisan`, option and command errors, pinned clock). Variants of the prototype switched by an environment variable, with the tests that failed on each: `noreplace`, `upsert`, `replaceall`, `nolog`, `notx`, `fpbytes`, `prevonly`, `anylater`, `replayskip`, `float`, `round`, `split`, `monthfirst`, `nocase`, `novalidate`. `proto/`: the two-process run, the files of the hand runs, `clean-clone-check.sh` and its run against a scratch git repository in `gitsrc/`. Not run: `composer install` in the clone (the prototype copied `vendor/`), any database other than SQLite, any PHP other than 8.3.6, and anything in the repository's git.
