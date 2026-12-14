# 01. Analysis: Northbank ZA in Partners Summary

Stage 1. Source of the requirements: `docs/00-task.md` only. Source of the candidate's decisions: `docs/01-grilling.md` only. Paths are relative to the repository root.
Identifiers: R requirement, F fact, A assumption, D decision of the candidate, I import rule, V validation rule, L delivery log rule, E and W worked examples, M/T file variant, P pitfall.
"run: X" means the output of script X that I ran (list in section 10). Nothing in the repository was changed except this file and `SPEC.md`.

## 0. Changed after the grilling

The candidate's six answers are in `docs/01-grilling.md`. Three differ from what I recommended: the delivery log is built now (D-2, D-3); the optional extension is the sketch, not the Python check (D-4); and the three hours count the candidate's active time only, not the clock across all stages (D-1). The decisions themselves are listed in section 9.

| Where | What changed |
|---|---|
| Section 1 | Status of R-14, R-16, R-19, R-27, R-29a, R-31, R-33, R-34, R-38..R-41, R-43. |
| Section 3 | A-04 reversed by D-2 and D-3. New A-21..A-31: the ambiguities the delivery log opens. |
| Section 4 | New entities "delivery" and "delivery log"; the flow now passes through the log. |
| Section 5.1 | I-6 and I-9 extended; I-8 replaced (it said "an older file wins"). |
| Section 5.4 | E6 and E7 replaced: the older file is now refused, or accepted with the override. E0..E5 re-run with the log, same results. |
| Section 5.5 | Variants re-run with the log. T6 is now also a log case (W9). |
| Sections 5.6, 5.7 | New: the rules of the delivery log (L-1..L-12) and worked sequences W1..W11. |
| Section 6 | The override option; "refused" as an outcome of its own; output for acceptance, replay and refusal. |
| Section 7 | The log is no longer a growth point; what it still lacks is. The optional extension is the sketch, with the facts it rests on. |
| Section 8 | P-10, P-13, P-14 extended; P-16 new. |
| Section 9 | Questions replaced by the decisions D-1..D-6. One question (the partner key) was not put to the candidate and stays as A-03. |
| Section 10 | The new reference run `simulate3.php`; what is not verified about the log. |

Not affected: section 2, A-01, A-02 and A-05..A-20 (A-03 only lost its reference to a question), sections 5.2, 5.3, 6.3, 6.4, P-1..P-9, P-11, P-12, P-15.

## 1. Requirements, verbatim

Status: **now** = can be closed from the text and the repository; **A-n** = closed by that assumption; **D-n** = decided by the candidate (section 9); **after R-n** = depends on it; **context** = nothing to build.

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
| R-14 | Timebox the required work to three hours after setup. | D-1 |
| R-15 | Record unfinished work and how you would verify it. | after R-30..R-37 |
| R-16 | Use your usual tools, including AI. | context; D-6 |
| R-17 | Be ready to demonstrate your changes and explain your decisions. | context (the demonstration) |
| R-18 | Each CSV is a complete snapshot for Northbank for every reporting day present in that file. | A-01 |
| R-19 | A later file replaces those days for that partner. | A-01, A-04, A-22 |
| R-20 | Input dates are DD/MM/YYYY in the partner’s local reporting calendar. | A-10 |
| R-21 | NB-A maps to campaign 101 and NB-B to 202. | now; A-13, A-16 |
| R-22 | Keep unknown tracking codes visible as unassigned. | A-02 |
| R-23 | The portal includes them. | now (A-02 evidence) |
| R-24 | Registrations and first deposits are counts. | A-08 |
| R-25 | Commission is signed ZAR with two decimal places. | A-09 |
| R-26 | The dashboard contract expresses it as integer minor units. | now (F-06, F-07) |
| R-27 | fixtures/initial.csv and fixtures/replacement.csv are delivered in that order. | now; A-22 |
| R-28 | fixtures/portal.csv is the independent daily total after both deliveries. | now; A-20 |
| R-29a | 1. Before coding, write a short SPEC.md with the affected data flow, your acceptance checks and any open business question. | final in `SPEC.md` |
| R-29b | Give a provisional recommendation where needed. | in `SPEC.md` |
| R-30 | 2. Implement a Laravel Artisan command to import one Northbank file. | after A-01..A-13; section 6 |
| R-31 | An operator must be able to repeat a delivery safely. | D-2, D-3; A-04, A-21..A-31; section 5.6 |
| R-32 | A malformed file must return a failure and leave the previous report intact. | A-05..A-09 |
| R-33 | Choose the command signature and document it. | section 6.1, with the override option; after R-30 |
| R-34 | 3. Demonstrate the result through the existing GET /reports/partners-summary endpoint. | now: the route needs no change (sections 5.4, 5.7) |
| R-35 | Preserve its response for existing consumers. | A-14 |
| R-36 | Add Laravel feature tests covering the import and what the dashboard sees after a correction, replay and failed import. | after R-30; section 8 |
| R-37 | 4. Give Operations a short handover with runnable commands, a comparison of the final daily totals against the portal and your proposed checks before enabling a year-long backfill. | after R-30, R-34; section 7 |
| R-38 | Submit the app source and Composer lockfile, excluding vendor/, .env and local database files. | now (F-12); D-6 |
| R-39 | If time remains, pick one small addition. | D-4: the sketch of R-41 |
| R-40 | For example, write an independent Python reconciliation check that compares Laravel’s JSON with the portal CSV and exits unsuccessfully on a mismatch. | not chosen (D-4) |
| R-41 | Or sketch how you would measure a reporting bottleneck and decide whether ClickHouse or a Rust worker would help. | chosen (D-4, D-5); section 7 |
| R-42 | The full core score is available with Laravel alone. | context (the only statement about scoring) |
| R-43 | Stop at three hours even if you skip the extension. | D-1 |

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
| A-03 | R-01: which value goes into `partner`. The text says "Northbank ZA" and "Northbank". The starter uses the lowercase word `legacy`. | `northbank-za`, a lowercase slug that keeps the country. Not put to the candidate; asked of the company in `SPEC.md`. | A wrong key fails silently: the endpoint returns 200 `{"data":[]}` for an unknown or differently cased key (F-04). |
| A-04 | R-31 "repeat a delivery safely". (a) the result depends only on the file: the same file again changes nothing; an older file run again puts its days back to the older figures. (b) the system remembers deliveries and refuses a file that would undo a later one. | (b), decided by the candidate (D-2), with an explicit override (D-3). My recommendation was (a). The rules are L-1..L-12. | Under (a) `initial.csv` after `replacement.csv` gave 18 / 4 / 193.45 for 2026-06-02 against the portal's 18 / 3 / 169.70 (run: `simulate.php`). Under (b) the same run is refused and the day stays 18 / 3 / 169.70 (W1). |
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
| A-21 | How the log recognises a file. (a) by its bytes. (b) by its whole content. (c) by the figures it carries for each reporting day. | (c). The unit of the partner contract is the reporting day (R-18, R-19). File name and a digest of the bytes are kept for audit only. | (a) lets an old file through once it is re-saved: W6 (CRLF, BOM, rows reversed) is refused under (c). (b) does not recognise a part of an old file (W7, W8). |
| A-22 | What "later" means (R-19). (a) the order in which the partner sent the files. (b) the order in which this system accepted them. | (b). A file carries no date or number (F-14), so (a) is unknowable. R-27 gives the order for the fixtures only. | First deliveries imported in the wrong order are accepted, and the log then defends the wrong figures (W5). The backfill needs its order fixed by people. |
| A-23 | When is a day of a file "superseded". (a) any later delivery contained that day. (b) a later delivery replaced that day's figures with different ones. | (b). | Under (a) a later file that restates a day unchanged would make a harmless replay fail: in W10 `replacement.csv` after `cumulative.csv` is a replay under (b). |
| A-24 | A file superseded for some of its days and not for others. (a) refuse the whole file. (b) apply the other days. | (a), the same all-or-nothing as I-3. | W1: 2026-06-03 unchanged, 2026-06-02 superseded, nothing applied. W8: the new day 2026-06-04 is not stored. With (b) one file would be half in the report. |
| A-25 | A replay: every day of the file equals the current figures. (a) success, no new entry in the log. (b) a new delivery each time. (c) a failure as a duplicate. | (a). "Repeat safely" (R-31) then means that nothing at all changes. | W3, W7, T1..T5: rows and log identical before and after. The cost: the log does not show that a replay happened. |
| A-26 | Are failed and refused runs written to the log? | No. The log lists accepted deliveries only. A failed or refused run leaves rows and log as they were (R-32); it is visible in the command output. | No trail of attempts. Named in section 7. |
| A-27 | What the override does and records. | The whole file becomes a new delivery, marked as an override; each day records the delivery whose figures it displaced. Where no day is superseded the option has no effect and leaves no mark. A malformed file fails with or without it. | W2, W11; 48 malformed runs (section 5.5). |
| A-28 | Who used the override. Nothing in the repository identifies an operator (F-02, F-18); the command runs for whoever can run Artisan. | Not recorded as a person. Who may use it, and whether a name or reason must be given, is asked of the company in `SPEC.md`. | An override cannot be traced to a person from the log alone. |
| A-29 | The log and a later change of the code mapping (A-15). | The fingerprint of a day ignores `campaign`. Importing a current file again after the mapping changes is a replay that re-maps its rows (I-6); a superseded file stays refused. Not run: the reference has a fixed mapping. | If the fingerprint included the campaign, an old file would look new after a mapping change and would pass the guard. |
| A-30 | Rows changed outside the command (by hand, A-19), or Northbank rows that exist before the first delivery. | Out of scope. Only the command writes this partner's rows; none exist before the first delivery. | Such a change is not noticed by the import. A check of rows against the log is named in section 7. |
| A-31 | Scope of the log. | One log, keyed by partner. Partners without deliveries, such as `legacy`, have no entries and are not touched. | J-LEGACY in every step of every sequence. |

## 4. Entities and data flow

- **Delivery file**: one CSV from Northbank (F-13..F-15). It lists rows of (reporting day, tracking code, registrations, first deposits, commission in ZAR) and is a complete snapshot of every reporting day it mentions.
- **Reporting day**: a calendar date in the partner's calendar. `DD/MM/YYYY` in the file, `YYYY-MM-DD` in the table, in the endpoint parameter and in the portal file.
- **Tracking code**: the partner's identifier of a traffic source (`NB-A`). Stored in `code`; part of the unique key.
- **Campaign**: our integer identifier. Derived from the tracking code at import (101, 202) or NULL for "unassigned".
- **Partner**: the string in `partner`; `legacy` exists in the starter test, Northbank gets A-03.
- **Report rows**: `partner_reports`, one row per (partner, day, code).
- **Dashboard endpoint**: `GET /reports/partners-summary?partner=&day=`; one element per campaign for one partner and one day.
- **Portal totals**: `fixtures/portal.csv`, the partner's own daily totals over all codes. It is independent of the delivery files and is the yardstick.
- **Delivery**: one file that the command accepted. It has a number; a higher number is a later delivery (L-1).
- **Delivery log**: the ordered list of deliveries, with the figures each one carried per reporting day in the form of a fingerprint (L-2, L-3). It answers one question per day: whose figures are current.

Flow: the operator runs the command with one file → the file is read whole and validated → on any problem the command reports it, fails and changes nothing → otherwise each row becomes (partner, day, code, campaign or NULL, counts, minor units) → each day of the file is compared with the delivery log: new, unchanged, a correction, or superseded → if any day is superseded and the override was not given, the command refuses the file and changes nothing → otherwise, in one all-or-nothing step, every stored row of this partner for the days in the file is replaced and the delivery is written to the log (a pure replay writes no log entry) → the dashboard asks the unchanged endpoint for a partner and a day and gets the per-campaign sums, with unassigned codes merged under `"campaign":null` → Operations add up the elements per day and compare them with the portal row for that day.

## 5. Import rules and worked examples

### 5.1 Rules

- **I-1** One run takes one file and one partner (Northbank).
- **I-2** The whole file is validated before anything is written. All problems found are reported, each with its line number and column.
- **I-3** One problem anywhere makes the whole file malformed: failure, nothing written. No partial import of the good rows.
- **I-4** On success: for every reporting day present in the file, all stored rows of this partner for that day are removed and the file's rows for that day are stored. This is one all-or-nothing step: a failure in the middle (database error, crash) leaves the previous rows.
- **I-5** Days not in the file and rows of other partners are never touched.
- **I-6** After a successful run the stored rows for the file's days equal the file, also when the run was a replay (L-8). Same file again: same rows (the `id` values may change; the endpoint never shows them, F-02).
- **I-7** `campaign` is set from R-21, otherwise NULL. `code` is always stored as delivered.
- **I-8** Whether a valid file may be applied is decided by the delivery log (L-5, L-6). An older file run after a newer one is refused unless the override is given. The command shows, per day, the totals before and after.
- **I-9** Two runs for the same partner must not overlap (P-10). The check against the log and the write belong to the same run: no other run may come between them.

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

The steps run in this order on one database that starts with the `legacy` row only (run: `simulate.php` for E0..E5 without the log; `simulate3.php` for E0..E7 with the log, with the same results for E0..E5). Totals are registrations / first deposits / commission in ZAR (minor units). Portal: 2026-06-02 = 18 / 3 / 169.70, 2026-06-03 = 4 / 0 / 0.00.

| ID | Step | Result | `day=2026-06-02` | Total against portal | `day=2026-06-03` | Total against portal |
|---|---|---|---|---|---|---|
| E0 | nothing imported | | J-EMPTY | 0 / 0 / 0.00, differs | J-EMPTY | 0 / 0 / 0.00, differs |
| E1 | first delivery: `fixtures/initial.csv` | success, 4 rows | J-02-INITIAL | 18 / 4 / 193.45 (19345), differs | J-03 | 4 / 0 / 0.00 (0), match |
| E2 | replay of `initial.csv` | success, 4 rows | J-02-INITIAL | as E1 | J-03 | match |
| E3 | correction: `fixtures/replacement.csv` | success, 3 rows | J-02-CORRECTED | 18 / 3 / 169.70 (16970), match | J-03 | match |
| E4 | replay of `replacement.csv` | success, 3 rows | J-02-CORRECTED | match | J-03 | match |
| E5 | failed import: `broken.csv` (below) | failure, line 4, nothing written | J-02-CORRECTED | match | J-03 | match |
| E6 | out-of-order replay: `initial.csv` | refused: 2026-06-02 superseded by delivery 2; nothing changed | J-02-CORRECTED | match | J-03 | match |
| E7 | `initial.csv` with the override | accepted as delivery 3, marked as override | J-02-INITIAL | 18 / 4 / 193.45, differs | J-03 | match |

After every step E0..E7 the `legacy` request returned J-LEGACY.

`broken.csv` (E5) has two valid rows that would change both days, then a bad amount:

```
Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)
02/06/2026,NB-A,99,9,999.99
03/06/2026,NB-A,7,7,7.00
03/06/2026,NB-B,1,0,12.3
```

Stored rows after E3, E4, E5 and E6 (day, code, campaign, registrations, first deposits, minor units): `2026-06-02 NB-A 101 11 2 12045`; `2026-06-02 NB-B 202 5 1 5000`; `2026-06-02 NB-X NULL 2 0 -75`; `2026-06-03 NB-A 101 4 0 0`. After E1, E2 and E7 the 2026-06-02 rows are `NB-A 101 10 2 12345`; `NB-B 202 5 1 5000`; `NB-OLD NULL 3 1 2000`.

Deliveries in the wrong order from an empty table (run: `simulate2.php`): **E8** `replacement.csv` first → 2026-06-02 J-02-CORRECTED, 2026-06-03 J-EMPTY (0 / 0 / 0.00 against the portal's 4 / 0 / 0.00). **E9** then `initial.csv` → J-02-INITIAL and J-03: 2026-06-02 differs from the portal. The delivery log does not prevent this (W5, A-22).

### 5.5 File variants checked against the rules

Run: `simulate2.php`, each variant applied to the corrected state (after E3).

- **Rejected, table unchanged in all 24 cases:** M01 missing file; M02 zero bytes; M03 header only; M04 a header cell renamed; M05 header columns reordered; M06 no header; M07 four fields; M08 six fields; M09 `31/02/2026`; M10 `2026-06-02`; M11 `2/6/2026`; M12 `Sign Ups` `-1`; M13 `3.0`; M14 empty `First Depositors`; M15 `Sign Ups` `99999999999`; M16 amount `12.3`; M17 `"1,234.56"`; M18 `R12.30`; M19 `12.345`; M20 `+1.00`; M21 empty `Tracking ID`; M22 the same day and code twice; M23 `broken.csv`; M24 `replacement.csv` with its last 3 bytes cut off.
- **Accepted, same stored rows as E3:** T1 CRLF; T2 UTF-8 BOM; T3 no final newline; T4 two empty lines at the end; T5 rows in another order.
- **Accepted and wrong, T6:** `replacement.csv` cut exactly at a line end (the `NB-X` row lost) is a valid file. Result for 2026-06-02: `{"data":[{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`, 16 / 3 / 170.45 against the portal's 18 / 3 / 169.70. The file format has no row count or trailer, so only the portal comparison catches it.
- **With the delivery log** (run: `simulate3.php`, same starting state): M01..M24, each without and with the override, 48 runs: all fail, rows and log unchanged. T1..T5 are replays: success, rows and log unchanged. T6 is accepted as a new delivery (W9).

### 5.6 Delivery log: rules

- **L-1 Delivery.** A delivery is one file that the command accepted for one partner. It gets the next number in the log. "Later" means a higher number: the order of acceptance by this system (A-22). The time is recorded too, but the order is by number.
- **L-2 What the log keeps for a delivery.** Number, partner, time of acceptance, the file name as given and a digest of its bytes (both for audit only), whether the override was used, and for each reporting day of the file: the day, the fingerprint of the day's figures and, if the day had figures before, the number of the delivery they came from.
- **L-3 Fingerprint of a day.** It is computed from the partner's figures for that day in the file: the set of (tracking code, registrations, first deposits, commission in minor units). It does not depend on bytes, line endings, the order of rows, the file name or the campaign mapping (A-21, A-29).
- **L-4 Current figures.** For a partner and a day: the figures of the latest delivery that contains that day.
- **L-5 State of each day of a valid incoming file.**
  - *new*: the log has no delivery for this day.
  - *unchanged*: the file's figures equal the current figures.
  - *superseded*: the file's figures differ from the current ones and are the figures of an earlier delivery for this day. They were delivered before and later replaced (A-23).
  - *correction*: the file's figures differ from the current ones and were never delivered for this day.
- **L-6 Decision.** Validation (V-1..V-8) comes first: a malformed file fails before the log is consulted, with or without the override. Then:
  - any day superseded, no override → **refused**: a failure, nothing changes. The output names each superseded day and the delivery that holds its current figures (A-24).
  - no day superseded, at least one day new or a correction → **accepted** as a new delivery.
  - every day unchanged → **replay**.
- **L-7 Accepted.** In one all-or-nothing step the rows of all days of the file are replaced (I-4) and the delivery is written to the log with all its days, the unchanged ones included.
- **L-8 Replay.** Success. The stored rows for the file's days equal the file afterwards (I-6). The log gets no entry (A-25).
- **L-9 Override.** With the explicit option, a file with superseded days is accepted as in L-7: a new delivery with the next number, marked as an override, each superseded day recording the delivery it displaced. Its figures are now current, and the displaced delivery is superseded in its turn (W2). The same bytes can therefore appear in the log twice, as two deliveries. For a malformed file, a replay or a file with no superseded day the option changes nothing and leaves no mark (A-27).
- **L-10 Failures.** A malformed file, a refused file and a write that fails part-way all leave the report rows and the log exactly as they were. The log has no entry for them (A-26).
- **L-11 Consistency.** For every partner and day in the log the stored rows are exactly the figures of the latest delivery for that day, and the partner has no rows for a day without a delivery. This holds because rows and log change only together, in one step in one database, and only through the command (A-30). The command never changes or removes an entry of the log.
- **L-12 Limits.** The log knows only what it has accepted. First deliveries in the wrong order are accepted (W5). A valid but wrong file is accepted as a correction, and after that the right earlier file needs the override (W9). Rows changed by hand are not noticed (A-30).

### 5.7 Worked sequences with the delivery log

Run: `simulate3.php`: rules I-1..I-9 and L-1..L-12, scratch database, bodies read from the unchanged endpoint over HTTP. Each sequence starts on a database with the `legacy` row only. Portal: 2026-06-02 = 18 / 3 / 169.70, 2026-06-03 = 4 / 0 / 0.00. Log notation: `#2 replacement [02 ← #1]` is delivery 2, containing 2026-06-02, whose figures replaced those of delivery 1. In every step of every sequence the `legacy` request returned J-LEGACY and the check of L-11 passed.

| ID | Step | Outcome | `day=2026-06-02` and total against portal | `day=2026-06-03` and total against portal | Log afterwards |
|---|---|---|---|---|---|
| W1.1 | `initial.csv` | accepted, delivery 1: both days new | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, 4 / 0 / 0.00, match | `#1 initial [02, 03]` |
| W1.2 | `replacement.csv` | accepted, delivery 2: 02 a correction | J-02-CORRECTED, 18 / 3 / 169.70, match | J-03, match | `#1 initial [02, 03]; #2 replacement [02 ← #1]` |
| W1.3 | `initial.csv` again | **refused**: 02 superseded (current: delivery 2), 03 unchanged; rows and log unchanged | J-02-CORRECTED, 18 / 3 / 169.70, match | J-03, match | as W1.2 |
| W2.3 | after W1.1, W1.2: `initial.csv` with the override | accepted, delivery 3, override | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, match | `...; #3 initial override [02 ← #2, 03]` |
| W2.4 | `replacement.csv` | **refused**: 02 superseded (current: delivery 3); unchanged | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, match | as W2.3 |
| W2.5 | `replacement.csv` with the override | accepted, delivery 4, override | J-02-CORRECTED, 18 / 3 / 169.70, match | J-03, match | `...; #4 replacement override [02 ← #3]` |
| W3.3 | after W1.1, W1.2: `replacement.csv` again | replay: success, rows and log unchanged | J-02-CORRECTED, 18 / 3 / 169.70, match | J-03, match | as W1.2 |
| W4.1 | `initial.csv` | accepted, delivery 1 | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, match | `#1 initial [02, 03]` |
| W4.2 | `broken.csv` | **failure**, line 4; rows and log unchanged | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, match | as W4.1: no entry for the failed file |
| W4.3 | `replacement.csv` | accepted, delivery 2: the failed file left no trace in the numbering | J-02-CORRECTED, 18 / 3 / 169.70, match | J-03, match | `#1 initial [02, 03]; #2 replacement [02 ← #1]` |
| W5 | `replacement.csv`, then `initial.csv` (first deliveries in the wrong order) | both accepted; `initial.csv` is delivery 2: 02 a correction, 03 new | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, match | `#1 replacement [02]; #2 initial [02 ← #1, 03]` |
| W6 | after W1.1, W1.2: `initial.csv` re-saved with CRLF, a BOM and the rows reversed | **refused**: 02 superseded, 03 unchanged | J-02-CORRECTED, match | J-03, match | as W1.2 |
| W7 | after W1.1, W1.2: a file with only `03/06/2026,NB-A,4,0,0.00` | replay: success, rows and log unchanged | J-02-CORRECTED, match | J-03, match | as W1.2 |
| W8 | after W1.1, W1.2: a file with the three 02/06/2026 rows of `initial.csv` and `04/06/2026,NB-A,1,0,1.00` | **refused**: 02 superseded, 04 new; `day=2026-06-04` stays J-EMPTY | J-02-CORRECTED, match | J-03, match | as W1.2 |
| W9.3 | after W1.1, W1.2: `replacement.csv` without its `NB-X` row (T6) | accepted, delivery 3: 02 a correction | the T6 body of section 5.5, 16 / 3 / 170.45, differs | J-03, match | `...; #3 replacement-cut [02 ← #2]` |
| W9.4 | `replacement.csv` | **refused**: 02 superseded (current: delivery 3) | as W9.3, differs | J-03, match | as W9.3 |
| W9.5 | `replacement.csv` with the override | accepted, delivery 4, override | J-02-CORRECTED, 18 / 3 / 169.70, match | J-03, match | `...; #4 replacement override [02 ← #3]` |
| W10.3 | after W1.1, W1.2: `cumulative.csv` = the rows of `replacement.csv` and `03/06/2026,NB-A,5,1,10.00` | accepted, delivery 3: 02 unchanged, 03 a correction | J-02-CORRECTED, match | `{"data":[{"campaign":101,"registrations":5,"first_deposits":1,"commission_minor":1000}]}`, 5 / 1 / 10.00, differs (invented file) | `...; #3 cumulative [02, 03 ← #1]` |
| W10.4 | `replacement.csv` | replay: not refused, because delivery 3 did not change 02 | as W10.3 | as W10.3 | as W10.3 |
| W10.5 | `initial.csv` | **refused**: 02 and 03 superseded (current: delivery 3) | as W10.3 | as W10.3 | as W10.3 |
| W11 | `initial.csv` with the override on an empty log, then once more | accepted as delivery 1 without the override mark; then a replay | J-02-INITIAL, 18 / 4 / 193.45, differs | J-03, match | `#1 initial [02, 03]` |

## 6. Contracts

### 6.1 Command signature: options

- **S-1** A Northbank-specific command with one argument, the file path. Matches "import one Northbank file" (R-30). The partner cannot be mistyped. Another partner means another command.
- **S-2** A general command with a partner argument and a file argument; only Northbank is accepted today. Leaves room for more partners (section 7) at the price of one more thing to get wrong.
- **S-3** Either of the above plus a dry-run option: validate, print the state of each day (L-5) and what would change, write nothing. It serves R-37 directly (checks before the backfill).
- **S-4** Decided (D-3): an explicit override option, off by default. It must be given on the command line for the run in question; no setting and no environment variable should be able to turn it on for every run.

The names and the choice belong to the planner and the architect. My preference: S-1 with the dry-run option.

### 6.2 Exit codes and output

- Four outcomes: accepted, replay, refused as superseded, failed (missing or unreadable file, malformed file, failed write).
- Exit 0: accepted or replay. The file's days now equal the file.
- Exit non-zero: refused or failed. In every such case rows and log are unchanged.
- Option: one failure code for all (1), or separate codes. Code 1 alone is ambiguous: a usage error and a crash also exit 1 (F-19). R-32 asks only for "a failure". My preference: a code of its own for "refused as superseded", because a loop over many files has to tell an old file from a bad one.
- Output when accepted: partner key, file, the delivery number, number of rows, and per reporting day its state (new, correction, unchanged) and the totals before → after (registrations, first deposits, commission in ZAR), then the unassigned codes with their days. With the override: also which delivery each day's figures displaced.
- Output on a replay: that nothing changed and which delivery already holds these figures.
- Output when refused: each superseded day, the number, time and file name of the delivery that holds its current figures, the totals now and the totals the file would bring back, that nothing was changed, and how to override.
- Output on failure: every problem with line number, column and the offending value, and the sentence that nothing was changed.
- An operational note for whoever documents it: `error()` output goes to stdout (F-19).

### 6.3 Endpoint: what must not change

URL and method; the two required parameters and their validation (F-02, F-04); status 200 with `{"data":[...]}`; an empty list when there are no rows; one element per campaign with exactly the keys `campaign`, `registrations`, `first_deposits`, `commission_minor`; integer JSON numbers; ascending order by campaign. The simplest proof is that `routes/web.php` and `tests/Feature/PartnerSummaryTest.php` are unchanged and the starter test still passes.

### 6.4 How an unassigned campaign appears to existing consumers

- A consumer that asks for an existing partner sees no difference (J-LEGACY in E0..E7).
- A consumer that asks for Northbank gets at most one extra element per day, `"campaign":null`, first in the list (F-03), holding the sums of all unknown codes of that day. The codes themselves are not in the response.
- A consumer that assumes `campaign` is always an integer meets null for the first time. The column was nullable before this change (F-06), but the starter test never exercises it (F-07).

## 7. Growth points

- **Year-long backfill (R-03, R-37).** About 365 reporting days. Unknown: how many files, how many days per file, whether corrections are mixed in, and in which order they were delivered. The order of first acceptance decides the result, and the delivery log records it but cannot check it (W5, A-22). `portal.csv` covers two days, so a year needs a year of portal totals. Checks worth proposing: validate every file without writing first; run on a copy before the real table; fix the order of the files before the first one is loaded; reconcile every day against the portal on all three figures; list every unassigned code and get it confirmed (A-16); look for calendar days with no rows; keep a copy of the table and of the log to return to; expect no refusal and no override during the backfill, and explain each one that happens.
- **More partners.** Northbank-specific today: the header names, the date format, the code mapping, the currency, the partner key. The table already separates partners by `partner` but has no currency (A-18). The log is keyed by partner (A-31).
- **Checks Operations will need.** The portal comparison as a repeatable step with a pass or fail result (R-37; the Python check of R-40 was one way to get it and was not chosen, D-4, so the handover needs another runnable way). What the log still lacks: who ran an import or an override (A-28); a trail of failed and refused attempts (A-26); a way for an operator to read the log; a check that rows and log still agree (A-30).
- **Optional extension (D-4, D-5): the sketch of R-41.** It is written after the core is done and reviewed. It rests on two kinds of facts, and nothing else may be attributed to the candidate.
  - From the repository: the endpoint runs one grouped sum per request over rows selected by partner and day, which the unique index (F-06) covers by its first two columns, and writes a session row per request (F-05). The fixtures hold 7 report rows for 2 days (F-15). Nothing here has been measured under load.
  - From the candidate, `docs/01-grilling.md` section 5, two cases. Logs: application logs lived in files on the servers, which made search and statistics hard; all logs were moved to ClickHouse, about 5 to 10 GB of logs per feature; metrics for the team lead, management, the head of IT and the developers were built on them, and a new idea could be judged within days. Reports: one report for marketing was built on 20 to 40 GB of data; on PostgreSQL it took 40 minutes to an hour, on ClickHouse at most 20 minutes; the reports, extracts and queries for analysts and marketing were rebuilt around ClickHouse.
  - The grilling file says nothing about Rust. The sketch can reason about a Rust worker but cannot claim experience with one.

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
- **P-10 Concurrent runs** (run: `conc.php`, two processes on one SQLite file). When each run starts its transaction with a write, the second waits and both commit; the last one wins and the day is whole. When each run reads first, the second fails at once with `database is locked`. Not verified on other databases: there two overlapping runs could interleave. With the delivery log every run reads before it writes, so on SQLite an overlapping second run would end with this error: nothing is damaged, but it looks like a crash.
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
  - "`initial.csv` again is refused" (W1) also passes when the log compares whole files by their bytes. Only W6 (the same figures in other bytes), W7 and W10 (unchanged days) tell the per-day rule of A-21 and A-23 apart.
  - A refusal or failure test that checks only the exit code does not show that nothing changed: assert the endpoint for both days and that the log has no new entry (W1.3, W4.2). A replay test needs the same check of the log (W3.3).
  - An override test that checks only the figures misses D-3: the mark and the displaced delivery must be in the log (W2.3). A malformed file given with the override must still fail.
- **P-14 Submission hygiene (D-6: a public repository).** `.env` (it holds the app key), `vendor/` and the SQLite file are already ignored (F-12). Git records a mode-600 file as 100644 (run: scratch git repository), so F-17 does not travel. The stock `README.md` is to be replaced (D-6); `CHANGELOG.md` is the skeleton's (F-18). Public means that all of `docs/` and `.claude/` is published, including the candidate's own words in `docs/01-grilling.md`.
- **P-15 Order of work.** R-29a says "before coding": `SPEC.md` has to exist in the history before the first line of the command.
- **P-16 The delivery log.** A fingerprint that includes the campaign, the formatting of a number or the order of rows makes old figures look new (A-21, A-29). A log written in a separate step from the rows, or in another database, can disagree with them after a failure (L-11). Order by the delivery number, not by the clock (L-1). The second lookup of L-5 ("were these figures delivered before for this day") must look at the whole history of the day, not only at the previous delivery: in W2.4 the figures of delivery 2 come back after delivery 3.

## 9. Questions for the candidate, and the decisions

There is no blocking question, before or after the grilling. The decisions, from `docs/01-grilling.md` (the section number is in brackets):

- **D-1 (1). The three hours.** Only the candidate's active time counts towards the three hours of R-14 and R-43. The working time of the agents does not. The worklog records both, and the handover states both figures. The grilling file names the risk: the company may read the rule literally.
- **D-2 (2). Stale replay.** The delivery log is built now, against my recommendation and that of the main session. Rules: section 5.6. The question stays in `SPEC.md` as an open business question with the built behaviour as the provisional answer.
- **D-3 (3). Override.** The command refuses a superseded file by default. An explicit option overrides the refusal, and its use is recorded in the log (L-9). Who may use it is a question to the company in `SPEC.md`.
- **D-4 (4). Optional extension.** The sketch of R-41, not the Python check of R-40. Written after the core is done and reviewed.
- **D-5 (5). Basis of the sketch.** The two cases and the figures quoted in section 7. No other fact about the candidate is added.
- **D-6 (6). Form of the submission.** A public GitHub repository with the full history, `docs/` and `.claude/` included; the stock `README.md` is replaced by the project's own; the link goes into the reply to HR.

Not put to the candidate: the partner key. It stands as A-03 (`northbank-za`) and is asked of the company in `SPEC.md`.

## 10. Self-check

Verified by running (PHP 8.3.6, SQLite 3.45.1; scripts in `/tmp/reyo-analyst`, outside the repository and temporary):

- In the repository, read-only: `php artisan test --do-not-cache-result` (3 passed), `php artisan migrate:status`, `php artisan route:list`, `php artisan about`.
- On a scratch copy of the project with its own database: the HTTP probes of the endpoint (`php artisan serve` and curl); `schema.php`; `simulate.php` (E0..E5, and reading (a) of A-04, both without the log); `simulate2.php` (E8, E9, M01..M24, T1..T6, without the log); `pitfalls.php` (P-1..P-9); `conc.php` (P-10); `assertexact.php` (F-08); throwaway commands and `ProbeTest` (F-19, P-13).
- `simulate3.php`, the reference for I-1..I-9 with L-1..L-12, on the scratch database with two log tables that exist only there: E0..E7, W1..W11, the 48 malformed runs and T1..T5 of section 5.5. After every step it checked L-11 (rows against the latest delivery of each day).
- `readings.py`: the four readings of A-01, the totals without unknown codes, and the out-of-order sequences, computed from the fixtures alone.
- A scratch git repository for F-12.
- The repository was unchanged by my runs: sha256 of all files outside `vendor/` and `.git/` compared before and after; the only differences are this file, `SPEC.md` and the files the main session added (`docs/01-grilling.md`, `docs/worklog.md`, `.claude/agents/planner.md`).

Not verified, and why:

- The worked examples come from reference scripts that follow the rules of sections 5.1 and 5.6, not from the future command. They fix the expected outcomes; they do not prove any implementation.
- The delivery log: a change of the mapping between two runs (A-29); a write to the log that fails after the rows were replaced (it rests on the same transaction behaviour as P-8, not run separately); overlapping runs with the log (P-10 was run without it).
- Behaviour on MySQL or PostgreSQL (P-10, P-12): no server here.
- PHP 8.2, 8.4 and later: only 8.3.6 is installed. PHP 8.4 deprecates calling the CSV functions without an explicit escape argument; I know this from the PHP documentation, not from a run.
- The baseline commit and git state (F-20): git was not touched. `php artisan test` exactly as written was run only in the scratch copy; in the repository I added `--do-not-cache-result` so that no file changed.
- What the dashboard does with `"campaign":null`, which partner key it uses and what "enable" means: outside the repository (A-03, A-12, A-14).
- Behaviour with large files: nothing larger than five lines exists.
