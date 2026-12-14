# 01. Analysis: Northbank ZA in Partners Summary

Stage 1. Source of the requirements: `docs/00-task.md` only. Source of the candidate's decisions: `docs/01-grilling.md` and `docs/04-decisions.md` only. Rules changed after the code review come from `docs/06-code-review.md` and from the section "Attempt 5" of `docs/02-plan.md`. Paths are relative to the repository root.
Identifiers: R requirement, F fact, A assumption, D decision of the candidate, I import rule, V validation rule, E worked example, M/T file variant, P pitfall.
"run: X" means the output of script X that I ran (list in section 10). Nothing in the repository was changed except this file and `SPEC.md`.

## Changed after the code review (stage 6)

Sources: `docs/06-code-review.md` (verdict FAIL, two blocking defects) and `docs/02-plan.md`, "Attempt 5: fixes after the code review". The planner decided the fixes; I checked each new number with `simulate5.php` and agree with them. One wording is mine: "space" and "control character" in the tracking code rule mean the ASCII ones, because a no-break space at the end of a code is accepted (C7).

| Where | What changed |
|---|---|
| V-5, A-35 | A tracking code is 1 to 255 bytes and does not begin or end with a space or an ASCII control character. |
| V-13, A-34 | New: limits on the totals of one reporting day, so that no accepted file can make a sum overflow. |
| V-7, V-9, V-12 | V-7 no longer suggests that a bound on one value is enough. A quoted field with a line break inside is rejected, and the text now says so. |
| Section 5.5 | New cases L1..L5, O1..O4, C1..C9. The old "accepted at the limits" case was a single row and could not show the defect. |
| Section 6.2 | New rule for text that comes from the file or from the path and is printed. Extended after the third review (`docs/06-code-review-3.md`, remark 5): the three extra escapes in the list of unassigned codes, in `SPEC.md` too. |
| Section 8 | P-13 extended; new P-17 (console markup and control bytes) and P-18 (a day's sum). |
| `SPEC.md` | The same three rules and one sentence on printed text; a dated line at the top. |

What the review proved wrong or missing in my part:
- **A day's sum (blocking defect 2).** V-7 bounded each amount and said it fits 64 bits. I never bounded the sum the endpoint forms. Ten rows of `9999999999999999.99` on one day passed my rules; the endpoint then answers HTTP 500 and the read of the "before" totals fails with `integer overflow`, so the day cannot be imported again (run: `simulate5.php` H, rows written straight into the table). V-13 closes it.
- **Printed text (blocking defect 1).** Section 6.2 listed what the command prints and F-19 recorded only where it goes. I did not consider that a tracking code or a path is outside text: the reviewer showed that the console reads `<bg=1>` in it as markup and passes ESC sequences through (the reviewer's runs on the real command; I did not repeat them). Section 6.2 now carries the rule.
- **Remarks 5 to 7.** V-5 named four white-space bytes while `SPEC.md` said "white space", and set no length. V-9 accepted "correct CSV quotes" although a correctly quoted line break is rejected.

Parts A to F of `simulate5.php` gave output identical to `simulate4.php`: the stage 4 numbers stand.

## Changed after stage 4

Sources: `docs/04-critique.md` (verdict PASS, nine remarks) and `docs/04-decisions.md`. **The delivery log and the override are not built (D-7). The binding rule is: the last file imported wins for its days.** This reverses D-2 and D-3.

| Where | What changed |
|---|---|
| Withdrawn | L-1..L-12, W1..W11, A-21, A-23..A-31, S-4, P-16. These identifiers no longer exist and are not reused. Section 5.6 keeps what a reader needs to know about why. |
| Section 1 | Status of R-31, R-32, R-33, R-34. |
| Section 3 | A-04 back to reading (a). A-15 corrected. A-22 reworded. New A-32 (a stray carriage return) and A-33 (broken quoting). |
| Sections 4, 5.1 | Entities and flow without the log. I-6, I-8, I-9 state the last-file-wins rule. |
| Section 5.2 | V-5 and V-7 made exact; V-9 extended; new V-11 and V-12 (critique remarks 3 and 5). |
| Section 5.4 | E6 and E7 are again "the older file wins". New E10 (a replay puts back a row changed by hand), E11 (the four files of critique remark 1), E12 (a code assigned later). |
| Section 5.5 | 34 rejected variants instead of 24; T7 added. |
| Sections 6, 7, 8, 9, 10 | No override and no "refused" outcome; the log is a growth point again; P-9, P-10, P-13, P-14 corrected; decisions D-7 and D-8; the new reference run. |
| F-12 | Two starter files have CRLF in the working copy. |

What the critic proved wrong in my part, and the correction:
- **Remark 5.** `SPEC.md` listed fewer causes of "malformed" than the rules reject, said a replay changes nothing although the rows are written again, and advised re-importing "the current files" after a mapping change, which fails for a file that also holds older days. `SPEC.md` is rewritten; V-5, V-7, I-6 and A-15 here now say the same as `SPEC.md`.
- **Remark 3, as far as it rests on my rules.** V-5 forbade a carriage return at the end of a tracking code, and V-9 tolerated only CRLF, but neither said what happens to any other carriage return. PHP's CSV function silently drops one at the end of an unquoted field (run: `simulate4.php` G). The rule is now explicit and does not depend on the parser: V-11.
- **Remark 9.** `SPEC.md` was 1202 words against 548 in the exercise. It is now about one page.
- **Remark 1** is the reason for D-7; section 5.6.

Every number kept in this document was checked again with `simulate4.php` (the last-file-wins reference with the final validation rules).

## 0. Changed after the grilling

Sources: `docs/01-grilling.md`. Of its decisions, D-1, D-4, D-5 and D-6 stand; D-2 and D-3 (build the delivery log and its override) were reversed at stage 4. What the grilling changed and still holds: the status of R-14, R-16, R-38..R-41, R-43 in section 1; the optional extension and its facts in section 7; P-14; section 9.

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
| R-31 | An operator must be able to repeat a delivery safely. | A-04 (D-7: the last file wins); I-6, I-8; section 5.4 |
| R-32 | A malformed file must return a failure and leave the previous report intact. | A-05..A-09, A-32..A-35; section 5.2 |
| R-33 | Choose the command signature and document it. | section 6.1; after R-30 |
| R-34 | 3. Demonstrate the result through the existing GET /reports/partners-summary endpoint. | now: the route needs no change (section 5.4) |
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
| F-12 | `.gitattributes:1` is `* text=auto eol=lf`: a file committed with CRLF comes back with LF. In the working copy two files that came with the exercise have CRLF on every line: `routes/web.php` (25 lines) and `docs/00-task.md` (41); the fixtures, the starter test and the starter migration have none (`grep -c $'\r'`). `.gitignore:3` `.env`, `:7` `.phpunit.result.cache`, `:21` `/vendor`; `database/.gitignore:1` `*.sqlite*`. `composer.lock` exists (313457 bytes) and is not ignored. | the files; run: scratch git repository with this `.gitattributes` |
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
| A-04 | R-31 "repeat a delivery safely". (a) the result depends only on the file: the same file again gives the same result; an older file run again puts its days back to the older figures. (b) the system remembers deliveries and refuses a file that would undo a later one. | (a), decided by the candidate at stage 4 (D-7). (b) was decided at the grilling, specified, and withdrawn: section 5.6. Nothing in a file or in the table says which delivery is later (F-06, F-14). | (a) verified: E2, E4 change nothing. E6 shows the cost: `initial.csv` after `replacement.csv` gives 18 / 4 / 193.45 for 2026-06-02 against the portal's 18 / 3 / 169.70. The import cannot notice it; its before → after totals show it, and the portal comparison catches it. |
| A-05 | R-32 "malformed" is not defined; both fixtures are well formed. | Strict about content (V-1..V-8, V-11..V-13), tolerant of transport noise that carries no data (V-9; T1..T5, T7). A rejected file costs a question to the partner; a guessed value silently changes money. | Too strict: a legitimate backfill file is rejected, visibly. Too lax: wrong totals, invisible until reconciliation. |
| A-06 | Two rows with the same day and code in one file. Sum, last wins, or reject. | Reject the file. A snapshot with two values for one key contradicts itself, and the unique key (F-06) cannot store both. | If the partner really splits a code over rows, such files fail visibly and the rule is revisited. |
| A-07 | A file with a header and no data rows, or zero bytes. No-op success or failure. | Failure. It would replace nothing, and it more likely signals a broken export. | No risk to data either way. |
| A-08 | R-24 "counts". | Whole numbers, zero or more, digits only. A negative, fractional or empty count is malformed. Zero is valid. `First Depositors` may exceed `Sign Ups`: the text sets no such rule. | `fixtures/initial.csv` has `4,0` on 03/06/2026 and the portal keeps that day. |
| A-09 | R-25 "signed ZAR with two decimal places". | Optional leading `-`, digits, `.`, exactly two digits. No `+`, no thousands separator, no currency sign, no exponent. `-0.00` is 0. Minor units = the digits without the point, with the sign. | `123.45` → 12345, `-0.75` → -75 (run: `pitfalls.php` P1). |
| A-10 | R-20 dates. (a) the day is a calendar label, stored unchanged as `YYYY-MM-DD`. (b) the day is an instant in the partner's time zone, converted to the app's zone. Also day-first against month-first. | (a), day first, exactly `DD/MM/YYYY`, a real calendar day. No time zone arithmetic anywhere. | Portal days `2026-06-02`, `2026-06-03` equal `02/06/2026`, `03/06/2026` read day-first. Month-first gives 2026-02-06. (b) moves midnight in Africa/Johannesburg to 2026-06-01 in UTC (run: `pitfalls.php` P2). |
| A-11 | R-03 "the last year of reports" against R-37 "proposed checks before enabling a year-long backfill". Is the backfill part of this delivery? | No. The exercise ships two days of data. The delivery is the command that can load any number of files one by one, plus the proposed checks. | If the company expected a batch tool, it is missing; R-37 asks only for checks. |
| A-12 | R-02 "before we enable it". The repository has no switch: the endpoint serves any partner key that has rows (F-02). | Enabling happens outside this repository, when the dashboard starts asking for the key. Our part is the proof. Raised in `SPEC.md`. | If a consumer lists partners by itself, the data is visible as soon as it is imported. |
| A-13 | R-21: how a tracking code is matched. | Exactly and case-sensitively. `NB-A` → 101, `NB-B` → 202, any other non-empty code → unassigned. An empty code or one with leading or trailing white space is malformed. | A code such as `nb-a` becomes unassigned: still counted, still visible. |
| A-14 | R-35 "preserve its response". | `routes/web.php` and the starter test stay byte for byte as they are. Existing partners get identical JSON. Northbank gets the same shape; the only new thing is `"campaign":null`. | Verified: the `legacy` response is identical before and after every import (E0..E7). Whether the dashboard can render a null campaign is outside the repository: raised in `SPEC.md`. |
| A-15 | The stored `campaign` is fixed at import time. What if Operations later assign `NB-X`? | Out of scope; raised in `SPEC.md`. With a changed mapping, importing a file again re-maps its days, but it also brings back that file's figures. So the files must be imported again in their original order, not only "the current ones". | Run E12: `replacement.csv` again moves `NB-X` to the new campaign. `initial.csv` again, needed for 2026-06-03, puts 2026-06-02 back to 18 / 4 / 193.45 until `replacement.csv` follows. |
| A-16 | Is the mapping of R-21 complete for a year of history? | Unknown: two unknown codes appear in two days (F-16). The backfill checks must report every unassigned code. | More unassigned volume than Operations expect. |
| A-17 | Rows with zero values. | Kept as rows. | The portal lists 2026-06-03 with `4,0,0.00`. |
| A-18 | Currency. The table has no currency column (F-06). | Northbank is ZAR only. The exact header `Net Commission (ZAR)` (V-2) doubles as the currency check. | A file in another currency with the same header cannot be detected. |
| A-19 | A later file cannot say "this day now has no rows": a day that is absent is left alone (A-01). | Accepted as a limit of the partner contract. | A day the partner withdrew stays until someone removes it by hand. |
| A-20 | R-02, R-28, R-37: what "matches" means. | For every day in `portal.csv`: the sums of `registrations`, `first_deposits` and `commission_minor` over all elements of the endpoint response equal the portal row, with `commission_zar` compared exactly as minor units (169.70 = 16970). | The endpoint cannot list days, so days that exist only on our side are not found this way. |
| A-22 | What "later" means (R-19). (a) the order in which the partner sent the files. (b) the order in which they are imported here. | (b). A file carries no date or number (F-14), so (a) is unknowable to the command. R-27 gives the order for the fixtures only. | Files imported in the wrong order leave the older figures (E6, E8, E9). The backfill needs its order fixed by people. |
| A-32 | A carriage return that is not part of a CRLF line ending: CR CR LF line ends, CR-only line ends, a CR inside a line. Tolerate (a parser may drop it) or reject. | Reject: malformed (V-11). The outcome must not depend on what a CSV function happens to drop. | Run G: `str_getcsv` reads `"a\r,b"` as `["a","b"]`, so `NB-A` followed by a CR would silently become `NB-A`. With V-11: M32, M33, M34 are rejected. The cost: a file with CR CR LF line ends must be exported again. |
| A-33 | A field with broken quoting (an unclosed quote, text after a closing quote, a quote inside an unquoted field). | Malformed (V-12). The rule and its pattern come from `docs/03-tech-spec.md` section 1; I adopt it because without it wrong text is read as a valid number. | Run G: `str_getcsv` reads `"1.00` and `"1.0"0` as `1.00`. With V-12: M29, M30, M31 are rejected; correctly quoted fields are accepted (T7). |
| A-34 | Totals of one reporting day. (a) no limit: every value is valid by itself, the sums are whatever they are. (b) a limit per day that keeps every sum inside a 64-bit integer. | (b), the planner's decision after the review: `Sign Ups` and `First Depositors` of a day each add up to at most 2147483647, and the commissions of a day, added without their signs, to at most 9999999999999999.99 (V-13). After an import the stored rows of a day are exactly the file's rows (I-4), so every sum over them, per campaign or per day, is within that limit. | Run H. Under (a) the ten rows of the review give HTTP 500. Under (b) the largest admitted totals are served with HTTP 200 (L1..L5) and a later file for the same day imports normally. No honest report comes near the limit. |
| A-35 | Length and ends of a tracking code. | 1 to 255 bytes (the usual size of a `string` column on other databases, F-06). The first and the last byte are not a space and not an ASCII control character (0x00 to 0x20, 0x7F). Inside the code any byte is allowed. | C1..C8. A code ending in a no-break space (bytes C2 A0) is still accepted as its own unassigned code; the output shows it as `NB-A\xC2\xA0`. |

## 4. Entities and data flow

- **Delivery file**: one CSV from Northbank (F-13..F-15). It lists rows of (reporting day, tracking code, registrations, first deposits, commission in ZAR) and is a complete snapshot of every reporting day it mentions.
- **Reporting day**: a calendar date in the partner's calendar. `DD/MM/YYYY` in the file, `YYYY-MM-DD` in the table, in the endpoint parameter and in the portal file.
- **Tracking code**: the partner's identifier of a traffic source (`NB-A`). Stored in `code`; part of the unique key.
- **Campaign**: our integer identifier. Derived from the tracking code at import (101, 202) or NULL for "unassigned".
- **Partner**: the string in `partner`; `legacy` exists in the starter test, Northbank gets A-03.
- **Report rows**: `partner_reports`, one row per (partner, day, code).
- **Dashboard endpoint**: `GET /reports/partners-summary?partner=&day=`; one element per campaign for one partner and one day.
- **Portal totals**: `fixtures/portal.csv`, the partner's own daily totals over all codes. It is independent of the delivery files and is the yardstick.

Flow: the operator runs the command with one file → the file is read whole and validated → on any problem the command reports every problem, fails and changes nothing → otherwise each row becomes (partner, day, code, campaign or NULL, counts, minor units) → in one all-or-nothing step every stored row of this partner for the days in the file is removed and the new rows are stored → the command prints the totals of each day before and after → the dashboard asks the unchanged endpoint for a partner and a day and gets the per-campaign sums, with unassigned codes merged under `"campaign":null` → Operations add up the elements per day and compare them with the portal row for that day.

## 5. Import rules and worked examples

### 5.1 Rules

- **I-1** One run takes one file and one partner (Northbank).
- **I-2** The whole file is validated before anything is written. All problems found are reported, each with its line number and column.
- **I-3** One problem anywhere makes the whole file malformed: failure, nothing written. No partial import of the good rows.
- **I-4** On success: for every reporting day present in the file, all stored rows of this partner for that day are removed and the file's rows for that day are stored. This is one all-or-nothing step: a failure in the middle (database error, crash) leaves the previous rows.
- **I-5** Days not in the file and rows of other partners are never touched.
- **I-6** After a successful run the stored rows for the file's days equal the file. This also holds for a replay: the rows are written again from the file, so the result is the same, and a row that was changed by hand in between is put back (E10). The `id` values may change; the endpoint never shows them (F-02).
- **I-7** `campaign` is set from R-21, otherwise NULL. `code` is always stored as delivered.
- **I-8** The last file imported wins for its days. An older file run after a newer one puts its days back to the older figures (A-04, E6). Nothing refuses it. The command shows, per day, the totals before and after, so the operator sees the change.
- **I-9** Two runs for the same partner must not overlap (P-10).

### 5.2 What is validated

- **V-1** The file exists, is readable, and has a header and at least one data row (A-07).
- **V-2** The header is exactly the five names of F-14, in that order.
- **V-3** Every data row has exactly five fields.
- **V-4** `Report Date`: two digits, `/`, two digits, `/`, four digits, and a real calendar day.
- **V-5** `Tracking ID`: 1 to 255 bytes; the first and the last byte are not a space and not an ASCII control character, that is not 0x00 to 0x20 and not 0x7F (A-13, A-35). A carriage return or line feed cannot reach a field (V-9, V-11).
- **V-6** `Sign Ups`, `First Depositors`: 1 to 10 digits and nothing else, value at most 2147483647 (the 32-bit `integer` of F-06).
- **V-7** `Net Commission (ZAR)`: an optional `-`, 1 to 16 digits, a point, exactly 2 digits (A-09). One value is at most 999999999999999999 minor units. The sums are bounded by V-13, not by this rule.
- **V-8** No two rows with the same day and code (A-06).
- **V-9** Tolerated, because it carries no data: CRLF line endings, a UTF-8 BOM, a missing final newline, empty lines anywhere, any order of rows, fields in correct CSV quotes without a line break inside.
- **V-10** Not validated: counts against each other, the age of the dates, whether the codes are known.
- **V-11** Line endings are LF or CRLF. A carriage return anywhere else makes the file malformed (A-32).
- **V-12** Every field is either free of `"` and `,`, or wholly enclosed in double quotes with inner quotes doubled. Anything else is broken quoting: malformed (A-33). Lines are split before this check, so a quoted field with a line break inside, which is correct CSV, is broken quoting on both of its lines (C9).
- **V-13** Totals of one reporting day in the file: `Sign Ups` at most 2147483647, `First Depositors` at most 2147483647, and the commissions added without their signs at most 9999999999999999.99 (A-34). Checked on the file only, after every field is valid.

### 5.3 The JSON strings of the examples

Exact bodies returned by the unchanged endpoint, copied from the run of `simulate.php` and confirmed by `simulate4.php` (reference scripts for I-1..I-9, partner key `northbank-za`, scratch database, real HTTP):

- **J-EMPTY** `{"data":[]}`
- **J-02-INITIAL** `{"data":[{"campaign":null,"registrations":3,"first_deposits":1,"commission_minor":2000},{"campaign":101,"registrations":10,"first_deposits":2,"commission_minor":12345},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`
- **J-02-CORRECTED** `{"data":[{"campaign":null,"registrations":2,"first_deposits":0,"commission_minor":-75},{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`
- **J-03** `{"data":[{"campaign":101,"registrations":4,"first_deposits":0,"commission_minor":0}]}`
- **J-LEGACY** `{"data":[{"campaign":7,"registrations":4,"first_deposits":1,"commission_minor":1250}]}` for `partner=legacy&day=2026-06-02`, the row of the starter test.

### 5.4 Worked examples

The steps run in this order on one database that starts with the `legacy` row only (run: `simulate4.php` A). Totals are registrations / first deposits / commission in ZAR (minor units). Portal: 2026-06-02 = 18 / 3 / 169.70, 2026-06-03 = 4 / 0 / 0.00.

| ID | Step | Result | `day=2026-06-02` | Total against portal | `day=2026-06-03` | Total against portal |
|---|---|---|---|---|---|---|
| E0 | nothing imported | | J-EMPTY | 0 / 0 / 0.00, differs | J-EMPTY | 0 / 0 / 0.00, differs |
| E1 | first delivery: `fixtures/initial.csv` | success, 4 rows | J-02-INITIAL | 18 / 4 / 193.45 (19345), differs | J-03 | 4 / 0 / 0.00 (0), match |
| E2 | replay of `initial.csv` | success, 4 rows | J-02-INITIAL | as E1 | J-03 | match |
| E3 | correction: `fixtures/replacement.csv` | success, 3 rows | J-02-CORRECTED | 18 / 3 / 169.70 (16970), match | J-03 | match |
| E4 | replay of `replacement.csv` | success, 3 rows | J-02-CORRECTED | match | J-03 | match |
| E5 | failed import: `broken.csv` (below) | failure, line 4, nothing written | J-02-CORRECTED | match | J-03 | match |
| E6 | out-of-order replay: `initial.csv` | success, 4 rows | J-02-INITIAL | 18 / 4 / 193.45 (19345), differs | J-03 | match |
| E7 | `replacement.csv` once more | success, 3 rows | J-02-CORRECTED | 18 / 3 / 169.70, match | J-03 | match |

After every step E0..E7 the `legacy` request returned J-LEGACY. The before → after totals the reference printed: E1 `2026-06-02  0 / 0 / 0.00 -> 18 / 4 / 193.45` and `2026-06-03  0 / 0 / 0.00 -> 4 / 0 / 0.00`; E3 and E7 `2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70`; E4 `2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70`; E6 `2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45` and `2026-06-03  4 / 0 / 0.00 -> 4 / 0 / 0.00`. The E6 line is all that tells the operator a correction was undone.

`broken.csv` (E5) has two valid rows that would change both days, then a bad amount:

```
Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)
02/06/2026,NB-A,99,9,999.99
03/06/2026,NB-A,7,7,7.00
03/06/2026,NB-B,1,0,12.3
```

Stored rows after E3, E4, E5 and E7 (day, code, campaign, registrations, first deposits, minor units): `2026-06-02 NB-A 101 11 2 12045`; `2026-06-02 NB-B 202 5 1 5000`; `2026-06-02 NB-X NULL 2 0 -75`; `2026-06-03 NB-A 101 4 0 0`. After E1, E2 and E6 the 2026-06-02 rows are `NB-A 101 10 2 12345`; `NB-B 202 5 1 5000`; `NB-OLD NULL 3 1 2000`.

Deliveries in the wrong order from an empty table (run: `simulate4.php` B): **E8** `replacement.csv` first → 2026-06-02 J-02-CORRECTED, 2026-06-03 J-EMPTY (0 / 0 / 0.00 against the portal's 4 / 0 / 0.00). **E9** then `initial.csv` → J-02-INITIAL and J-03: 2026-06-02 differs from the portal.

**E10, a replay puts back a row changed by hand** (run D). After E3, `registrations` of the stored `NB-A` row of 2026-06-02 is set to 99; the endpoint shows 99 for campaign 101. `replacement.csv` again: success, printed `2026-06-02  106 / 3 / 169.70 -> 18 / 3 / 169.70`, body J-02-CORRECTED.

**E11, the four files of critique remark 1**, each once, in the partner's order (run E): f1 = `01/06/2026,NB-A,10,2,100.00`; f2 = `01/06/2026,NB-A,10,3,150.00`, `02/06/2026,NB-A,5,1,50.00`; f3 = `01/06/2026,NB-A,10,2,100.00`, `02/06/2026,NB-A,6,1,50.00`, `03/06/2026,NB-A,4,0,0.00`; f4 = `02/06/2026,NB-A,7,2,80.00`, `03/06/2026,NB-A,5,0,0.00`, `04/06/2026,NB-A,1,0,0.00`. All four succeed. Final totals: 2026-06-01 10 / 2 / 100.00, 2026-06-02 7 / 2 / 80.00, 2026-06-03 5 / 0 / 0.00, 2026-06-04 1 / 0 / 0.00. This is what R-19 asks for, including the day that returns to its first figures.

**E12, a code assigned later** (run F; A-15). After E3 the reference mapping gets `NB-X` → 303. Nothing changes until a file is imported. `replacement.csv` again → 2026-06-02 `{"data":[{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000},{"campaign":303,"registrations":2,"first_deposits":0,"commission_minor":-75}]}`, 2026-06-03 J-03. `initial.csv` again prints `2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45`; `replacement.csv` after it restores the body above.

### 5.5 File variants checked against the rules

Run: `simulate4.php` C, each variant applied to the corrected state (after E3).

- **Rejected, table unchanged in all 34 cases:** M01 missing file; M02 zero bytes; M03 header only; M04 a header cell renamed; M05 header columns reordered; M06 no header; M07 four fields; M08 six fields; M09 `31/02/2026`; M10 `2026-06-02`; M11 `2/6/2026`; M12 `Sign Ups` `-1`; M13 `3.0`; M14 empty `First Depositors`; M15 `Sign Ups` `99999999999`; M16 amount `12.3`; M17 `"1,234.56"`; M18 `R12.30`; M19 `12.345`; M20 `+1.00`; M21 empty `Tracking ID`; M22 the same day and code twice; M23 `broken.csv`; M24 `replacement.csv` with its last 3 bytes cut off; M25 `Sign Ups` `2147483648`; M26 an amount with 17 digits before the point; M27 a tracking code with a leading space; M28 with a trailing tab; M29 an unclosed quote (`"1.00`); M30 text after a closing quote (`"1.0"0`); M31 a quote inside an unquoted field (`N"B-A`); M32 `replacement.csv` with CR CR LF line ends; M33 a CR after the tracking code; M34 `replacement.csv` with CR-only line ends.
- **Accepted, same stored rows as E3:** T1 CRLF; T2 UTF-8 BOM; T3 no final newline; T4 two empty lines at the end; T5 rows in another order; T7 an empty line after the header and between rows, with the first row written `"02/06/2026","NB-A",11,2,120.45`.
- **Day totals, V-13** (run: `simulate5.php` H; each body read from the unchanged endpoint with HTTP 200). Accepted: L1 one row `2147483647,2147483647,9999999999999999.99` → `{"data":[{"campaign":101,"registrations":2147483647,"first_deposits":2147483647,"commission_minor":999999999999999999}]}`; L2 the amount `-9999999999999999.99` → `commission_minor` -999999999999999999; L3 `NB-A` with `5000000000000000.00` and `NB-B` with `-4999999999999999.99` → 500000000000000000 and -499999999999999999; L4 three unassigned codes with 9999999999999999.97, 0.01 and 0.01 → one entry with 999999999999999999; L5 two days, each at the limit: the limit is per day. After L4 a normal file for the same day imports and prints `2147483647 / 2 / 9999999999999999.99 -> 1 / 0 / 1.00`. Rejected, table unchanged: O1 `Sign Ups` of a day add up to 2147483648; O2 the same for `First Depositors`; O3 `9999999999999999.99` and `-0.01` (10000000000000000.00 without signs); O4 the ten rows of the review.
- **Tracking code, V-5** (run H). Accepted: C1 a code of 255 bytes; C7 a code ending in a no-break space; C8 a code with ESC and `<bg=1>` in the middle. Rejected, table unchanged: C2 256 bytes; C3 ending in a form feed; C4 ending in DEL; C5 beginning with ESC; C6 beginning with a space. C9: a quoted field with a line break inside is rejected as broken quoting on lines 2 and 3.
- **Accepted and wrong, T6:** `replacement.csv` cut exactly at a line end (the `NB-X` row lost) is a valid file. Result for 2026-06-02: `{"data":[{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}`, 16 / 3 / 170.45 against the portal's 18 / 3 / 169.70; printed `2026-06-02  18 / 3 / 169.70 -> 16 / 3 / 170.45`. The file format has no row count or trailer, so only the portal comparison catches it.

### 5.6 The delivery log: specified, then not built

- **What it was.** At the grilling the candidate decided (D-2, D-3) that the command should remember accepted deliveries and refuse a file that brings back figures which a later delivery had replaced, with an explicit override. I specified it per reporting day and ran eleven sequences (`simulate3.php`). All of that is withdrawn.
- **Why it is not built (D-7).** The critic found a sequence of valid files in which the refusal gives a wrong report (critique remark 1). I reproduced it with my own reference of the withdrawn rules (run: `simulate3b.php`), using the files of E11. f3 is refused whole, because 2026-06-01 returns to the figures of f1. After f4, 2026-06-01 still shows 10 / 3 / 150.00 instead of 10 / 2 / 100.00, and the last command succeeded. Overriding f3 afterwards puts 2026-06-02 back from 7 / 2 / 80.00 to 6 / 1 / 50.00 and 2026-06-03 from 5 / 0 / 0.00 to 4 / 0 / 0.00, and f4 is then refused in its turn. Under the last-file-wins rule the same four files give the right figures (E11).
- **What it never covered.** It knew only the figures it had accepted: first deliveries in the wrong order (E8, E9) and a valid but wrong file (T6) passed anyway.
- **What remains.** The order of deliveries is an open business question in `SPEC.md`, and a delivery log is named as a condition for the backfill (section 7). The lesson for whoever designs it: "these figures were seen before" does not mean "this file is old". Telling an old file from a legitimate return to earlier figures needs an order that comes from the partner, a date or a number in the file.

## 6. Contracts

### 6.1 Command signature: options

- **S-1** A Northbank-specific command with one argument, the file path. Matches "import one Northbank file" (R-30). The partner cannot be mistyped. Another partner means another command.
- **S-2** A general command with a partner argument and a file argument; only Northbank is accepted today. Leaves room for more partners (section 7) at the price of one more thing to get wrong.
- **S-3** Either of the above plus a dry-run option: validate, print what would change, write nothing. It would serve the checks before the backfill (R-37). An option, not a promise: `SPEC.md` does not rely on it.

The names and the choice belong to the planner and the architect. My preference: S-1 with the dry-run option.

### 6.2 Exit codes and output

- Two outcomes: success, or failure (missing or unreadable file, malformed file, failed write).
- Exit 0: the file was valid and its days now equal the file, including the case where nothing differed.
- Exit non-zero: failure. In every such case nothing changed.
- Option: one failure code for all (1), or a separate code for "file rejected by validation". Code 1 alone is ambiguous: a usage error and a crash also exit 1 (F-19). R-32 asks only for "a failure".
- Output on success: partner key, file, number of rows, and per reporting day the totals before → after (registrations, first deposits, commission in ZAR), then the unassigned codes with their days. The before → after line is required, not optional: under I-8 it is the only signal of an older file (E6).
- Output on failure: every problem with line number, column and the offending value, and the sentence that nothing was changed.
- Outside text is the file argument, a field value, a tracking code and the message of a caught error. It is printed with every byte outside 0x20 to 0x7E, and the backslash, as `\xHH` with two upper-case hex digits, and no line is read as console markup. From my reference of the rule (run H): `NB-A` with a no-break space → `NB-A\xC2\xA0`; `X`, ESC, `[2K<bg=1>Y` → `X\x1B[2K<bg=1>Y`; `A\<fg=zzz>` → `A\x5C<fg=zzz>`; a tab → `\x09`. In the list of unassigned codes, and only there, a comma and parentheses inside a code are printed as `\x2C`, `\x28` and `\x29` as well, so that the list can be split again at `, ` and ` (` (added after the second review; `app/Console/Commands/ImportNorthbankReport.php:141-146`). Run of the real command on a scratch copy of the working tree: the code `NB-X (2026-06-02), NB-Y` is listed as `NB-X \x282026-06-02\x29\x2C NB-Y (2026-06-02)`, while the path `dir (x), y/list.csv` and the problem text `"1,0(0)"` keep their comma and parentheses. A run that stored rows exits 0, and a run that exits non-zero has changed nothing: nothing printed after the write may fail.
- An operational note for whoever documents it: `error()` output goes to stdout (F-19).

### 6.3 Endpoint: what must not change

URL and method; the two required parameters and their validation (F-02, F-04); status 200 with `{"data":[...]}`; an empty list when there are no rows; one element per campaign with exactly the keys `campaign`, `registrations`, `first_deposits`, `commission_minor`; integer JSON numbers; ascending order by campaign. The simplest proof is that `routes/web.php` and `tests/Feature/PartnerSummaryTest.php` are unchanged and the starter test still passes.

### 6.4 How an unassigned campaign appears to existing consumers

- A consumer that asks for an existing partner sees no difference (J-LEGACY in E0..E7).
- A consumer that asks for Northbank gets at most one extra element per day, `"campaign":null`, first in the list (F-03), holding the sums of all unknown codes of that day. The codes themselves are not in the response.
- A consumer that assumes `campaign` is always an integer meets null for the first time. The column was nullable before this change (F-06), but the starter test never exercises it (F-07).

## 7. Growth points

- **Year-long backfill (R-03, R-37).** About 365 reporting days. Unknown: how many files, how many days per file, whether corrections are mixed in, and in which order they were delivered; the order of import decides the result (E6, E9). `portal.csv` covers two days, so a year needs a year of portal totals. Checks worth proposing: fix the order of the files before the first one is loaded; load on a copy before the real table; read the before → after totals of every run, where a day that changes when no correction was expected is a warning; reconcile every day against the portal on all three figures; list every unassigned code and get it confirmed (A-16); look for calendar days with no rows; keep a copy of the table to return to.
- **A delivery log, recommended before the backfill (D-7).** A record of which file was loaded when, and by whom: the table has no place for it (F-06). With a year of files and corrections, "which file gave this day its figures" has no answer without it. What it must not do is in section 5.6.
- **More partners.** Northbank-specific today: the header names, the date format, the code mapping, the currency, the partner key. The table already separates partners by `partner` but has no currency (A-18).
- **Checks Operations will need.** The portal comparison as a repeatable step with a pass or fail result (R-37; the Python check of R-40 was one way to get it and was not chosen, D-4, so the handover needs another runnable way). The before → after totals of each import.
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
- **P-9 Line endings and encoding.** A BOM makes the first header cell differ from `Report Date` (bytes `efbbbf`). Splitting on `\n` leaves `"120.45\r"` in the last field of a CRLF file. `fgetcsv` returns `[null]` for an empty line. `str_getcsv` drops a carriage return at the end of an unquoted field (`"a\r,b"` → `["a","b"]`) and reads `"1.00` and `"1.0"0` as `1.00` (run: `simulate4.php` G): hence V-11 and V-12, both checked on the line before it is split into fields. A quoted field with a comma is one field for a CSV parser and two for a split on commas. A CRLF test fixture committed to git comes back as LF (F-12): build such input inside the test.
- **P-10 Concurrent runs** (run: `conc.php`, two processes on one SQLite file). When each run starts its transaction with a write, the second waits and both commit; the last one wins and the day is whole. When each run reads first, the second fails at once with `database is locked`. Not verified on other databases: there two overlapping runs could interleave. The command reads the totals before it writes (I-8). If that read is inside the write transaction, an overlapping second run ends with this error instead of waiting: nothing is damaged, but it looks like a crash. The critic showed the same error caused by a dashboard request, which writes a session row (F-05), arriving between the read and the first write (critique remark 4; the critic's run, not mine).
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
  - A limit tested with one row at the limit says nothing about sums: my earlier case did exactly that. O4 and L3..L5 test the totals.
  - A replay test on untouched rows passes even if a replay writes nothing. E10 (a row changed by hand, then the replay) tells "written again" from "skipped".
  - The before → after line must be asserted from stored figures read before the write; read after it, E3 would print `18 / 3 / 169.70 -> 18 / 3 / 169.70`.
- **P-14 Submission hygiene (D-6: a public repository).** `.env` (it holds the app key), `vendor/` and the SQLite file are already ignored (F-12). Git records a mode-600 file as 100644 (run: scratch git repository), so F-17 does not travel. The stock `README.md` is to be replaced (D-6). `.github/`, `CHANGELOG.md` and `.styleci.yml` belong to the Laravel skeleton and are removed (D-8). Public means that all of `docs/` and `.claude/` is published, including the candidate's own words in `docs/01-grilling.md`.
- **P-15 Order of work.** R-29a says "before coding": `SPEC.md` has to exist in the history before the first line of the command.
- **P-17 Text from outside in the output** (the reviewer's runs, `docs/06-code-review.md` defect 1; not repeated by me). Laravel's `line()` gives the string to the console formatter: `<bg=1>` in a tracking code threw after the rows were stored, so the run exited 1 with the data changed; `<info>NB-A</info>` was printed as `NB-A`; ESC sequences reached the terminal and could erase the before → after line. The same holds for a problem text that quotes a field, for the path, and for a database message.
- **P-18 Sums.** Every stored value can be valid while a sum is not. Without V-13, ten rows of 999999999999999999 minor units on one day: the endpoint returns HTTP 500 and the read of the "before" totals fails with `integer overflow`, so no later file can replace the day (run H).

## 9. Questions for the candidate, and the decisions

There is no blocking question. The decisions, from `docs/01-grilling.md` (D-1..D-6, its section number in brackets) and from `docs/04-decisions.md` (D-7, D-8):

- **D-1 (1). The three hours.** Only the candidate's active time counts towards the three hours of R-14 and R-43. The working time of the agents does not. The handover states both figures. Confirmed at stage 4. Both files name the risk: the company may read the rule literally.
- **D-2 (2), D-3 (3). Reversed by D-7.** They asked for the delivery log and its override.
- **D-4 (4). Optional extension.** The sketch of R-41, not the Python check of R-40. Written after the core is done and reviewed.
- **D-5 (5). Basis of the sketch.** The two cases and the figures quoted in section 7. No other fact about the candidate is added.
- **D-6 (6). Form of the submission.** A public GitHub repository with the full history, `docs/` and `.claude/` included; the stock `README.md` is replaced by the project's own. Confirmed at stage 4, against the advice given there.
- **D-7. The last file imported wins for its days.** The delivery log and the override are not built. The command shows the totals of each day before and after. The order of deliveries stays an open business question in `SPEC.md`, and a delivery log is named in the handover as a condition for the year-long backfill.
- **D-8. The three skeleton paths are removed:** `.github/`, `CHANGELOG.md`, `.styleci.yml`.

Not decided by the candidate, recorded in `docs/04-decisions.md` as an inference of the main session: the quoting check (V-12 here) and the removal of the dev dependency `laravel/pint`. Not put to the candidate: the partner key; it stands as A-03 (`northbank-za`) and is asked of the company in `SPEC.md`.

## 10. Self-check

Verified by running (PHP 8.3.6, SQLite 3.45.1; scripts in `/tmp/reyo-analyst`, outside the repository and temporary):

- In the repository, read-only: `php artisan test --do-not-cache-result` (3 passed), `php artisan migrate:status`, `php artisan route:list`, `php artisan about`.
- On a scratch copy of the project with its own database: the HTTP probes of the endpoint (`php artisan serve` and curl); `schema.php`; `pitfalls.php` (P-1..P-9); `conc.php` (P-10); `assertexact.php` (F-08); throwaway commands and `ProbeTest` (F-19, P-13).
- `simulate4.php`, the binding reference: rules I-1..I-9 and V-1..V-12, last file wins, bodies read from the unchanged endpoint over HTTP. Its parts: A (E0..E7), B (E8, E9), C (M01..M34, T1..T7, the limits), D (E10), E (E11), F (E12), G (the `str_getcsv` probes). The earlier `simulate.php` and `simulate2.php` gave the same results for the cases they share.
- `simulate5.php`: `simulate4.php` with the rules tightened after the code review (V-5, V-13) and part H: L1..L5, O1..O4, C1..C9, the review's ten rows without the rule, and a reference of the printing rule. Parts A to F printed exactly what `simulate4.php` printed.
- `simulate3.php` and `simulate3b.php`: the withdrawn delivery log rules, kept only as the evidence behind section 5.6.
- `readings.py`: the four readings of A-01, the totals without unknown codes, and the out-of-order sequences, computed from the fixtures alone.
- A scratch git repository for F-12.
- The repository was unchanged by my runs: sha256 of all files outside `vendor/` and `.git/` compared before and after; the only differences are this file, `SPEC.md` and files written by others.

Not verified, and why:

- The worked examples come from a reference script that follows the rules of sections 5.1 and 5.2, not from the future command. They fix the expected outcomes; they do not prove any implementation.
- The reviewer's runs on the real command (console markup, control bytes, memory, overlapping imports): I ran my reference of the rules, not the command.
- Critique remark 4 (a dashboard request that makes an import fail with `database is locked`): the critic's run; I did not repeat it.
- Behaviour on MySQL or PostgreSQL (P-10, P-12): no server here.
- PHP 8.2, 8.4 and later: only 8.3.6 is installed. PHP 8.4 deprecates calling the CSV functions without an explicit escape argument; I know this from the PHP documentation, not from a run.
- The baseline commit and git state (F-20): git was not touched. `php artisan test` exactly as written was run only in the scratch copy; in the repository I added `--do-not-cache-result` so that no file changed.
- What the dashboard does with `"campaign":null`, which partner key it uses and what "enable" means: outside the repository (A-03, A-12, A-14).
- Behaviour with large files: nothing larger than five lines exists.
