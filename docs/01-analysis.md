# 01. Analysis: Northbank ZA in Partners Summary

Stage 1. Source of the requirements: `docs/00-task.md` only. Paths are relative to the repository root.
Identifiers: R requirement, F fact, A assumption, I import rule, V validation rule, E worked example, M/T file variant, P pitfall, Q question.
"run: X" means the output of script X that I ran (list in section 10). Nothing in the repository was changed.

## 1. Requirements, verbatim

Status: **now** = can be closed from the text and the repository; **A-n** = closed by that assumption; **Q-n** = also put to the candidate; **after R-n** = depends on it; **context** = nothing to build.

| ID | Text of `docs/00-task.md`, word for word | Status |
|---|---|---|
| R-00 | Add a partner to Partners Summary | context |
| R-01 | Operations asks: “Please add Northbank ZA’s Affiliate Report to Partners Summary. | after R-30; A-03 |
| R-02 | Before we enable it, show me that the dashboard matches the partner portal. | after R-30, R-34; A-12, A-20 |
| R-03 | We’ll need the last year of reports.” | A-11 |
| R-04 | You own this change in an existing Laravel reporting flow. | context |
| R-05 | The starter provides the reporting table, a JSON summary route used by the dashboard, and a feature test for an existing partner. | now (F-02, F-06, F-07) |
| R-06 | All partner data is synthetic. | context |
| R-07 | Use PHP 8.2+ with Laravel 12’s required extensions, PDO SQLite and Composer 2. | now (F-01) |
| R-08 | Composer needs either the PHP `zip` extension or the `unzip` command to unpack packages. | now (F-01) |
| R-09 | Work in a fresh directory, starting from the directory where you extracted this ZIP: `composer create-project --prefer-dist laravel/laravel app '^12.0'`; `cp -R starter/. app/`; `cp -R fixtures app/fixtures`; `cd app`; `touch database/database.sqlite`; `php artisan migrate`; `php artisan test` | done per `docs/worklog.md` (F-20) |
| R-10a | The first command creates a standard Laravel 12 project in `app/`. | context |
| R-10b | The copy commands add the starter files and fixtures. | context |
| R-11 | Migrate and test should pass before you change anything. | now (F-09, F-10) |
| R-12 | The default Laravel SQLite configuration is sufficient. | now (F-11) |
| R-13 | If setup blocks you, tell us the exact command and output where it stopped. | not triggered (F-20) |
| R-14 | Timebox the required work to three hours after setup. | Q-5 |
| R-15 | Record unfinished work and how you would verify it. | after R-30..R-37 |
| R-16 | Use your usual tools, including AI. | context; Q-3 |
| R-17 | Be ready to demonstrate your changes and explain your decisions. | context (the demonstration) |
| R-18 | Each CSV is a complete snapshot for Northbank for every reporting day present in that file. | A-01 |
| R-19 | A later file replaces those days for that partner. | A-01, A-04 |
| R-20 | Input dates are DD/MM/YYYY in the partner’s local reporting calendar. | A-10 |
| R-21 | NB-A maps to campaign 101 and NB-B to 202. | now; A-13, A-16 |
| R-22 | Keep unknown tracking codes visible as unassigned. | A-02 |
| R-23 | The portal includes them. | now (A-02 evidence) |
| R-24 | Registrations and first deposits are counts. | A-08 |
| R-25 | Commission is signed ZAR with two decimal places. | A-09 |
| R-26 | The dashboard contract expresses it as integer minor units. | now (F-06, F-07) |
| R-27 | fixtures/initial.csv and fixtures/replacement.csv are delivered in that order. | now; A-04 |
| R-28 | fixtures/portal.csv is the independent daily total after both deliveries. | now; A-20 |
| R-29a | 1. Before coding, write a short SPEC.md with the affected data flow, your acceptance checks and any open business question. | draft now; final after the grilling |
| R-29b | Give a provisional recommendation where needed. | draft now, in `SPEC.md` |
| R-30 | 2. Implement a Laravel Artisan command to import one Northbank file. | after A-01..A-13; section 6 |
| R-31 | An operator must be able to repeat a delivery safely. | A-04; Q-1 |
| R-32 | A malformed file must return a failure and leave the previous report intact. | A-05..A-09 |
| R-33 | Choose the command signature and document it. | section 6.1; after R-30 |
| R-34 | 3. Demonstrate the result through the existing GET /reports/partners-summary endpoint. | now: the route needs no change (E1..E9) |
| R-35 | Preserve its response for existing consumers. | A-14 |
| R-36 | Add Laravel feature tests covering the import and what the dashboard sees after a correction, replay and failed import. | after R-30; section 8 |
| R-37 | 4. Give Operations a short handover with runnable commands, a comparison of the final daily totals against the portal and your proposed checks before enabling a year-long backfill. | after R-30, R-34; section 7 |
| R-38 | Submit the app source and Composer lockfile, excluding vendor/, .env and local database files. | now (F-12); Q-3 |
| R-39 | If time remains, pick one small addition. | Q-4 |
| R-40 | For example, write an independent Python reconciliation check that compares Laravel’s JSON with the portal CSV and exits unsuccessfully on a mismatch. | Q-4 |
| R-41 | Or sketch how you would measure a reporting bottleneck and decide whether ClickHouse or a Rust worker would help. | Q-4 |
| R-42 | The full core score is available with Laravel alone. | context (the only statement about scoring) |
| R-43 | Stop at three hours even if you skip the extension. | Q-5 |

The text names no other scoring criteria. What it says will be asked: a demonstration and an explanation of decisions (R-17).

## 2. Facts about the existing project

| ID | Fact | Source |
|---|---|---|
| F-01 | PHP 8.3.6, Composer 2.8.12, Laravel 12.77.0. `composer.json` requires `php ^8.2`. Loaded: pdo_sqlite, sqlite3, mbstring, intl, zip. Not loaded: bcmath. | `php -v`, `composer --version`, `php artisan --version`, `php -m`; `composer.json:9`; `composer.lock:1066` |
| F-02 | The endpoint is a closure in `routes/web.php:10-25`: validation `partner` required string, `day` required `date_format:Y-m-d` (`:11-14`); query on `partner_reports` filtered by both, `SUM` of the three measures, `GROUP BY campaign`, `ORDER BY campaign` (`:16-22`); response `{"data": rows}` (`:24`). There is no controller, model or other partner code in `app/`, `config/`, `routes/`. | `routes/web.php`; `grep -rn partner` over those folders: no other hit |
| F-03 | Response shape, observed over HTTP on a scratch copy with five seeded rows for one day (campaigns 7, 7, NULL, NULL, 3): `{"data":[{"campaign":null,"registrations":5,"first_deposits":1,"commission_minor":25},{"campaign":3,"registrations":1,"first_deposits":1,"commission_minor":1},{"campaign":7,"registrations":5,"first_deposits":1,"commission_minor":1200}]}`. So: one element per campaign; all NULL-campaign rows merge into one element; NULL sorts first (SQLite 3.45.1); values are JSON numbers; `code` is never exposed; status 200, `Content-Type: application/json`. | run: curl probe 1 |
| F-04 | Unknown partner or a day with no rows: 200 `{"data":[]}`. `partner=Legacy` (capital L) for data stored as `legacy`: `{"data":[]}`. Extra query parameters are ignored. `day=02/06/2026` and `day=2026-6-2`: 422 with `Accept: application/json`. No parameters without that header: 302 to `/`. POST: 405. | run: curl probes 2-10 |
| F-05 | The route is in the `web` group (`bootstrap/app.php:9`). Each response sets `XSRF-TOKEN` and `laravel-session` cookies. With `SESSION_DRIVER=database` (`.env:30`) the probe requests left 33 rows in `sessions`. | run: curl probe 1; `assertexact.php` |
| F-06 | Table `partner_reports` (`database/migrations/2026_01_01_000000_create_partner_reports.php:10-20`): `id`, `partner` string, `day` date, `code` string, `campaign` unsignedInteger **nullable** (`:15`), `registrations` integer, `first_deposits` integer, `commission_minor` bigInteger, unique `(partner, day, code)` (`:19`). No timestamps, no currency, no reference to a file or a delivery. In SQLite: `"day" date not null`, the three measures and `campaign` are `integer`. | the migration; run: `schema.php` |
| F-07 | Starter test `tests/Feature/PartnerSummaryTest.php:13-27`: `RefreshDatabase`, inserts partner `legacy`, day `'2026-06-02'` (a string), code `OLD`, campaign 7, 4 / 1 / 1250, and expects `assertExactJson(['data' => [[campaign 7, 4, 1, 1250]]])`. | the file |
| F-08 | `assertExactJson` ignores the order of keys inside an element. It fails on a different order of elements, on a number sent as a string and on an extra key. | `vendor/laravel/framework/src/Illuminate/Testing/AssertableJsonString.php:96-108,332-344`; run: `assertexact.php` |
| F-09 | `php artisan test`: `Tests: 3 passed (4 assertions)` (Unit ExampleTest, Feature ExampleTest on `GET /`, PartnerSummaryTest). `Route::view('/', 'welcome')` (`routes/web.php:8`) exists for the stock ExampleTest. | run in the repository with `--do-not-cache-result` |
| F-10 | `php artisan migrate:status`: four migrations, all `Ran`; `2026_01_01_000000_create_partner_reports` is batch 2. | run in the repository |
| F-11 | Default connection `sqlite` (`config/database.php:20`, `.env:23`), file `database/database.sqlite` (`config/database.php:38`). Tests use `:memory:` (`phpunit.xml:26-27`) and `SESSION_DRIVER=array`. SQLite settings: `busy_timeout` null (effective 60000 ms), journal mode `delete`, `transaction_mode` `DEFERRED` (`config/database.php:41-44`). App timezone `UTC` (`config/app.php:68`). | the files; run: `schema.php` |
| F-12 | `.gitattributes:1` is `* text=auto eol=lf`: a file committed with CRLF comes back with LF. `.gitignore:3` `.env`, `:7` `.phpunit.result.cache`, `:21` `/vendor`; `database/.gitignore:1` `*.sqlite*`. `composer.lock` exists (313457 bytes) and is not ignored. | the files; run: scratch git repository with this `.gitattributes` |
| F-13 | `fixtures/initial.csv`: 178 bytes, 5 lines. `fixtures/replacement.csv`: 151 bytes, 4 lines. `fixtures/portal.csv`: 91 bytes, 3 lines. All three: ASCII only, no BOM, LF line endings, a final newline, no quotes, no spaces around fields. | `od -c`, `wc`, `file` |
| F-14 | Delivery header, both files: `Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)`. Portal header: `day,registrations,first_deposits,commission_zar`; portal days are ISO (`2026-06-02`). | `od -c` |
| F-15 | `initial.csv` rows: `02/06/2026,NB-A,10,2,123.45`; `02/06/2026,NB-B,5,1,50.00`; `02/06/2026,NB-OLD,3,1,20.00`; `03/06/2026,NB-A,4,0,0.00`. `replacement.csv` rows: `02/06/2026,NB-A,11,2,120.45`; `02/06/2026,NB-B,5,1,50.00`; `02/06/2026,NB-X,2,0,-0.75`. `portal.csv` rows: `2026-06-02,18,3,169.70`; `2026-06-03,4,0,0.00`. | the files |
| F-16 | `replacement.csv` has no row for 03/06/2026 and no `NB-OLD`. `NB-OLD` and `NB-X` are the only codes outside the mapping of R-21. `-0.75` is the only negative amount. | F-15 |
| F-17 | The fixtures, the starter migration, the starter test and `docs/00-task.md` have file mode 600; the other project files 644. | `stat -c %a` |
| F-18 | `README.md` is the stock Laravel readme (59 lines), `CHANGELOG.md` the skeleton's changelog (159 lines). `routes/console.php` holds only `inspire`. | the files |
| F-19 | Artisan exit codes, observed with throwaway commands in the scratch copy: a command that returns 1 exits 1; an uncaught exception exits 1 and prints a stack trace; a missing argument exits 1; an unknown command exits 1. `$this->error()` writes to stdout, stderr stays empty. Symfony defines `SUCCESS = 0`, `FAILURE = 1`, `INVALID = 2`. | run: probe commands; `vendor/symfony/console/Command/Command.php:38-40` |
| F-20 | `docs/worklog.md` says: setup 13:48-13:56 on 14.12 (Kyiv), `php artisan test` 3 passed, a baseline commit. I did not verify the commit: git was not touched. A `.git` directory exists. | `docs/worklog.md:9-10`; `ls -la` |

## 3. Ambiguities and assumptions

Evidence from numbers: run `readings.py` (Python, standard library, reads the three fixtures). Portal: 2026-06-02 = 18 / 3 / 169.70, 2026-06-03 = 4 / 0 / 0.00 (`fixtures/portal.csv`).

| ID | Question and readings | Choice and why | Evidence / what breaks if wrong |
|---|---|---|---|
| A-01 | R-18, R-19 "replaces those days". (a) every row of the partner for each day in the file is removed, then the file's rows are stored; other days stay. (b) rows are updated per (day, code), nothing is removed. (c) the file replaces everything the partner has. (d) rows are appended. | (a). | After both deliveries: (a) 18 / 3 / 169.70 and 4 / 0 / 0.00, equals the portal. (b) 21 / 4 / 189.70 on 2026-06-02: `NB-OLD` survives. (c) 2026-06-03 disappears. (d) violates the unique key (F-06). Only (a) matches. |
| A-02 | R-22 "visible as unassigned". (a) stored with its code and `campaign` NULL; the endpoint shows one element `"campaign":null` per day. (b) a sentinel campaign such as 0. (c) a new field in the response. (d) dropped from the dashboard, shown elsewhere. | (a). The starter column is already nullable (F-06) and the route already groups NULL (F-03). The command output also lists the unassigned codes, because the endpoint never shows `code`. | Without unknown codes 2026-06-02 is 16 / 3 / 170.45, not the portal's 18 / 3 / 169.70, so (d) is out (R-23). (c) breaks R-35 and F-08. (b) invents a campaign that does not exist. |
| A-03 | R-01: which value goes into `partner`. The text says "Northbank ZA" and "Northbank". The starter uses the lowercase word `legacy`. | `northbank-za`, a lowercase slug that keeps the country. Q-2. | A wrong key fails silently: the endpoint returns 200 `{"data":[]}` for an unknown or differently cased key (F-04). |
| A-04 | R-31 "repeat a delivery safely". (a) the result depends only on the file: running the same file again changes nothing; running an older file again puts its days back to the older figures. (b) the system remembers deliveries and refuses a file that would undo a later one. | (a) for the required work; (b) described as hardening. Nothing in a file or in the table says which delivery is later (F-06, F-14). Q-1. | (a) verified: E2, E4 change nothing. E6 shows the cost: `initial.csv` after `replacement.csv` gives 18 / 4 / 193.45 for 2026-06-02 against the portal's 18 / 3 / 169.70. The import cannot notice it; the portal comparison does. |
| A-05 | R-32 "malformed" is not defined; both fixtures are well formed. | Strict about content (V-1..V-8), tolerant of transport noise that carries no data (V-9, T1..T5). A rejected file costs a question to the partner; a guessed value silently changes money. | Too strict: a legitimate backfill file is rejected, visibly. Too lax: wrong totals, invisible until reconciliation. |
| A-06 | Two rows with the same day and code in one file. Sum, last wins, or reject. | Reject the file. A snapshot with two values for one key contradicts itself, and the unique key (F-06) cannot store both. | If the partner really splits a code over rows, such files fail visibly and the rule is revisited. |
| A-07 | A file with a header and no data rows, or zero bytes. No-op success or failure. | Failure. It would replace nothing, and it more likely signals a broken export. | No risk to data either way. |
| A-08 | R-24 "counts". | Whole numbers, zero or more, digits only. A negative, fractional or empty count is malformed. Zero is valid. `First Depositors` may exceed `Sign Ups`: the text sets no such rule. | `fixtures/initial.csv` has `4,0` on 03/06/2026 and the portal keeps that day. |
| A-09 | R-25 "signed ZAR with two decimal places". | Optional leading `-`, digits, `.`, exactly two digits. No `+`, no thousands separator, no currency sign, no exponent. `-0.00` is 0. Minor units = the digits without the point, with the sign. | `123.45` → 12345, `-0.75` → -75 (run: `pitfalls.php` P1). |
| A-10 | R-20 dates. (a) the day is a calendar label, stored unchanged as `YYYY-MM-DD`. (b) the day is an instant in the partner's time zone, converted to the app's zone. Also day-first against month-first. | (a), day first, exactly `DD/MM/YYYY`, a real calendar day. No time zone arithmetic anywhere. | Portal days `2026-06-02`, `2026-06-03` equal `02/06/2026`, `03/06/2026` read day-first. Month-first gives 2026-02-06. (b) moves midnight in Africa/Johannesburg to 2026-06-01 in UTC (run: `pitfalls.php` P2). |
| A-11 | R-03 "the last year of reports" against R-37 "proposed checks before enabling a year-long backfill". Is the backfill part of this delivery? | No. The exercise ships two days of data. The delivery is the command that can load any number of files one by one, plus the proposed checks. | If the company expected a batch tool, it is missing; R-37 asks only for checks. |
| A-12 | R-02 "before we enable it". The repository has no switch: the endpoint serves any partner key that has rows (F-02). | Enabling happens outside this repository, when the dashboard starts asking for the key. Our part is the proof. Raised in `SPEC.md`. | If a consumer lists partners by itself, the data is visible as soon as it is imported. |
| A-13 | R-21: how a tracking code is matched. | Exactly and case-sensitively. `NB-A` → 101, `NB-B` → 202, any other non-empty code → unassigned. An empty code or one with leading or trailing white space is malformed. | A code such as `nb-a` becomes unassigned: still counted, still visible. |
| A-14 | R-35 "preserve its response". | `routes/web.php` and the starter test stay byte for byte as they are. Existing partners get identical JSON. Northbank gets the same shape; the only new thing is `"campaign":null`. | Verified: the `legacy` response is identical before and after every import (E0..E7). Whether the dashboard can render a null campaign is outside the repository: raised in `SPEC.md`. |
| A-15 | The stored `campaign` is fixed at import time. What if Operations later assign `NB-X`? | Out of scope. Importing the same file again after the mapping changes re-maps its days. Raised in `SPEC.md`. | Until then history stays unassigned, and totals are unaffected. |
| A-16 | Is the mapping of R-21 complete for a year of history? | Unknown: two unknown codes appear in two days (F-16). The backfill checks must report every unassigned code. | More unassigned volume than Operations expect. |
| A-17 | Rows with zero values. | Kept as rows. | The portal lists 2026-06-03 with `4,0,0.00`. |
| A-18 | Currency. The table has no currency column (F-06). | Northbank is ZAR only. The exact header `Net Commission (ZAR)` (V-2) doubles as the currency check. | A file in another currency with the same header cannot be detected. |
| A-19 | A later file cannot say "this day now has no rows": a day that is absent is left alone (A-01). | Accepted as a limit of the partner contract. | A day the partner withdrew stays until someone removes it by hand. |
| A-20 | R-02, R-28, R-37: what "matches" means. | For every day in `portal.csv`: the sums of `registrations`, `first_deposits` and `commission_minor` over all elements of the endpoint response equal the portal row, with `commission_zar` compared exactly as minor units (169.70 = 16970). | The endpoint cannot list days, so days that exist only on our side are not found this way. |

## 4. Entities and data flow

- **Delivery file**: one CSV from Northbank (F-13..F-15). It lists rows of (reporting day, tracking code, registrations, first deposits, commission in ZAR) and is a complete snapshot of every reporting day it mentions.
- **Reporting day**: a calendar date in the partner's calendar. `DD/MM/YYYY` in the file, `YYYY-MM-DD` in the table, in the endpoint parameter and in the portal file.
- **Tracking code**: the partner's identifier of a traffic source (`NB-A`). Stored in `code`; part of the unique key.
- **Campaign**: our integer identifier. Derived from the tracking code at import (101, 202) or NULL for "unassigned".
- **Partner**: the string in `partner`; `legacy` exists in the starter test, Northbank gets A-03.
- **Report rows**: `partner_reports`, one row per (partner, day, code).
- **Dashboard endpoint**: `GET /reports/partners-summary?partner=&day=`; one element per campaign for one partner and one day.
- **Portal totals**: `fixtures/portal.csv`, the partner's own daily totals over all codes. It is independent of the delivery files and is the yardstick.

Flow: the operator runs the command with one file → the file is read whole and validated → on any problem the command reports it, fails and writes nothing → otherwise each row becomes (partner, day, code, campaign or NULL, counts, minor units) → in one all-or-nothing step every stored row of this partner for the days in the file is removed and the new rows are stored → the dashboard asks the unchanged endpoint for a partner and a day and gets the per-campaign sums, with unassigned codes merged under `"campaign":null` → Operations add up the elements per day and compare them with the portal row for that day.

## 5. Import rules and worked examples

### 5.1 Rules

- **I-1** One run takes one file and one partner (Northbank).
- **I-2** The whole file is validated before anything is written. All problems found are reported, each with its line number and column.
- **I-3** One problem anywhere makes the whole file malformed: failure, nothing written. No partial import of the good rows.
- **I-4** On success: for every reporting day present in the file, all stored rows of this partner for that day are removed and the file's rows for that day are stored. This is one all-or-nothing step: a failure in the middle (database error, crash) leaves the previous rows.
- **I-5** Days not in the file and rows of other partners are never touched.
- **I-6** The stored result for the file's days depends only on the file. Same file again: same rows (the `id` values change; the endpoint never shows them, F-02).
- **I-7** `campaign` is set from R-21, otherwise NULL. `code` is always stored as delivered.
- **I-8** An older file run after a newer one wins for its days (A-04). The command shows, per day, the totals before and after, so the operator sees the change.
- **I-9** Two runs for the same partner must not overlap (P-10).

### 5.2 What is validated

- **V-1** The file exists, is readable, and has a header and at least one data row (A-07).
- **V-2** The header is exactly the five names of F-14, in that order.
- **V-3** Every data row has exactly five fields.
- **V-4** `Report Date`: two digits, `/`, two digits, `/`, four digits, and a real calendar day.
- **V-5** `Tracking ID`: not empty, no leading or trailing white space (A-13).
- **V-6** `Sign Ups`, `First Depositors`: digits only, at most 2147483647 (the 32-bit `integer` of F-06).
- **V-7** `Net Commission (ZAR)`: the format of A-09, and the minor units must fit a signed 64-bit integer.
- **V-8** No two rows with the same day and code (A-06).
- **V-9** Tolerated, because it carries no data: CRLF line endings, a UTF-8 BOM, a missing final newline, empty lines, any order of rows.
- **V-10** Not validated: counts against each other, the age of the dates, whether the codes are known.

### 5.3 The JSON strings of the examples

Exact bodies returned by the unchanged endpoint, copied from the run of `simulate.php` (reference script for I-1..I-8, partner key `northbank-za`, scratch database, real HTTP):

- **J-EMPTY** `{"data":[]}`
- **J-02-INITIAL** `{"data":[{"campaign":null,"registrations":3,"first_deposits":1,"commission_minor":2000},{"campaign":101,"registrations":10,"first_deposits":2,"commission_minor":12345},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`
- **J-02-CORRECTED** `{"data":[{"campaign":null,"registrations":2,"first_deposits":0,"commission_minor":-75},{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`
- **J-03** `{"data":[{"campaign":101,"registrations":4,"first_deposits":0,"commission_minor":0}]}`
- **J-LEGACY** `{"data":[{"campaign":7,"registrations":4,"first_deposits":1,"commission_minor":1250}]}` for `partner=legacy&day=2026-06-02`, the row of the starter test.

### 5.4 Worked examples

The steps run in this order on one database that starts with the `legacy` row only. Totals are registrations / first deposits / commission in ZAR (minor units). Portal: 2026-06-02 = 18 / 3 / 169.70, 2026-06-03 = 4 / 0 / 0.00.

| ID | Step | Result | `day=2026-06-02` | Total against portal | `day=2026-06-03` | Total against portal |
|---|---|---|---|---|---|---|
| E0 | nothing imported | | J-EMPTY | 0 / 0 / 0.00, differs | J-EMPTY | 0 / 0 / 0.00, differs |
| E1 | first delivery: `fixtures/initial.csv` | success, 4 rows | J-02-INITIAL | 18 / 4 / 193.45 (19345), differs | J-03 | 4 / 0 / 0.00 (0), match |
| E2 | replay of `initial.csv` | success, 4 rows | J-02-INITIAL | as E1 | J-03 | match |
| E3 | correction: `fixtures/replacement.csv` | success, 3 rows | J-02-CORRECTED | 18 / 3 / 169.70 (16970), match | J-03 | match |
| E4 | replay of `replacement.csv` | success, 3 rows | J-02-CORRECTED | match | J-03 | match |
| E5 | failed import: `broken.csv` (below) | failure, line 4, nothing written | J-02-CORRECTED | match | J-03 | match |
| E6 | out-of-order replay: `initial.csv` | success, 4 rows | J-02-INITIAL | 18 / 4 / 193.45, differs | J-03 | match |
| E7 | `replacement.csv` once more | success, 3 rows | J-02-CORRECTED | match | J-03 | match |

After every step E0..E7 the `legacy` request returned J-LEGACY.

`broken.csv` (E5) has two valid rows that would change both days, then a bad amount:

```
Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)
02/06/2026,NB-A,99,9,999.99
03/06/2026,NB-A,7,7,7.00
03/06/2026,NB-B,1,0,12.3
```

Stored rows after E3, E4, E5 and E7 (day, code, campaign, registrations, first deposits, minor units): `2026-06-02 NB-A 101 11 2 12045`; `2026-06-02 NB-B 202 5 1 5000`; `2026-06-02 NB-X NULL 2 0 -75`; `2026-06-03 NB-A 101 4 0 0`. After E1, E2 and E6 the 2026-06-02 rows are `NB-A 101 10 2 12345`; `NB-B 202 5 1 5000`; `NB-OLD NULL 3 1 2000`.

Deliveries in the wrong order from an empty table (run: `simulate2.php`): **E8** `replacement.csv` first → 2026-06-02 J-02-CORRECTED, 2026-06-03 J-EMPTY (0 / 0 / 0.00 against the portal's 4 / 0 / 0.00). **E9** then `initial.csv` → J-02-INITIAL and J-03: 2026-06-02 differs from the portal.

### 5.5 File variants checked against the rules

Run: `simulate2.php`, each variant applied to the corrected state (after E3).

- **Rejected, table unchanged in all 24 cases:** M01 missing file; M02 zero bytes; M03 header only; M04 a header cell renamed; M05 header columns reordered; M06 no header; M07 four fields; M08 six fields; M09 `31/02/2026`; M10 `2026-06-02`; M11 `2/6/2026`; M12 `Sign Ups` `-1`; M13 `3.0`; M14 empty `First Depositors`; M15 `Sign Ups` `99999999999`; M16 amount `12.3`; M17 `"1,234.56"`; M18 `R12.30`; M19 `12.345`; M20 `+1.00`; M21 empty `Tracking ID`; M22 the same day and code twice; M23 `broken.csv`; M24 `replacement.csv` with its last 3 bytes cut off.
- **Accepted, same stored rows as E3:** T1 CRLF; T2 UTF-8 BOM; T3 no final newline; T4 two empty lines at the end; T5 rows in another order.
- **Accepted and wrong, T6:** `replacement.csv` cut exactly at a line end (the `NB-X` row lost) is a valid file. Result for 2026-06-02: `{"data":[{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`, 16 / 3 / 170.45 against the portal's 18 / 3 / 169.70. The file format has no row count or trailer, so only the portal comparison catches it.

## 6. Contracts

### 6.1 Command signature: options

- **S-1** A Northbank-specific command with one argument, the file path. Matches "import one Northbank file" (R-30). The partner cannot be mistyped. Another partner means another command.
- **S-2** A general command with a partner argument and a file argument; only Northbank is accepted today. Leaves room for more partners (section 7) at the price of one more thing to get wrong.
- **S-3** Either of the above plus a dry-run option: validate, print what would change, write nothing. It serves R-37 directly (checks before the backfill).

The names and the choice belong to the planner and the architect. My preference: S-1 with the dry-run option.

### 6.2 Exit codes and output

- Exit 0: the file was valid and its days now equal the file, including the case where nothing differed.
- Exit non-zero: missing or unreadable file, malformed file, or a failed write. In every such case nothing changed.
- Option: one failure code for all (1), or a separate code for "file rejected by validation". Code 1 alone is ambiguous: a usage error and a crash also exit 1 (F-19). R-32 asks only for "a failure".
- Output on success: partner key, file, number of rows, and per reporting day the totals before → after (registrations, first deposits, commission in ZAR), then the unassigned codes with their days.
- Output on failure: every problem with line number, column and the offending value, and the sentence that nothing was changed.
- An operational note for whoever documents it: `error()` output goes to stdout (F-19).

### 6.3 Endpoint: what must not change

URL and method; the two required parameters and their validation (F-02, F-04); status 200 with `{"data":[...]}`; an empty list when there are no rows; one element per campaign with exactly the keys `campaign`, `registrations`, `first_deposits`, `commission_minor`; integer JSON numbers; ascending order by campaign. The simplest proof is that `routes/web.php` and `tests/Feature/PartnerSummaryTest.php` are unchanged and the starter test still passes.

### 6.4 How an unassigned campaign appears to existing consumers

- A consumer that asks for an existing partner sees no difference (J-LEGACY in E0..E7).
- A consumer that asks for Northbank gets at most one extra element per day, `"campaign":null`, first in the list (F-03), holding the sums of all unknown codes of that day. The codes themselves are not in the response.
- A consumer that assumes `campaign` is always an integer meets null for the first time. The column was nullable before this change (F-06), but the starter test never exercises it (F-07).

## 7. Growth points

- **Year-long backfill (R-03, R-37).** About 365 reporting days. Unknown: how many files, how many days per file, whether corrections are mixed in, and in which order they were delivered; the order decides the result (E6, E9). `portal.csv` covers two days, so a year needs a year of portal totals. Checks worth proposing: validate every file without writing first; run on a copy before the real table; fix and record the delivery order; reconcile every day against the portal on all three figures; list every unassigned code and get it confirmed (A-16); look for calendar days with no rows; keep a copy of the table to return to.
- **More partners.** Northbank-specific today: the header names, the date format, the code mapping, the currency, the partner key. The table already separates partners by `partner` but has no currency (A-18).
- **Checks Operations will need.** The portal comparison as a repeatable command with a pass or fail result; the before → after totals of each import; a record of which file was loaded when and by whom (the table has no place for it, F-06), which is also what a guard against stale files would need (A-04).
- **Optional extension (R-39..R-41).** The Python check compares the endpoint JSON with `portal.csv` per day (A-20) and must exit non-zero on a mismatch; it needs the app running and the partner key. Python 3.13.18 is present here. The bottleneck sketch starts from what the endpoint does today: one grouped sum per request over rows selected by partner and day, which the unique index (F-06) covers by its first two columns, plus a session write per request (F-05). Measure first; nothing here suggests a need for ClickHouse or a Rust worker at a year of daily rows.

## 8. Pitfalls

Each was run in `pitfalls.php` on the scratch database unless marked otherwise.

- **P-1 Money through floats.** `(int)(x*100)` gives 114 for `1.15`, 56 for `0.57`, 1998 for `19.99`, 819 for `8.20`. Every amount in the fixtures survives it (12345, 5000, 2000, 0, 12045, -75), so the fixtures alone cannot catch this bug. Rounding fixes small values but not large ones: `90071992547409.93` becomes ...994 instead of ...993.
- **P-2 The sign of amounts between -1 and 0.** Splitting at the point and computing whole × 100 + cents turns `-0.75` into +75 and `-1.75` into -25. `fixtures/replacement.csv` contains exactly `-0.75`.
- **P-3 Lenient conversions.** `(float)'1,234.56'` is 1; `(int)'12abc'` is 12; `(int)'3.9'` is 3; `(int)''` is 0; `(int)'99999999999999999999'` is 9223372036854775807. `is_numeric` accepts `"123.45\r"`, `" 123.45"`, `"1e3"`, `".5"`, `"12.3"`, `"+1.00"`. Validation must look at the text, not at the converted number.
- **P-4 Dates.** `strtotime('02/06/2026')` and `Carbon::parse` read month first: 2026-02-06. `createFromFormat('d/m/Y')` turns `31/02/2026` into 2026-03-03 with only a warning, accepts `2/6/2026`, and reads `02/06/26` as year 0026. Both fixture days are valid in either order, so a month-first bug raises no error; it shows only as wrong or empty days.
- **P-5 A date object in the `day` column.** Bound as a date object, the value is stored on SQLite as `2026-06-02 00:00:00`. The endpoint's `day = '2026-06-02'` then matches 0 rows, and the unique key accepts a second row for the "same" day. Store the plain `YYYY-MM-DD` string, as the starter test does (F-07).
- **P-6 SQLite does not enforce column types.** `'abc'` was stored in `registrations`, `3.7` in `first_deposits`, `-5` in the unsigned `campaign`; `SUM` then returned 0 and 3.7. No database error will catch a malformed number.
- **P-7 The unique key (F-06).** Update-or-insert by this key keeps codes that vanished from a later file (`NB-OLD`: 21 / 4 / 189.70, A-01). Storing new rows before removing the old ones violates it. Duplicate rows in a file violate it (`UniqueConstraintViolationException`). On SQLite `T`, `t` and `T ` (trailing space) are three different codes.
- **P-8 Partial writes.** Without an enclosing transaction a failure on the second insert left the day half-replaced (registrations 99 where 10 stood before). Inside a transaction the old row was kept, also when nested in an outer transaction as under `RefreshDatabase`.
- **P-9 Line endings and encoding.** A BOM makes the first header cell differ from `Report Date` (bytes `efbbbf`). Splitting on `\n` leaves `"120.45\r"` in the last field of a CRLF file. `fgetcsv` returns `[null]` for an empty line. A quoted field with a comma is one field for a CSV parser and two for a split on commas. A CRLF test fixture committed to git comes back as LF (F-12): build such input inside the test.
- **P-10 Concurrent runs** (run: `conc.php`, two processes on one SQLite file). When each run starts its transaction with a write, the second waits and both commit; the last one wins and the day is whole. When each run reads first, the second fails at once with `database is locked`. Not verified on other databases: there two overlapping runs could interleave.
- **P-11 The empty and the truncated file.** Zero bytes and header-only must fail (A-07). A file cut at a line end is valid and silently loses rows (T6).
- **P-12 SQLite against other databases, not verified here (no MySQL or PostgreSQL server).** From general knowledge: `SUM` over integers can come back as a decimal string, which `assertExactJson` would reject (F-08); PostgreSQL sorts NULL last in ascending order; some MySQL collations compare codes without case and ignore trailing spaces; a real `DATE` column would hide P-5.
- **P-13 What a test can pass on by accident.**
  - Registrations on 2026-06-02 total 18 before the correction (10 + 5 + 3) and 18 after it (11 + 5 + 2). An assertion on registrations alone cannot tell E1 from E3; first deposits (4 against 3) and commission (19345 against 16970) can.
  - A failed-import test whose bad row comes first passes even without atomicity. Put valid, different rows before the bad one, for more than one day (`broken.csv`).
  - A failed-import test on an empty table proves nothing about "previous report intact".
  - A replay test passes under update-or-insert too; only the correction (the vanished `NB-OLD`, the untouched 2026-06-03) tells the readings of A-01 apart.
  - A command run in a test without an assertion on its exit code passes even when the command fails; an uncaught exception shows as a test error, not as exit code 1 (run: `ProbeTest`).
  - Expected numbers computed by the code under test prove nothing: take them from F-15 and section 5.
  - The fixtures have one unknown code per day; the merge of several under one `"campaign":null` (F-03) and its position in the list are otherwise untested.
  - Asserting only the command output or the table, and not the endpoint, misses R-36 ("what the dashboard sees").
- **P-14 Submission hygiene.** `.env`, `vendor/` and the SQLite file are already ignored (F-12). File modes 600 (F-17) and the stock `README.md` and `CHANGELOG.md` (F-18) travel with a ZIP.
- **P-15 Order of work.** R-29a says "before coding": `SPEC.md` has to exist in the history before the first line of the command.

## 9. Questions for the candidate

There is no blocking question: every open point has a workable assumption above.

- **Q-1 (not blocking). Stale replay.** If an operator runs an older file after a newer one, the older figures come back for its days (E6). Accept this as documented behaviour, or spend part of the three hours on a guard that remembers deliveries and refuses such a file? *Recommendation:* accept it for the required work; show before → after totals in the command output; name the guard in the handover as a condition for the backfill; put the question to the company in `SPEC.md`.
- **Q-2 (not blocking). Partner key.** Which string does the dashboard use for this partner? *Recommendation:* `northbank-za`, and ask the company in `SPEC.md`, because a wrong key returns empty data without an error (F-04).
- **Q-3 (not blocking). Form of the submission.** Git repository or ZIP, and do `docs/`, `.claude/` and the worklog go with it? *Recommendation:* send them; R-16 allows AI tools and R-17 asks for decisions to be explained. Replace the stock `README.md` in any case.
- **Q-4 (not blocking). Optional extension.** The Python reconciliation check, the bottleneck sketch, or none? *Recommendation:* the Python check, only if time remains; it is the same proof Operations ask for in R-02 and R-37.
- **Q-5 (not blocking). The clock.** R-14 counts "three hours after setup", and `SPEC.md` is part of the required work. By `docs/worklog.md` setup and preparation ended at 13:57 on 14.12. Do the three hours run from there, across all stages? *Recommendation:* yes, and record in the handover what was left unfinished (R-15).

## 10. Self-check

Verified by running (PHP 8.3.6, SQLite 3.45.1; scripts in `/tmp/reyo-analyst`, outside the repository and temporary):

- In the repository, read-only: `php artisan test --do-not-cache-result` (3 passed), `php artisan migrate:status`, `php artisan route:list`, `php artisan about`.
- On a scratch copy of the project with its own database: the HTTP probes of the endpoint (`php artisan serve` and curl); `schema.php`; `simulate.php` (E0..E7); `simulate2.php` (E8, E9, M01..M24, T1..T6); `pitfalls.php` (P-1..P-9); `conc.php` (P-10); `assertexact.php` (F-08); throwaway commands and `ProbeTest` (F-19, P-13).
- `readings.py`: the four readings of A-01, the totals without unknown codes, and the out-of-order sequences, computed from the fixtures alone.
- A scratch git repository for F-12.
- The repository was unchanged afterwards: sha256 of all 77 files outside `vendor/` and `.git/` compared before and after.

Not verified, and why:

- The worked examples come from a reference script that follows rules I-1..I-8, not from the future command. They fix the expected numbers; they do not prove any implementation.
- Behaviour on MySQL or PostgreSQL (P-10, P-12): no server here.
- PHP 8.2, 8.4 and later: only 8.3.6 is installed. PHP 8.4 deprecates calling the CSV functions without an explicit escape argument; I know this from the PHP documentation, not from a run.
- The baseline commit and git state (F-20): git was not touched. `php artisan test` exactly as written was run only in the scratch copy; in the repository I added `--do-not-cache-result` so that no file changed.
- What the dashboard does with `"campaign":null`, which partner key it uses and what "enable" means: outside the repository (A-03, A-12, A-14).
- Behaviour with large files: nothing larger than five lines exists.
