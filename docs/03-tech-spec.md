# 03. Technology: Northbank ZA in Partners Summary

Stage 3, round 1. **Status: agreed by the candidate on 14.12 at 15:57 (Kyiv time), without objections, as proposed; Differences 2 and the handling of Pint (section 9) included.** The record is in `docs/03-tech-debate.md`, entry 2.

Sources: `docs/00-task.md` (R-n), `docs/01-analysis.md` (F, A, D, I, V, L, P; a bare number is a section of it), `docs/01-grilling.md`, `docs/02-decisions.md`, `SPEC.md`, `docs/02-plan.md` (as changed at 15:45: "the plan", T-n are its tests). "(run pN)" is a probe I ran under `/tmp/reyo-architect` on PHP 8.3.6, Laravel 12.77.0, SQLite 3.45.1; the list and the outputs are in the section "Evidence". Nothing in the repository was changed except this file and the debate log.

## Given, not chosen

Laravel 12 (12.77.0 locked), PHP `^8.2` (`composer.json:9`; the code must run on 8.2, 8.3 and 8.4, plan "PHP versions"), SQLite with the default configuration (R-07, R-12), PHPUnit 11.5.58 run by `php artisan test` (R-09), Pint 1.32.3 until step 6 of the plan removes it (`docs/02-decisions.md`, plan Differences 7). The endpoint, the starter table and the starter test stay as they are (A-14).

## Decisions at a glance

| # | Question | Decision | Main reason |
|---|---|---|---|
| 1 | Reading and validating the CSV | PHP built-ins: read the file whole, split lines on CRLF or LF, a whole-line quoting check, `str_getcsv` with an explicit empty escape, then one regular expression per field on the text | The rules of V-1..V-9 are about text; Laravel's validator gets 4 of 5 fields wrong for our rules (run p2) |
| 2 | Money and counts | Text checked by regex, then the digit string cast to a PHP integer; sign applied after | Exact for every allowed value (run p1); floats are wrong on `1.15` (P-1) |
| 3 | Reporting day | Regex `DD/MM/YYYY` plus `checkdate()`, written as the string `YYYY-MM-DD`; no date object anywhere | A date object is stored as `2026-06-02 00:00:00` and the endpoint finds 0 rows (run p3, P-5) |
| 4 | Data access | Query builder `DB::table(...)`, as the starter route; no Eloquent models | Same style as the existing flow; a model with a `date` cast breaks the endpoint (run p3) |
| 5 | All-or-nothing, overlapping runs | One `DB::transaction()` around: log read, day decision, delete and insert of whole days, log write. Default mode and one attempt | I-4, I-9, L-11; an overlapping run fails with nothing changed (run p4) |
| 6 | Queues | None | An operator needs the exit code and the problem list now (R-30, R-32, 6.2) |
| 7 | Exchange with other applications | The existing JSON endpoint over HTTP, unchanged; the command's standard output and exit codes; no new endpoint, format or protocol | R-34, R-35; R-40 itself describes a tool that reads this JSON |
| 8 | Testing | PHPUnit feature tests via `php artisan test`, `RefreshDatabase` on the in-memory database of `phpunit.xml`, the command run with `Artisan::call` | What is already there; plan "How tests work" |
| 9 | Static checks and style | Pint, already installed, on explicit paths of new files before plan step 6 removes it; no static analyser | Pint on the whole project rewrites two forbidden files (run p9) |
| 10 | New Composer dependency | None | Every item above is met with PHP and Laravel; a package would also have to pass the PHP 8.2 lock check (plan step 8 item 6) |

## 1. Reading and validating the CSV

**Decision.** `is_file()` and `is_readable()` first, then `file_get_contents()` once; the same bytes give `file_sha256` (`hash('sha256', $bytes)`). Drop one leading UTF-8 BOM. `preg_split('/\r\n|\n/', $bytes)`: physical line numbers from 1; a zero-length line is skipped and still counted. Each other line must pass the quoting check `/^(?:[^",]*|"[^"]*(?:""[^"]*)*")(?:,(?:[^",]*|"[^"]*(?:""[^"]*)*"))*\z/`, then becomes fields with `str_getcsv($line, ',', '"', '')`. Header: exact comparison of the five fields with F-14. Fields: one anchored regex each on the raw text (rules of plan step 3). Pair (day, code): an array keyed by `"$day|$code"`. All problems are collected, then reported; nothing is written before the list is empty.

**Why.** V-1..V-9 and plan step 3 define validity on the text: digits only, no `+`, exactly two decimals, no white space, physical line numbers, all problems at once. Only the first step (splitting a record into fields) is generic; `str_getcsv` does it in one call. The explicit `''` escape is required: PHP 8.4 deprecates relying on the default, and `''` disables the non-standard backslash escape since 7.4 (php.net, `str_getcsv` changelog). The quoting check closes a gap of `str_getcsv`: it accepts `...,"1.00` and `...,"1.0"0` as the amount `1.00` (run p8; see Differences 2).

**Alternatives.**
- *Laravel's validator over the rows* (`rows.*.field`). Rejected: `integer` refuses `007` (T1.2 expects 7) and accepts `" 1"` and `"+1"`; `decimal:2` accepts `+1.00` and `.50` (M20, X3 must fail); `regex` with `$` accepts a trailing `\n`; there is no rule for a unique pair of two fields (V-8); messages are keyed `rows.3.amt`, so line numbers are mapped by hand anyway (run p2). Only `date_format:d/m/Y` was right. Speed is not the reason: 7300 rows took 0.66 s.
- *`fgetcsv()` on a stream, or `SplFileObject`.* Rejected: a quoted line break makes one record span lines, so record numbers drift from physical lines (plan rule (d), X6); an empty line comes back as `[null]` (P-9). Same parser as `str_getcsv` otherwise.
- *A CSV library (`league/csv`).* Rejected: a new dependency for a 5-column file whose fixtures have no quotes at all (F-13); the line-level rules (BOM, empty lines, physical numbers) stay ours anyway; it must pass the PHP 8.2 lock check; archives cannot be downloaded here. I did not run it, so I make no claim about its parsing.

**Weak.** About 40 lines of our own reading code. I would choose a library when several partners send quoted, multi-line or differently delimited files.

## 2. Money and counts

**Decision.** Counts: `/^[0-9]{1,10}\z/`, then `(int)`, then `<= 2147483647`. Commission: `/^(-?)([0-9]{1,16})\.([0-9]{2})\z/`; minor units = `(int)($whole . $cents)`, negated when the sign is `-`. Totals in the output are integer sums, formatted with `intdiv` and `%` on the absolute value (plan "Output contract").

**Why.** R-25, R-26, A-09, V-6, V-7. The largest allowed amount has 18 digits as minor units, below `PHP_INT_MAX` (9223372036854775807) on 64-bit PHP: `9999999999999999.99` gives exactly 999999999999999999, `90071992547409.93` gives 9007199254740993, `-0.75` gives -75, `-0.00` gives 0, `007.50` gives 750 (run p1).

**Alternatives.** *Float arithmetic* (`(int)($x*100)`, `round`): 114 for `1.15`, 1998 for `19.99`, ...994 for `90071992547409.93` (run p1, P-1). *bcmath*: not loaded here (F-01, run p1). *`brick/math` `BigDecimal`*: present only as a dependency of the framework (`composer.lock:1079`, v0.14.8); it accepts `1e3` (run), so the regex is needed anyway, and after the regex a plain integer is already exact. *A money library*: new dependency for one currency (A-18).

**Weak.** Exactness rests on 64-bit PHP. A day's sum can still overflow (Differences 3).

## 3. Reporting day

**Decision.** `/^([0-9]{2})\/([0-9]{2})\/([0-9]{4})\z/`, then `checkdate(month, day, year)`; the stored and bound value is the string `"$y-$m-$d"`. The digits are copied, never re-formatted through a date object. `accepted_at` is `now()->format('Y-m-d H:i:s')` (app timezone UTC, F-11), so `travelTo` pins it in tests.

**Why.** R-20, A-10, V-4, P-4, P-5. The endpoint compares `day = '2026-06-02'` as text (F-02). `checkdate` rejects 31/02/2026 and 29/02/2026 and accepts 29/02/2028 (run p1).

**Alternatives.** *`DateTime::createFromFormat('d/m/Y')` or Carbon*: turns `31/02/2026` into 2026-03-03 with only a warning, accepts `2/6/2026`, reads `02/06/26` as year 0026 (run p1). *`strtotime`/`Carbon::parse`*: month first, `02/06/2026` becomes 2026-02-06 (run p1). *Validator `date_format:d/m/Y`*: correct (run p2), but the value must still be converted, and the validator is rejected in section 1. *Binding a Carbon value*: stored as `2026-06-02 00:00:00`, endpoint finds 0 rows (run p3).

## 4. Data access

**Decision.** `DB::table('partner_reports')`, `DB::table('partner_deliveries')`, `DB::table('partner_delivery_days')`: `where`, `delete`, `insert`, `insertGetId`, `max`, `selectRaw('SUM(...)')`. Rows of a day are inserted with one multi-row `insert`.

**Why.** The starter route uses the query builder and no model (F-02); the task is a change "in an existing Laravel reporting flow" (R-04). Every value written is an explicit string or integer, which is what the endpoint needs (section 3).

**Alternatives.** *Eloquent models* for the three tables: a `date` cast stores `2026-06-02 00:00:00` (`getDateFormat()` is `Y-m-d H:i:s`) and the endpoint finds 0 rows (run p3); a model would also need `$timestamps = false` and mass-assignment settings, three files with no behaviour. *Raw SQL through `DB::statement`/PDO*: no gain over the builder, and a style the project does not use. *`upsert` per (day, code)*: contradicts A-01 (P-7).

**Weak.** Nothing stops other code from writing Northbank rows (A-30); a model would not stop it either.

## 5. All-or-nothing and overlapping runs

**Decision.** After validation, one `DB::transaction(function () { ... })` with the default single attempt. Inside, in this order: read the log for the file's days, decide each day (L-5, L-6), read the "before" totals, and, if accepted or a replay, delete the partner's rows of each day, insert the file's rows, write `partner_deliveries` and `partner_delivery_days`. A refusal is decided inside the same transaction and returns without writing. `config/database.php` is not changed.

**Why.** I-4, I-9, L-7, L-10, L-11. One transaction makes the check and the write one step; SQLite gives one writer at a time. Measured with two processes on one database file (run p4): both read the log, the first writes, the second fails at its first write with `SQLSTATE[HY000]: General error: 5 database is locked`; the first commits; one delivery, rows of the first run only. Under `RefreshDatabase` the command's transaction is nested and a failure still restores the rows (run p3; P-8). The command reports the failure as O-6, exit 1, `Nothing was changed.`; the operator runs it again and it is judged against the new log. This is the behaviour the plan already describes (step 4 item 5), so the handover text stays.

**Alternatives.**
- *`transaction_mode` `IMMEDIATE` in `config/database.php`.* Rejected: Laravel applies it only on PHP 8.4 and later (`vendor/.../Database/SQLiteConnection.php:28-38`); on 8.3 the run was identical to the default (run p4). It would make 8.4 behave differently from 8.2 and 8.3, and it changes every transaction of the application.
- *`DB::transaction($callback, 3)`, a retry.* Works: Laravel retries on `database is locked` (`ConcurrencyErrorDetector.php:30`, `ManagesTransactions.php:26-113`); the second run waited, re-read the log (1 delivery) and was accepted after the first (run p5). Not chosen: I-9 is met without it, the callback must then have no effect outside the database (no output, no state) until commit, and it cannot be tested in the in-memory suite. I would choose it if imports are started by a scheduler or a script that can start two at once.
- *`Isolatable` on the command.* Rejected: it acts only when `--isolated` is passed, and a skipped run exits 0 by default (`Console/Command.php:71-78,150-158,197-205`): a skipped import would look like success.
- *`Cache::lock`.* Rejected: a second mechanism outside the transaction; a killed process keeps the lock until its timeout.
- *Rows and log in separate transactions.* Rejected: L-11 breaks on a failure between them (P-16).

**Weak.** Verified on SQLite only. On MySQL or PostgreSQL two runs could both read the old log and both write; that change would need a lock taken at the start (for example `lockForUpdate` on a per-partner row). An overlapping run ends as a failure with a database message, not as a clear "another import is running".

## 6. Queues

**Decision.** No queue, job or event. The command does all work in its own process and returns its exit code.

**Why.** R-30 asks for an Artisan command; R-32 for "a failure" the operator sees; 6.2 and the plan fix exit codes 0, 1, 2 and the problem list on standard output. A year of rows validates in well under a second (run p2: 7300 rows, 0.0135 s with the regexes).

**Alternatives.** *A queued job per file*: the exit code and the problem list leave the operator's terminal; `.env` has `QUEUE_CONNECTION=database`, which needs a running worker; a failure becomes a row in `failed_jobs`. *Chunked jobs for the backfill*: the backfill is not built (A-11), and splitting a file breaks I-3.

**Weak.** A very large file blocks the terminal and holds the write lock for the whole run. I would reconsider only after measuring a real year file (plan step 9).

## 7. Exchange with other applications

**Decision.** In: the partner's CSV, one file per run. Out: (a) `GET /reports/partners-summary?partner=&day=`, JSON over HTTP, unchanged, for the dashboard, for Operations (`curl`) and for any later reconciliation tool; (b) the command's text on standard output and its exit code (0, 1, 2) for operators and scripts; (c) the delivery log read with the handover's `tinker` query.

**Why.** R-34, R-35 and 6.3: the endpoint and its response stay as they are. R-02 and A-20: Operations sum the elements of a day and compare them with the portal; the endpoint already gives that. R-40 describes the reconciliation tool as one that "compares Laravel's JSON with the portal CSV": it needs nothing new. Exit codes let a backfill loop tell a refused file (2) from a bad one (1) (6.2).

**Alternatives.** *A new endpoint for daily totals or for the log*: a new public surface no requirement asks for, in the `web` group with sessions (F-05). *A CSV or JSON export command, or `--json` output of the import*: no consumer named. *A message bus, webhooks, GraphQL or gRPC*: no second system exists. *The reconciliation tool reading the SQLite file directly*: ties it to the schema and to the file's locks.

## 8. Testing

**Decision.** PHPUnit 11.5.58 through `php artisan test` (Collision). Feature tests only, in `tests/Feature`, as the plan lists them. Fresh database: `RefreshDatabase` on `DB_DATABASE=:memory:` from `phpunit.xml:26-27`; migrations run once per process, each test in a rolled-back transaction. The command runs in the test process with `Artisan::call()` and an array of arguments; its return value is the exit code, `Artisan::output()` its text (plan "How tests work", items 4 and 5). By hand: a separate database file, `touch` first (run: `migrate` on a missing file fails with `Database file at path [...] does not exist`), then `DB_DATABASE=<file> php artisan migrate`.

**Why.** R-36 asks for "Laravel feature tests"; the starter test is one (F-07). The kept `.github/workflows/tests.yml` runs `php artisan test` on PHP 8.2, 8.3 and 8.4 with no database file; the in-memory database needs none.

**Alternatives.** *Pest*: not installed (`composer.lock` has no `pestphp` package), a new dependency and a second style of test. *`DatabaseMigrations` or a database file per test*: slower and leaves files; the nested transaction already restores rows (run p3). *Unit tests of the reader*: R-36 asks what the dashboard sees; every rule is reached through the endpoint (plan rule 2). *`$this->artisan()`*: deferred execution and the matching trap of `expectsOutputToContain` (plan item 5, run by the planner).

**Weak.** Overlapping runs and PHP 8.2/8.4 are not covered by the suite (plan "Not doing", step 7).

## 9. Static checks and style

**Decision.** Keep the code in the Laravel preset of Pint. While Pint is installed (plan steps 1 to 5), run it on explicit paths only: `vendor/bin/pint --test <new or changed PHP files>`, then without `--test` on the same paths. Never `vendor/bin/pint` without paths. After plan step 6 removes the package, a later PHP change is checked with a Pint binary outside the repository (for example a scratch copy of `vendor/`), never by installing it back. No static analyser. CI is the kept `tests.yml`, unchanged.

**Why.** `vendor/bin/pint --test` on the project as it stands fails on `routes/web.php` (`line_ending`) and the starter migration (`braces_position`) (run p9); a run without paths would rewrite both, which AC1 and the plan forbid. Pint leaves the lock because 1.32.3 needs PHP `^8.3.0` (`composer.lock`, run; plan Differences 7).

**Alternatives.** *A `pint.json` with `notPath` for the two starter files*: works (run p9: `--test` then passes), but it configures a tool step 6 removes. *PHPStan or Larastan*: a new dependency that must pass the PHP 8.2 lock check, setup and baseline cost inside three hours; the exact-JSON feature tests are the check that matters here. *Keeping Pint at an older version*: every version allowing PHP 8.2 is under an advisory (plan step 6, run by the planner). *`.styleci.yml`*: kept by the candidate and inert unless the StyleCI service is connected.

**Weak.** No style tool in the submitted project. No type analysis: a wrong type shows only if a test reaches it.

## 10. New Composer dependencies

None. Each candidate package was rejected above: `league/csv` (1), `brick/math` as a direct dependency and money libraries (2), Pest (8), PHPStan/Larastan (9). Any later addition must pass the lock check of plan step 8 item 6 for 8.2.0 and 8.4.0.

## Answers to "Open for stage 3"

1. **Where things live, names.** See "Folder layout". Test method of T2.2: `test_daily_totals_match_portal`. The split of work between the classes is fixed in round 2.
2. **How a CSV record is parsed.** Section 1: line split first, quoting check, `str_getcsv($line, ',', '"', '')`. The explicit escape answers the PHP 8.4 deprecation (php.net, `str_getcsv`). PHP 8.3 changed only the result for a field that is a lone unterminated quote (php.net changelog); the quoting check refuses such a line on every version.
3. **Migrations and column types.** One file, `database/migrations/2026_12_14_000000_create_partner_delivery_log_tables.php` (sorts after `2026_01_01_000000`); `down()` drops `partner_delivery_days`, then `partner_deliveries`. Checked on SQLite (run p3, p6):

   ```php
   // partner_deliveries
   $table->id();
   $table->string('partner');
   $table->text('file_name');                       // a path may exceed 255 characters
   $table->char('file_sha256', 64);
   $table->boolean('is_override')->default(false);  // reads back as integer 0 or 1
   $table->dateTime('accepted_at');
   // partner_delivery_days
   $table->id();
   $table->foreignId('delivery_id')->constrained('partner_deliveries')->restrictOnDelete();
   $table->date('day');                             // same type as partner_reports.day
   $table->char('fingerprint', 64);
   $table->foreignId('displaced_delivery_id')->nullable()->constrained('partner_deliveries')->restrictOnDelete();
   $table->unique(['day', 'delivery_id']);
   ```

   SQLite enforces the foreign keys (`FOREIGN KEY constraint failed` on a missing delivery, run p3).
4. **How the transaction is opened.** Section 5: `DB::transaction()`, default mode, one attempt. The handover keeps the plan's text: the second overlapping run fails with `database is locked`, exit 1, nothing changed, run it again.
5. **A Composer package.** None (section 10).

## Folder layout

```
app/Console/Commands/ImportNorthbankReport.php        northbank:import {file} {--override}; found without registration (run p6)
app/Northbank/NorthbankFile.php                       reading, validation, conversion, mapping NB-A 101, NB-B 202
app/Northbank/DeliveryLog.php                         fingerprint, day states, log write
database/migrations/2026_12_14_000000_create_partner_delivery_log_tables.php
tests/Feature/NorthbankImportTest.php                 plan steps 1 to 3
tests/Feature/NorthbankDeliveryLogTest.php            plan steps 4 and 5
README.md, HANDOVER.md, tests/clean-clone-check.sh, docs/sketch-reporting-bottleneck.md   plan steps 6 to 9
```

The partner key `northbank-za` and the mapping are class constants without a type (typed constants need PHP 8.3). No `config/` file: the mapping is part of the partner contract (R-21) and changes with a code review, not a setting (A-15).

## Commands

- Setup from a clone: `composer install`; `cp .env.example .env`; `php artisan key:generate`; `touch database/database.sqlite`; `php artisan migrate`.
- Tests: `php artisan test`; one area: `php artisan test --filter=portal`.
- Style, plan steps 1 to 5: `vendor/bin/pint --test app/Console/Commands app/Northbank database/migrations/2026_12_14_000000_create_partner_delivery_log_tables.php tests/Feature/NorthbankImportTest.php tests/Feature/NorthbankDeliveryLogTest.php`.
- Import: `php artisan northbank:import fixtures/initial.csv` (add `--override` only to accept a refused file); `echo $?` shows 0, 1 or 2.
- Endpoint: `php artisan serve`, then `curl -s 'http://127.0.0.1:8000/reports/partners-summary?partner=northbank-za&day=2026-06-02'`.
- A scratch database: `touch /tmp/x.sqlite && DB_DATABASE=/tmp/x.sqlite php artisan migrate`, then the same variable before each command.

## Rules for the coder

Right:
- Validate on the raw text with anchored patterns that end in `\z`; write digits as `[0-9]`. With the `/u` flag `\d` also matches non-ASCII digits (run p1: `٣` matched); `$` matches before a final `\n` (run p1).
- Build the day string from the regex groups; bind only strings and integers.
- Call `str_getcsv` with all four arguments; run the quoting check before it.
- Check `is_file` and `is_readable` before reading: under Artisan `file_get_contents` on a missing path or a directory throws `ErrorException` (run p6), which would bypass O-5.
- Do not use tracking codes as array keys that are read back as codes: `'101'` becomes the integer 101 (run p7). Key by `"$day|$code"` or keep codes in values. Sort codes for the fingerprint with `strcmp` or `SORT_STRING`: the default `sort` puts `'9'` before `'10'` (run p7).
- Everything that decides or writes runs inside the one transaction; output is printed after it returns.
- Only PHP 8.2 features (plan "PHP versions").

Forbidden:
- Floats, `round`, `number_format`, `is_numeric`, `(float)` on the path of an amount; `DateTime`, Carbon, `strtotime` on the reporting day.
- Eloquent models for these tables; changes to `config/database.php` or `phpunit.xml`; queues, jobs, events, new routes.
- `vendor/bin/pint` without paths; any new Composer package; everything the plan lists under "Forbidden".

## Weak points

1. Our own reader: about 40 lines that a library would replace. Covered by T3.2 and T3.3 and the quoting cases of Differences 2.
2. Overlapping runs fail instead of waiting, and the behaviour is shown for SQLite only (section 5).
3. No style tool or static analyser in the submitted project (section 9).
4. PHP 8.2 and 8.4 are not run here; only the rules and the kept CI cover them.
5. Exactness of money needs 64-bit PHP; a day's sum is not bounded (Differences 3).

## Differences

1. **The plan's "Open for stage 3" says another transaction mode "would make it wait".** On PHP 8.2 and 8.3 the `transaction_mode` setting is ignored: Laravel uses it only from PHP 8.4 (`SQLiteConnection.php:28-38`); with `IMMEDIATE` on 8.3 the second run failed exactly as with the default (run p4). Waiting on every version is possible only with the retry of section 5 (run p5). My decision does not depend on this; the plan's handover text stands.
2. **A broken quote passes the reading rules of plan step 3.** `str_getcsv` returns the amount `1.00` for `...,"1.00` (unterminated) and for `...,"1.0"0`, and keeps `N"B-A` as a code (run p8); all three then pass the field rules. Proposal: the whole-line check of section 1, problem text `line <n>: broken quoting` (then no field of that line is checked), and these three lines as cases of T3.2. Well-formed quoting (X7, M17, a doubled `""`) passes the check (run p8). Agreed with the proposal (15:57). For the coder, three more cases of T3.2, numbered Q1..Q3 so that they do not collide with the plan's X1..X7: the file H + one line, `02/06/2026,NB-A,1,0,"1.00` (Q1), `02/06/2026,NB-A,1,0,"1.0"0` (Q2), `02/06/2026,N"B-A,1,0,1.00` (Q3); each after both deliveries, exit 1, substring `line 2: broken quoting`, `2026-06-02` = J-02-CORRECTED, `2026-06-03` = J-03, delivery ids unchanged; in step 5 the same with `--override` (T5.3). The plan's file is not changed: this section is the source of these three cases.
3. **A day's sum is not bounded.** V-7 bounds each amount at 16 digits before the point, but SQLite's `SUM` fails with `integer overflow` above `PHP_INT_MAX` (run p3), so about ten maximal amounts on one day would make the endpoint fail, and a PHP sum would silently become a float (run p1). Real commissions are many orders of magnitude below that. I propose no change; it is recorded as a limit.

## Evidence

Probes in `/tmp/reyo-architect/probes`, run against a copy of the project in `/tmp/reyo-architect/app`:

- **p1** `p1_builtins.php`: `str_getcsv` cases; `$` vs `\z`; `\d` with `/u`; `createFromFormat`, `strtotime`, `checkdate`; integer and float conversion of 12 amounts; `PHP_INT_MAX + 1` is a float; bcmath not loaded.
- **p2** `p2_validator.php`: Laravel rules on 32 values (results quoted in section 1); 7300 rows: validator 0.66 s, regexes 0.0135 s.
- **p3** `p3_db.php`: Eloquent `date` cast and Carbon binding store `2026-06-02 00:00:00` (0 matches), a string stores `2026-06-02` (1 match); foreign key enforced; `is_override` reads back `1`; nested transaction rollback; `SUM` overflow error.
- **p4** `p4_conc.php`: two processes, `DEFERRED` and `IMMEDIATE` on PHP 8.3.6: in both, `[B 2.01s] FAILED: ... database is locked`, `[A 2.54s] committed`, rows `["A"]`, 1 delivery.
- **p5** `p5_retry.php`: the same with `DB::transaction(..., 3)`: B `attempt 2`, `read log: 1 deliveries`, committed; rows `["B"]`, deliveries `["A","B"]`.
- **p6**: a command in `app/Console/Commands` appears in `php artisan list` with no registration; `file_get_contents` on `/nonexistent` and on `fixtures` throws `ErrorException`, exit 1; `php artisan migrate` of the log migration on SQLite, the schema printed.
- **p7** `p7_keys.php`: `'101'` and `'-1'` become integer keys, `strlen()` then fails under `strict_types`; sort orders.
- **p8** `p8_quotes.php`: `str_getcsv` and the quoting check on seven lines.
- **p9**: `vendor/bin/pint --test` on the copy: fail on `routes/web.php` and the starter migration; with a `pint.json` `notPath` for both: passed.
- Sources: [php.net str_getcsv](https://www.php.net/str-getcsv) (escape argument, 7.4 and 8.3 and 8.4 changelog); [php.net PHP 8.3 new features](https://www.php.net/manual/en/migration83.new-features.php) (typed class constants); `vendor/laravel/framework/src/Illuminate/Database/SQLiteConnection.php`, `.../Database/Concerns/ManagesTransactions.php`, `.../Database/ConcurrencyErrorDetector.php`, `.../Console/Command.php`; `composer.lock` (versions, pint's `php ^8.3.0`, brick/math via the framework); `.github/workflows/tests.yml`.

Not verified: PHP 8.2 and 8.4, MySQL and PostgreSQL, `league/csv`, files larger than the fixtures except the 7300-row validation timing.
