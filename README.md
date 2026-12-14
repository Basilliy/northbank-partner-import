# Northbank ZA in Partners Summary

A Laravel 12 project with one Artisan command, `northbank:import`, that loads a Northbank ZA Affiliate Report (a CSV file) into the `partner_reports` table under the partner key `northbank-za`. The existing endpoint `GET /reports/partners-summary?partner=northbank-za&day=YYYY-MM-DD` then serves it to the dashboard, unchanged.
The agreed behaviour, the acceptance checks and the open business questions are in [SPEC.md](SPEC.md). The runbook for Operations is in [HANDOVER.md](HANDOVER.md).
The optional extension, a sketch of how to measure a reporting bottleneck and decide whether ClickHouse or a Rust worker would help, is in [docs/sketch-reporting-bottleneck.md](docs/sketch-reporting-bottleneck.md).

## Requirements and setup

PHP 8.2 or newer with the extensions Laravel 12 requires and PDO SQLite; Composer 2, which needs the PHP `zip` extension or the `unzip` command.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan test
```
`.env.example` sets `APP_DEBUG=true`; set it to `false` on any machine others can reach.

## The command

```sh
php artisan northbank:import {file}
```

`{file}` is the path of one Northbank CSV file, as typed (relative to the current directory or absolute). There are no options.

- Exit code 0: the file was imported. Any other exit code means that nothing was changed. Exit code 1: the file was refused or the write failed; it also covers a crash or a usage error, for example a missing argument. Exit code 255: PHP itself stopped, for example at its memory limit (a year of 146,000 rows needs more than 128M and passes with 256M).
- All messages go to standard output. Text taken from the file or from the path is printed with every byte outside printable ASCII, and the backslash, as `\xHH`; in the list of unassigned codes a comma and parentheses inside a code are shown as `\x2C`, `\x28` and `\x29` as well. The command writes its lines raw, so nothing in them is read as markup or as a terminal command.
- Every day line shows `registrations / first deposits / commission in ZAR`, the totals of the stored rows of that day before the import, then `->`, then the totals the file wrote.

Import of `fixtures/initial.csv` into an empty database:

```
Northbank ZA (northbank-za): fixtures/initial.csv
Imported. Rows: 4. Reporting days: 2.
  2026-06-02  0 / 0 / 0.00 -> 18 / 4 / 193.45
  2026-06-03  0 / 0 / 0.00 -> 4 / 0 / 0.00
Unassigned tracking codes: NB-OLD (2026-06-02)
```

A malformed file lists every problem it can find and changes nothing:

```
Northbank ZA (northbank-za): bad.csv
Malformed file: 3 problem(s). Nothing was changed.
  line 2, Net Commission (ZAR): not an amount with exactly two decimals: "12.3"
  line 3, Report Date: not a real DD/MM/YYYY day: "31/02/2026"
  line 3, Sign Ups: not a whole number from 0 to 2147483647: "x"
```

## The rule: the last file wins

For every reporting day in a file, all stored Northbank rows of that day are replaced by the rows of the file, all or nothing. Other days and other partners are not touched. Importing the same file again is safe: its days are written again. A file carries no date or number, so the command cannot know which delivery is newer: an older file imported again brings its figures back and is not stopped. The before and after line is the sign of it. Imported after `fixtures/replacement.csv`, `fixtures/initial.csv` prints

```
Northbank ZA (northbank-za): fixtures/initial.csv
Imported. Rows: 4. Reporting days: 2.
  2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45
  2026-06-03  4 / 0 / 0.00 -> 4 / 0 / 0.00
Unassigned tracking codes: NB-OLD (2026-06-02)
```

## What is malformed and what is accepted

A file is malformed, exit 1, if:

- it is missing, unreadable, empty or has no data rows;
- its header is not exactly `Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)`;
- a row does not have five fields, or a field has broken CSV quoting or a line break inside quotes;
- a date is not a real `DD/MM/YYYY` day;
- a count is not 1 to 10 digits with a value up to 2147483647;
- a commission is not an optional `-`, 1 to 16 digits, a point and two digits;
- a tracking code is empty, longer than 255 bytes, or begins or ends with a space or an ASCII control character;
- on one reporting day the sign-ups or the first depositors add up to more than 2147483647, or the commissions, added without their signs, to more than 9999999999999999.99;
- a day and code occur twice;
- a carriage return appears outside a CRLF line ending.

CRLF line endings, a byte order mark, a missing final newline, empty lines and correctly quoted fields without a line break inside are accepted. Text taken from the file or from its path is printed with every byte outside printable ASCII, and the backslash, as `\xHH`; in the list of unassigned codes a comma and parentheses inside a code are printed as `\x2C`, `\x28` and `\x29` as well.

## How this was made

The work went through stages, each with its own agent and a written result: analysis, a questionnaire for the candidate, plan, technology and architecture, critique, code, review. The results are in `docs/`, the agents' instructions in `.claude/agents/`, and `docs/worklog.md` is the log.

| Measure | Time |
|---|---|
| Candidate's active time | 1 h 17 min, the candidate's own figure (`docs/06-decisions.md`) |
| Working time of the AI agents | About 4 h 20 min: the sum of the agents' intervals in `docs/worklog.md` before the fourth review. The session that started the agents is not timed |

The three hours of the exercise were counted on the candidate's active time only. The history was rewritten twice before publication, each time on the candidate's decision, to take out of earlier commits words about the candidate that are not about the exercise; `docs/commit-names.md` says what was done and maps the commit names used in earlier documents to the present ones. `laravel/pint` was removed from the dev dependencies because the locked version needs PHP 8.3 and the exercise says PHP 8.2+.
