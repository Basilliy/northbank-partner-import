# 03. Technology: Northbank ZA in Partners Summary

## State after stage 4

**Status.** Agreed by the candidate in round 1 (14.12, 15:57) and reworked after the critique and the candidate's decisions of 14.12, 17:07, without a new argument. Two points remain an inference of the main session, not an explicit answer of the candidate (`docs/04-decisions.md`, decision 5): the line checks of section 1 and the removal of Pint (section 9).

**What is built.** One Artisan command, `northbank:import {file}`, exit 0 or 1. The rule is "the last file imported wins for its days" (`SPEC.md`). No new table, no option.

**Removed after stage 4, and why.** The delivery log, its two tables and migration, the `DeliveryLog` class, `--override`, exit code 2 and the second test file: the candidate decided "the last file wins" (decision 1). The three skeleton paths and the kept CI workflow: deleted (decision 4). `file_sha256`: it existed only for the log. Nothing else of the agreed technology changed.

**Changed after the code review (14.12, `docs/06-code-review.md`; plan attempt 5, tasks F-1 to F-10), without a new argument.** Outside text (the file argument, field values, codes, error messages) is shown by `NorthbankFile::printable()` and every line is written raw, never through the console formatter (review defect 1; section 1 and section 5). A day's totals are bounded by a validation rule, so no stored day can overflow a sum (defect 2; section 2). The Tracking ID rule now limits a code to 255 bytes and refuses any control byte at its ends (section 1). All success lines are built inside the transaction, and a caught failure is logged as a fixed text with context instead of `report($e)` (section 5). A second message of a failed overlap is named (section 5).

**Aligned after the second code review (14.12, `docs/06-code-review-2.md`, `VERDICT: PASS`; plan attempt 6, tasks G-1 to G-3), without a new argument.** On a failed write the two lines of O-4 are written before the log entry, and a log that cannot be written adds a third line instead of a crash (G-1; section 5). In the list of unassigned codes a comma and parentheses inside a code are shown as `\x2C`, `\x28`, `\x29` (G-2; section 1). `SPEC.md` now holds the three rules of step 3 (Differences).

Sources: `docs/00-task.md` (R-n), `docs/01-analysis.md` (F, A, I, V, P; a bare number is a section of it), `SPEC.md`, `docs/02-plan.md` ("the plan", attempt 5: steps 1 to 7, tasks F-n, tests T-n, output O-1..O-4, file cases M/T/X), `docs/04-critique.md`, `docs/06-code-review.md`. "(run pN)" is a probe I ran under `/tmp/reyo-architect` on PHP 8.3.6, Laravel 12.77.0, SQLite 3.45.1 (section "Evidence").

## Given, not chosen

Laravel 12 (12.77.0 locked), PHP `^8.2` (`composer.json:9`; the code must run on 8.2, 8.3 and 8.4, plan "PHP versions"), SQLite with the default configuration (R-07, R-12), PHPUnit 11.5.58 run by `php artisan test` (R-09). Pint 1.32.3 is installed until plan step 4 removes it. The endpoint, the starter table and the starter test stay as they are (A-14).

## Decisions at a glance

| # | Question | Decision | Main reason |
|---|---|---|---|
| 1 | Reading and validating the CSV | PHP built-ins: read whole, split lines on CRLF or LF, two line checks (carriage return, quoting), `str_getcsv` with an explicit empty escape, one anchored pattern per field, day totals; outside text shown by `printable()` | The rules of `SPEC.md` are about text; Laravel's validator gets 4 of 5 fields wrong for them (run p2) |
| 2 | Money and counts | Pattern on the text, then the digit string cast to an integer, sign applied after | Exact for every allowed value (run p1); floats are wrong on `1.15` |
| 3 | Reporting day | Pattern `DD/MM/YYYY` plus `checkdate()`, stored as the string `YYYY-MM-DD` | A date object is stored as `2026-06-02 00:00:00` and the endpoint finds 0 rows (run p3) |
| 4 | Data access | Query builder `DB::table('partner_reports')`, as the starter route; no models | Same style as the existing flow; a model's `date` cast breaks the endpoint (run p3) |
| 5 | All-or-nothing | One `DB::transaction()` holding the read of the "before" totals, the delete, the insert and the building of the success lines; default mode, one attempt; lines written raw; failures logged as a fixed text | I-4; the "before" line must describe what was replaced; an overlapping writer makes the import fail with nothing changed (run p4, p12) |
| 6 | Queues | None | The operator needs the exit code and the problem list at once (R-30, R-32) |
| 7 | Exchange with other applications | The existing JSON endpoint, unchanged; the command's standard output and exit code | R-34, R-35; R-40 describes a tool that reads this JSON |
| 8 | Testing | PHPUnit feature tests via `php artisan test`, `RefreshDatabase` on the in-memory database, `Artisan::call` | What is already there (R-36, F-07) |
| 9 | Style and static checks | Pint on explicit paths after each of plan steps 1 to 3, then removed in step 4; no static analyser, no CI | Pint without paths rewrites two forbidden files (run p9); the locked Pint needs PHP 8.3 |
| 10 | New Composer package | None | Everything above is met with PHP and Laravel |

## 1. Reading and validating the CSV

**Decision.** In the order of plan step 3, rules (a) to (f):
1. `is_file()` and `is_readable()`, then one `file_get_contents()`. Under Artisan a read of a missing path or a directory throws `ErrorException` (run p6), so the check comes first.
2. Drop one leading UTF-8 BOM. `preg_split('/\r\n|\n/', $bytes)`: physical line numbers from 1; a zero-length line is skipped and still counted.
3. Line checks on the text of each other line, before any split into fields. First the carriage-return check: a line that still contains `\r` is malformed (`line <n>: carriage return outside a CRLF line ending`). Then the quoting check: `/^(?:[^",]*|"[^"]*(?:""[^"]*)*")(?:,(?:[^",]*|"[^"]*(?:""[^"]*)*"))*\z/` (`line <n>: broken quoting`). A line that fails gets that one problem only.
4. `str_getcsv($line, ',', '"', '')`. The first non-empty line is the header, compared exactly with the five names.
5. Each field is judged exactly as `str_getcsv` returns it, by one pattern ending in `\z` (patterns in sections 2 and 3). Tracking ID: 1 to 255 bytes, and no byte 0x00 to 0x20 and no 0x7F at either end (255 is the size of the column on other databases, F-06; review remarks 5 and 7). Pair (day, code): an array keyed by `"$day|$code"`.
6. Day totals, kept while the lines are read (section 2).
7. All problems are collected; nothing touches the database until the list is empty.

**Showing outside text.** `NorthbankFile::printable(string $text): string` is the one place of the plan's rule P: a byte from 0x20 to 0x7E other than the backslash stays, every other byte and the backslash become `\x` and two upper-case hex digits. It is applied to the file argument (O-1), to every field value quoted in a problem text, to every tracking code in the unassigned list, and to an error message (O-4). In the unassigned list only, each code is then also shown with `,` as `\x2C`, `(` as `\x28` and `)` as `\x29`, so that the separators `, ` and ` (<day>)` of the list cannot come from a code: a code `NB-X (2026-06-02), NB-Y` read as two codes before (second review remark 3; plan G-2). A backslash in a code is already `\x5C`, so the shown text maps back to one code. A field value in a problem text is cut to its first 60 bytes and `...` before it is made printable. Why: Laravel's `line()` gives the text to Symfony's formatter, which reads `<...>` as markup: `<bg=1>` throws `Invalid "1" color` (exit 1 after the commit, review defect 1) and `<info>NB-A</info>` prints `NB-A`; raw writing alone would pass ESC and other control bytes to the terminal (run p14). `OutputFormatter::escape()` is not enough: it escapes `<` and leaves ESC as it is (run p14).

**What `str_getcsv` changes, and why the line checks exist.** It drops a carriage return or line feed at the end of an unquoted field: `"a,b,1.00\r"` gives `1.00`, `"a\r,b"` gives `a` (run p11; critique remark 3). It keeps spaces, tabs, vertical tabs and NUL (run p11). It reads `"1.00` (unclosed) and `"1.0"0` as `1.00` and keeps `N"B-A` as a code (run p8). The carriage-return check runs first, so no `\r` ever reaches it; a line feed cannot, because lines are split on it. After both checks, "nothing is trimmed" is true: every field reaches its pattern as it stands in the file. The explicit `''` escape is required: PHP 8.4 deprecates relying on the default, and `''` disables the non-standard backslash escape since 7.4 (php.net, `str_getcsv`).

**Alternatives.**
- *Laravel's validator over the rows.* `integer` refuses `007` (T1.2 expects 7) and accepts `" 1"` and `"+1"`; `decimal:2` accepts `+1.00` and `.50` (M20, X3 must fail); `regex` with `$` accepts a trailing `\n`; there is no rule for a unique pair of fields; messages are keyed `rows.3.amt`, so line numbers are mapped by hand (run p2). Only `date_format:d/m/Y` was right. Speed is not the reason: 7300 rows took 0.66 s.
- *`fgetcsv()` or `SplFileObject`.* A quoted line break makes one record span lines, so record numbers drift from physical lines (X6); an empty line comes back as `[null]` (P-9). Same field parser as `str_getcsv`.
- *A CSV library (`league/csv`).* A new dependency for a 5-column file whose fixtures have no quotes at all (F-13); the line rules stay ours anyway. Not run, so no claim about its parsing.

**Weak.** About 60 lines of our own reading code. I would choose a library if several partners sent quoted, multi-line or differently delimited files.

## 2. Money and counts

**Decision.** Counts: `/^[0-9]{1,10}\z/`, then `(int)`, then `<= 2147483647`. Commission: `/^(-?)([0-9]{1,16})\.([0-9]{2})\z/`; minor units = `(int)($whole . $cents)`, negated when the sign is `-`. Totals in the output are integer sums, formatted with `intdiv` and `%` on the absolute value (plan "Output contract").

**Day totals (plan step 3).** While the lines are read, each day keeps three running sums: Sign Ups, First Depositors, and the commissions in minor units without their signs. A sum that would pass its limit (2147483647; 999999999999999999) gives that line the total problem of the column, and the sum of that day and column is closed. Every sum the endpoint or the command forms over one day's stored rows (per campaign, per day, any order, either sign) is then at most the limit, inside 64 bits. Without it, ten amounts of `9999999999999999.99` on one day were stored, then the PHP sum became a float and `intdiv` threw after the commit, and SQLite's `SUM` failed with `integer overflow` for that day in the endpoint and in every later import (review defect 2; the overflow itself: run p3). The check is on the file only; rows put in by other means are not covered (A-30).

**Why.** R-25, R-26, A-09. The largest allowed amount is 18 digits of minor units, below `PHP_INT_MAX` on 64-bit PHP: `9999999999999999.99` gives exactly 999999999999999999, `90071992547409.93` gives 9007199254740993, `-0.75` gives -75, `-0.00` gives 0, `007.50` gives 750 (run p1).

**Alternatives.** *Floats* (`(int)($x*100)`, `round`): 114 for `1.15`, 1998 for `19.99` (run p1, P-1). *bcmath*: not loaded (run p1). *`brick/math`*: present only as a dependency of the framework (`composer.lock`, v0.14.8); it accepts `1e3`, so the pattern is needed anyway, and after it a plain integer is already exact. *A money library*: a new dependency for one currency (A-18).

## 3. Reporting day

**Decision.** `/^([0-9]{2})\/([0-9]{2})\/([0-9]{4})\z/`, then `checkdate(month, day, year)`; the stored and bound value is the string `"$y-$m-$d"` built from the groups. No date object anywhere on this path.

**Why.** R-20, A-10, P-4, P-5. The endpoint compares `day = '2026-06-02'` as text (F-02). `checkdate` rejects 31/02/2026 and 29/02/2026 and accepts 29/02/2028 (run p1).

**Alternatives.** *`DateTime::createFromFormat('d/m/Y')` or Carbon*: `31/02/2026` becomes 2026-03-03 with only a warning, `2/6/2026` is accepted, `02/06/26` is year 0026 (run p1). *`strtotime`, `Carbon::parse`*: month first, 2026-02-06 (run p1). *Binding a Carbon value*: stored as `2026-06-02 00:00:00`, 0 rows found (run p3).

## 4. Data access

**Decision.** `DB::table('partner_reports')` with `where`, `whereIn`, `selectRaw('SUM(...)')`, `delete` and multi-row `insert`. Every bound value is a string or an integer. **No statement binds more than 700 values:** rows are inserted in chunks of 100 (`array_chunk($rows, 100)`, 7 columns each), and the grouped read and the delete take the file's days in chunks of 100 (`day IN (...)` with 100 days and the partner: 101 values). All chunks run inside the one transaction (section 5), so the chunking changes nothing a reader or a failure can see.

**Why 100.** A statement fails with `too many SQL variables` above the build's limit of bound values. This build allows 250,000 (`PRAGMA compile_options`: `MAX_VARIABLE_NUMBER=250000`; an insert of 35,714 rows passed, 35,715 failed; run p13). That is a choice of the distribution, not of SQLite: the documented default is 32,766 since SQLite 3.32.0 and 999 before it ([sqlite.org/limits.html](https://Sqlite.org/limits.html)), and Laravel 12 supports SQLite from 3.26.0 ([laravel.com/docs/12.x/database](https://laravel.com/docs/12.x/database)). With the default build one insert of 4,682 rows (32,774 values) would fail: a year of 365 days needs only 13 codes a day to reach that, and the file could then never be imported (exit 1, O-4, nothing changed). The other databases Laravel supports: PostgreSQL 65,535 (the protocol numbers parameters with an Int16, [postgresql.org](https://www.postgresql.org/message-id/E1lqgSz-0004ny-7I@gemulon.postgresql.org)); MySQL 65,535 placeholders ([bugs.mysql.com 5194](https://bugs.mysql.com/bug.php?id=5194)); SQL Server 2,100 parameters ([learn.microsoft.com](https://learn.microsoft.com/ar-sa/sql/sql-server/maximum-capacity-specifications-for-sql-server)). 100 rows (700 values) and 100 days (101 values) stay under the smallest of these, 999. Cost: none measurable; a year of 3,650 rows took 0.026 s as one insert and 0.019 s as 37 inserts (run p13). One insert per file is rejected because its limit depends on the machine; one insert per day is rejected because a day's size is not bounded.

**Test.** The limit itself cannot be tested here: this build allows 250,000 values and PHP cannot lower it. What tests show is that chunking loses nothing: T2.7 (250 rows on one day, two row-chunk boundaries) and T2.8 (more days than one chunk of 100; plan F-1).

**Why.** The starter route uses the query builder and no model (F-02); the task is a change "in an existing Laravel reporting flow" (R-04).

**Alternatives.** *An Eloquent model*: a `date` cast stores `2026-06-02 00:00:00` (`getDateFormat()` is `Y-m-d H:i:s`) and the endpoint finds 0 rows (run p3); it would also need `$timestamps = false` and mass-assignment settings. *Raw SQL*: no gain, a style the project does not use. *`upsert` per (day, code)*: keeps codes a later file dropped (A-01, P-7).

## 5. All-or-nothing and overlapping writers

**Decision.** After validation, one `DB::transaction(function () { ... })`, default mode, one attempt. Inside, in this order: read the "before" totals of all days of the file (grouped, 100 days per query), delete the partner's rows of those days (100 days per statement), insert the file's rows (100 rows per statement; section 4), then build every line of O-2 and return them. After the commit the command only writes those lines. Every line goes through one private method, `$this->output->writeln($line, OutputInterface::OUTPUT_RAW)`; `line()`, `info()` and `error()` are not used. On a caught failure, in this order (plan F-4, G-1): write the two lines of O-4; then, inside its own `try`, `Log::error('northbank:import failed, nothing was changed', [...])` with exactly these four context keys in this order: `'file'` = `printable(<argument>)`, `'exception'` = the class name of the error, `'message'` = `printable(<message>)`, `'at'` = `printable($e->getFile().':'.$e->getLine())`; if the log call throws anything, write `The failure could not be written to the application log.`; return 1 in every case. Not `report($e)`. The order matters: with `laravel.log` unwritable, the log call threw first, the two lines were lost and Laravel's crash text quoted the row through the console formatter (second review remark 1). `config/database.php` is not changed.

**Why the lines are built inside.** An exit other than 0 must mean that nothing changed. Before the fix, a failure while printing after the commit (defect 1, defect 2, and with `memory_limit=128M` a 146,000-row file: review remark 1) stored the rows and exited non-zero. Built inside, any such failure, a PHP fatal error included, ends before the commit. The cost is that the write lock is held for the formatting too: one pass over the rows, small beside the inserts. **Why not `report($e)`.** Its first log line is the exception message as is: raw ESC from a code quoted in a database message reached `laravel.log` (run p14). Monolog writes the context as JSON, which escapes ESC as `\u001b` but writes a C1 control character such as U+009B (bytes C2 9B) raw and turns an invalid byte into U+FFFD (run p14); with `printable()` on `file`, `message` and `at` the entry is pure ASCII and shows the bytes the file had. `at` gives an error inside the transaction its place without a stack trace.

**Why.** I-4: a failure part-way must leave the previous rows; under `RefreshDatabase` the command's transaction is nested and a failure still restores them (run p3, P-8). The "before" read belongs inside: it must describe exactly the rows that are replaced, because that line is the only sign that an older file undid a correction (`SPEC.md`, question 1).

**What makes an import fail when another writer overlaps.** The transaction starts with a read, so it holds a shared lock until its first write; another writer that has taken the write lock in that window makes the import's first write fail at once. Two causes, both run with two processes on one database file:
- another import (run p4: `[B 2.01s] FAILED: ... database is locked`; the other import committed);
- a dashboard request: every request writes a session row (`SESSION_DRIVER=database`, F-05) (run p12: the import read its totals, a session `INSERT` arrived, the import's `DELETE` failed with `database is locked`, the session row was written, the report rows were unchanged; critique remark 4).

In both, nothing is changed, the command prints O-4 and exits 1, and running it again works. A second message was seen by the reviewer: a 1,000,000-row import under ten dashboard requests a second failed 3 times of 3 with `Import failed: ... cannot rollback - no transaction is active`, nothing changed (review remark 4). SQLite can roll a transaction back by itself on some errors, and a later `ROLLBACK` then fails with an error and no harm ([sqlite.org, lang_transaction](https://www2.sqlite.org/lang_transaction.html)); Laravel's rollback then throws that error instead of the first one. Which error started it was not determined. Two plain overlapping imports of 75,000 rows did not fail in the reviewer's 19 trials. The window is the time between the first read and the first delete, so the reads and the deletes follow each other with no other work between them. Readers are never blocked by the import and see the old day until the commit (run p10).

**Alternatives.**
- *`transaction_mode` `IMMEDIATE` in `config/database.php`.* Laravel applies it only on PHP 8.4 and later (`vendor/laravel/framework/src/Illuminate/Database/SQLiteConnection.php:28-38`); on 8.3 the run was identical to the default (run p4). It would make 8.4 behave differently and changes every transaction of the application.
- *`DB::transaction($callback, 3)`, a retry.* Works: Laravel retries on `database is locked` (`ConcurrencyErrorDetector.php:30`); the second run waited and then committed against the new state (run p5). Not chosen: the plan does not ask for waiting ("Not doing"), and it cannot be tested in the in-memory suite. I would choose it if imports were started by a scheduler or ran during heavy dashboard traffic.
- *Reading the "before" totals outside the transaction.* The transaction would start with a write and an overlap would wait, but the "before" line could describe rows another writer had already replaced (plan "Approach").
- *`Isolatable` on the command.* Acts only with `--isolated`, and a skipped run exits 0 by default (`Console/Command.php:71-78,197-205`).

**Weak.** Shown on SQLite only. On MySQL or PostgreSQL two imports of the same day could interleave; that would need a lock taken first. The failure message is the database's, not "try again".

## 6. Queues

**Decision.** No queue, job or event.

**Why.** R-30 asks for an Artisan command and R-32 for "a failure" the operator sees; the plan fixes exit codes 0 and 1 and the problem list on standard output. 7300 rows validate in 0.0135 s with the patterns (run p2).

**Alternatives.** *A queued job per file*: the exit code and the problems leave the operator's terminal; `.env` has `QUEUE_CONNECTION=database`, which needs a running worker. *Chunked jobs for a backfill*: the backfill is not built (A-11), and splitting a file breaks I-3.

## 7. Exchange with other applications

**Decision.** In: one partner CSV per run. Out: `GET /reports/partners-summary?partner=&day=`, JSON over HTTP, unchanged, for the dashboard, for Operations (`curl` and the handover's one-line sum) and for any later reconciliation tool; and the command's text on standard output with exit 0 or 1.

**Why.** R-34, R-35, 6.3. R-02 and A-20: Operations sum the elements of a day and compare them with the portal; the endpoint already gives that. R-40 describes a tool that "compares Laravel's JSON with the portal CSV".

**Alternatives.** *A new endpoint for daily totals*: a public surface no requirement asks for, in the `web` group with sessions (F-05). *An export command or `--json` output*: no consumer. *A message bus, webhooks, GraphQL*: no second system exists. *The tool reading the SQLite file*: ties it to the schema and to the file's locks.

## 8. Testing

**Decision.** PHPUnit 11.5.58 through `php artisan test`. Feature tests only, all in `tests/Feature/NorthbankImportTest.php`. Fresh database: `RefreshDatabase` on `DB_DATABASE=:memory:` (`phpunit.xml:26-27`). The command runs with `Artisan::call()` and an array of arguments; the return value is the exit code, `Artisan::output()` the text (plan "How tests work"). By hand: a separate database file, created with `touch` first (run: `migrate` on a missing file fails with `Database file at path [...] does not exist`).

**Why.** R-36 asks for "Laravel feature tests"; the starter test is one (F-07).

**Alternatives.** *Pest*: not installed, a new dependency. *`DatabaseMigrations` or a file per test*: slower, leaves files; the nested transaction already restores rows (run p3). *Unit tests of `NorthbankFile`*: R-36 asks what the dashboard sees, and every rule is reached through the endpoint. *`$this->artisan()`*: deferred execution (plan rule 4).

**Weak.** Overlapping writers, PHP 8.2 and 8.4 are outside the suite; the handover names them.

## 9. Style and static checks

**Decision.** Pint's Laravel preset, run on explicit paths only: after the tests of each of plan steps 1 to 3 are green, `vendor/bin/pint --test <files of the step>`, then without `--test`. Never `vendor/bin/pint` without paths. Plan step 4 removes `laravel/pint`; a later PHP change is checked with a Pint binary outside the repository, never by installing it back. No static analyser. No CI: the skeleton's workflows are deleted (decision 4).

**Why.** `vendor/bin/pint --test` on the project as it stands fails on `routes/web.php` (`line_ending`) and the starter migration (`braces_position`) (run p9); a run without paths rewrites both. The locked Pint 1.32.3 requires PHP `^8.3.0` (`composer.lock`), so the lockfile would not install on PHP 8.2 (plan Differences 2).

**Alternatives.** *A `pint.json` excluding the two starter files*: works (run p9) but configures a tool that step 4 removes. *PHPStan or Larastan*: a new dependency, setup and baseline inside three hours; the exact-JSON feature tests are the check that matters. *An older Pint*: the plan reports an advisory on every version that allows PHP 8.2 (not verified by me or by the critic).

**Weak.** The submitted project has no style tool and no type analysis.

## 10. New Composer packages

None: `league/csv` (1), `brick/math` or a money library (2), Pest (8), PHPStan or Larastan (9) were each rejected above. Any later package must pass the lock check of plan step 6 item 6 for PHP 8.2.0 and 8.4.0.

## Answers to the plan's "Open for stage 3"

1. **Two classes**, as in plan "Names": `ImportNorthbankReport` and `NorthbankFile`; why two is in `docs/03-architecture.md`, section 1. No migration, one test file; T2.2 is `test_daily_totals_match_portal`. Output O-1..O-4, steps 1 to 7.
2. **Attempt 5, section 1:** the Tracking ID rule, the day totals (run in `NorthbankFile::parse` while the lines are read), `printable()` and the 60-byte cut.
3. **Section 2 and weak point 5:** a day's sum is bounded for files; the remaining limit is rows from other sources.
4. **Section 5 and the rules:** raw writing through one method, the O-2 lines built inside the transaction, `Log::error` instead of `report($e)`, the second overlap message. The class diagram is in `docs/03-architecture.md`, section 3.

## Folder layout

```
app/Console/Commands/ImportNorthbankReport.php   northbank:import {file}; found without registration (run p6)
app/Northbank/NorthbankFile.php                  bytes -> rows by day, or problems; mapping NB-A 101, NB-B 202
tests/Feature/NorthbankImportTest.php            plan steps 1 to 3
README.md, HANDOVER.md, tests/clean-clone-check.sh, docs/sketch-reporting-bottleneck.md   plan steps 4 to 7
```

The partner key `northbank-za` and the mapping are class constants without a type (typed constants need PHP 8.3). No `config/` file: the mapping is part of the partner contract (R-21) and changes with a code review (A-15).

## Commands

- Setup from a clone: `composer install`; `cp .env.example .env`; `php artisan key:generate`; `touch database/database.sqlite`; `php artisan migrate`.
- Tests: `php artisan test`; the portal test alone: `php artisan test --filter=portal`.
- Style, plan steps 1 to 3: `vendor/bin/pint --test app/Console/Commands/ImportNorthbankReport.php app/Northbank/NorthbankFile.php tests/Feature/NorthbankImportTest.php`.
- Import: `php artisan northbank:import fixtures/initial.csv`, then `echo $?` (0 or 1).
- Endpoint: `php artisan serve`, then `curl -s 'http://127.0.0.1:8000/reports/partners-summary?partner=northbank-za&day=2026-06-02'`.
- A scratch database: `touch /tmp/x.sqlite && DB_DATABASE=/tmp/x.sqlite php artisan migrate`, the same variable before each command.

## Rules for the coder

Right:
- Patterns end in `\z` and write digits as `[0-9]`: with `/u`, `\d` also matches non-ASCII digits (run p1: `٣` matched); `$` matches before a final `\n` (run p1).
- The carriage-return check, then the quoting check, then `str_getcsv` with all four arguments.
- Build the day string from the pattern's groups; bind only strings and integers.
- Every output line through the one raw-writing method; every byte of outside text through `NorthbankFile::printable()`; field values in problem texts cut at 60 bytes first.
- Build the O-2 lines inside the transaction, after the inserts; write them after it returns. On a caught failure: the two lines of O-4, then `Log::error` with the fixed text and the context of section 5 inside its own `try`, then the third line if it threw; exit 1.
- Do not use tracking codes as array keys that are read back as codes: `'101'` becomes the integer 101 (run p7). Sort codes with `SORT_STRING` or `strcmp` (byte order, plan O-2): the default `sort` puts `'9'` before `'10'` (run p7).
- Inside the transaction the grouped reads, the deletes and the inserts, in that order with nothing between, each statement binding at most 700 values (section 4); then the building of the lines.
- Only PHP 8.2 features (plan "PHP versions").

Forbidden:
- Floats, `round`, `number_format`, `is_numeric`, `(float)` on the path of an amount; `DateTime`, Carbon, `strtotime` on the reporting day.
- Models, migrations, queues, events, new routes, options; changes to `config/database.php` or `phpunit.xml`.
- `line()`, `info()`, `error()`, `comment()`, `warn()`, or any output that the console formatter reads; `report($e)`; outside text in the fixed text of a log entry.
- `vendor/bin/pint` without paths; any new Composer package; everything under the plan's "Forbidden".

## Weak points

1. Our own reader: about 60 lines a library would partly replace; covered by the 38 cases of T3.2 and the 6 of T3.3.
2. An import fails, not waits, when another writer overlaps, and the behaviour is shown for SQLite only (section 5).
3. No style tool, type analysis or CI in the submitted project (section 9).
4. PHP 8.2 and 8.4 are not run here; only the rules cover them.
5. Day totals are bounded for files only: rows put into `partner_reports` by other means can still overflow a day's sum, and then the endpoint and every import of that day fail until those rows are removed by SQL (A-30; the handover names it).
6. The success lines are built while the write lock is held (section 5).
7. The log entry has no stack trace: a bug inside the transaction is logged with its class, message and place (`at`) only.
8. That the O-2 lines are built inside the transaction has no test: nothing in the suite can make the building fail after the inserts. The second review's 274 runs under memory limits are the check (second review remark 4a).

## Differences

None with the plan's decisions. Resolved: the proposal on the log entry (context values through `printable()`, and `at`) was accepted by the planner into F-4 and T2.9 and is stated in section 5. `SPEC.md` holds the three rules of step 3 that once differed (the tracking code, the day totals, quoted fields without a line break inside; `SPEC.md:17,21,22`); no difference is left.

## Evidence

Probes in `/tmp/reyo-architect/probes`, against a copy of the project in `/tmp/reyo-architect/app`:

- **p1** `p1_builtins.php`: `str_getcsv` cases; `$` against `\z`; `\d` with `/u`; `createFromFormat`, `strtotime`, `checkdate`; integer and float conversion of 12 amounts; `PHP_INT_MAX + 1` is a float; bcmath not loaded.
- **p2** `p2_validator.php`: Laravel rules on 32 values; 7300 rows: validator 0.66 s, patterns 0.0135 s.
- **p3** `p3_db.php`: Eloquent `date` cast and Carbon binding store `2026-06-02 00:00:00` (0 matches), a string stores `2026-06-02` (1 match); nested rollback; `SUM` overflow error.
- **p4** `p4_conc.php`: two imports of the current shape (read the day's totals, delete, insert) on one file, PHP 8.3.6, `DEFERRED` and, in the first run, `IMMEDIATE`: the second fails with `database is locked` at 2.01 s, the first commits at 2.54 s, rows `["A"]`.
- **p5** `p5_retry.php`: the same with `DB::transaction(..., 3)`: the second retries, reads the new totals (1), commits; rows `["B"]`.
- **p6**: a command in `app/Console/Commands` is listed by `php artisan list` with no registration; `file_get_contents` on a missing path and on a directory throws `ErrorException`, exit 1.
- **p7** `p7_keys.php`: `'101'` and `'-1'` become integer array keys; sort orders.
- **p8** `p8_quotes.php`: `str_getcsv` and the quoting check on seven lines.
- **p9**: `vendor/bin/pint --test` fails on `routes/web.php` and the starter migration; with a `pint.json` `notPath` for both it passes.
- **p10** `p10_reader.php`: a reader during an open import transaction sees the old row at 0.00 s and 1.01 s, the new one after the commit.
- **p11** `p11_trim.php`: `str_getcsv` drops `\r` at the end of an unquoted field and keeps spaces, tabs, `\x0b` and NUL.
- **p13** `p13_params.php`: `MAX_VARIABLE_NUMBER=250000` in this build; inserts of 3,650, 4,681, 4,682 and 35,714 rows pass, 35,715 and 40,000 fail with `too many SQL variables`; 3,650 rows over 365 days: one insert 0.026 s, 37 inserts of 100 rows 0.019 s.
- **p14** (a throwaway command in the scratch copy, notes in `p14_output.md`): `line('<bg=1>')` throws `Invalid "1" color`, exit 1; `line('<info>NB-A</info>')` prints `NB-A`; `writeln(..., OUTPUT_RAW)` writes markup, ESC and 0xFF as they are; `OutputFormatter::escape()` escapes `<` and leaves ESC; `Log::error` with a context writes ESC as `\u001b`, 0xFF as U+FFFD and U+009B raw; `report()` writes raw ESC in its first line.
- **p12** `p12_session.php`: an import that has read its totals and a session `INSERT` in another process: the import fails with `database is locked`, the session row is written, the report rows are unchanged.
- Sources: [php.net str_getcsv](https://www.php.net/str-getcsv); [php.net PHP 8.3 new features](https://www.php.net/manual/en/migration83.new-features.php); `vendor/laravel/framework/src/Illuminate/Database/SQLiteConnection.php`, `.../Database/Concerns/ManagesTransactions.php`, `.../Database/ConcurrencyErrorDetector.php`, `.../Console/Command.php`; `composer.lock`.

Not verified: PHP 8.2 and 8.4, MySQL and PostgreSQL, `league/csv`, files larger than the fixtures except the 7300-row timing, and the advisory on older Pint versions.
