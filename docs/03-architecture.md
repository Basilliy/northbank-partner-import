# 03. Architecture: Northbank ZA in Partners Summary

## State after stage 4

**Status.** Agreed by the candidate in round 2 (14.12, 16:06) and reworked after the critique and the candidate's decisions of 14.12, 17:07, without a new argument. Built on `docs/03-tech-spec.md` ("the spec") and the plan (`docs/02-plan.md`, attempt 5: steps 1 to 7, tasks F-n, tests T-n, output O-1..O-4). References R, F, A, I, V, P are those of `docs/01-analysis.md`.

**What it is.** One Artisan command and one class beside it. `northbank:import {file}` reads one file, validates all of it, and in one transaction replaces the stored rows of every day the file holds. The last file imported wins for its days. Exit 0 or 1. No new table.

**Removed after stage 4, and why.** The candidate decided "the last file wins" (`docs/04-decisions.md`, decision 1), so everything built for the delivery log is gone: the `DeliveryLog` class, the tables `partner_deliveries` and `partner_delivery_days`, `--override`, exit code 2, the "refused" and "replay" outcomes, the refused-import sequence, the state diagram of a delivery's life, the log part of the ERD and the four decisions about the log. The command contract shrank to one argument and two exit codes.

**Changed after the code review (14.12, `docs/06-code-review.md`; plan attempt 5), without a new argument.** Every output line is written raw through one method, and outside text goes through `NorthbankFile::printable()` (review defect 1). The lines of O-2 are built inside the transaction, so an exit other than 0 always means nothing changed. A caught failure is logged as a fixed text with context, not by `report($e)`. `NorthbankFile` also checks day totals (defect 2). `replaceDays` takes the days only. The class diagram now shows the code as it will be after the fixes (review remark 9). The failed-import sequence names a second overlap message.

**Aligned after the second code review (14.12, `docs/06-code-review-2.md`, `VERDICT: PASS`; plan attempt 6), without a new argument.** The class diagram and the signatures use the names of the code (`write`, `successLines`, `show`, `passesLimit`; review-2 remark 5). On a failed write the lines of O-4 come before the log entry, and an unwritable log adds a third line (G-1): the failed-import sequence and the activity diagram show it. Codes in the unassigned list also escape `,`, `(`, `)` (G-2).

## 1. Shape, and why two classes

| Component | File | Owns | Never does |
|---|---|---|---|
| `ImportNorthbankReport` | `app/Console/Commands/ImportNorthbankReport.php` | the readability check and the read of the file, the transaction (grouped "before" read, delete, insert, building the O-2 lines), raw writing of O-1..O-4, the log entry, the exit code | judge a field or a line; write a line through the console formatter |
| `NorthbankFile` | `app/Northbank/NorthbankFile.php` | BOM, line split, line checks, header, field rules, day totals, conversion, mapping NB-A 101 and NB-B 202, the partner key, grouping by day, `printable()` | touch the file system or the database, print |
| Endpoint (existing) | `routes/web.php` | `GET /reports/partners-summary` | is never changed |

**Is a second class still justified?** Only weakly, and I say so. No test would notice a merge: every behaviour is checked through the command and the endpoint. The requirement it serves is R-32 with I-2: "a malformed file must ... leave the previous report intact", and the whole file is validated before anything is written. `NorthbankFile` takes bytes and has no access to the database, so the command cannot obtain rows before the complete problem list exists; the order "validate everything, then write" is fixed by the structure, not only by T3.1. Second, the partner contract (R-20..R-26: header, date format, mapping, money) sits in one file, and the command keeps only the generic "replace whole days" work. The cost is one file and one call. The size does not decide it: the planner's dense prototype is 69 lines in all (33 for the command, 36 for parsing and formatting, `/tmp/reyo-planner/app`), so a readable single class would be about 180 lines, still readable. The plan fixes the two names ("Names"), and I keep them. Not there, because the smaller task does not need them: a service layer, value classes for rows, interfaces, a repository, configuration, a migration.

## 2. Component interaction

```mermaid
flowchart TB
    subgraph PEOPLE[People and outside systems]
        OP([Operator])
        CSV[/Northbank CSV file/]
        DASH([Dashboard])
        OPS([Operations])
        PORTAL[/Partner portal totals/]
    end
    subgraph APP[Laravel application]
        CMD[ImportNorthbankReport<br/>command]
        NF[NorthbankFile<br/>parse and validate]
        RT[Route closure<br/>routes/web.php, unchanged]
    end
    subgraph DB[SQLite database file]
        PR[(partner_reports)]
        SE[(sessions)]
    end
    LOG[/storage/logs/laravel.log/]
    OP -- "northbank:import file" --> CMD
    CSV -- bytes --> CMD
    CMD -- "stdout, exit 0 or 1" --> OP
    CMD -- bytes --> NF
    NF -- "rows by day, or problems" --> CMD
    CMD -- "before totals, delete, insert: one transaction" --> PR
    CMD -. "O-4 errors" .-> LOG
    DASH -- "GET partner, day" --> RT
    OPS -- "same GET, curl" --> RT
    RT -- "JSON data" --> DASH
    RT -- "SUM ... GROUP BY campaign" --> PR
    RT -- "a session row per request" --> SE
    OPS -. "compare daily sums" .-> PORTAL
```

The command is the only writer of Northbank rows; the unchanged route is the only reader for the dashboard. Both write to the same SQLite file, the route through its session row (F-05), which is why a dashboard request can make an import fail with `database is locked` (section 5). The diagram includes the people and outside systems, so no separate C4 context diagram is drawn.

## 3. Class diagram

```mermaid
classDiagram
    class ImportNorthbankReport {
        <<final>>
        #string signature = northbank:import file
        #string description
        +handle() int
        -replaceDays(array days) array
        -successLines(array days, array before) array
        -write(string line) void
        -format(array totals) string
    }
    class NorthbankFile {
        <<final>>
        +PARTNER = northbank-za
        +HEADER
        +CAMPAIGNS = NB-A 101, NB-B 202
        -QUOTING
        +array problems
        +array days
        +parse(string bytes)$ NorthbankFile
        +printable(string text)$ string
        -show(string value)$ string
        -passesLimit(array sums, string day, int column, int amount, int limit)$ bool
    }
    Command <|-- ImportNorthbankReport
    ImportNorthbankReport ..> NorthbankFile : parses with, printable
    ImportNorthbankReport ..> Log : one entry on a caught failure
```

`NorthbankFile` is a value: built once by `parse`, read-only after; `printable()` and `show()` are pure functions on text, and `passesLimit()` keeps the running day totals while `parse` reads (limits 2147483647 and 999999999999999999, written as literals). The command extends Laravel's `Command` and keeps no state between runs. The members are those of the code in the repository after attempt 5; G-1 and G-2 change the bodies of `handle()` and `successLines()`, not the members. Signatures where precision matters (PHP 8.2: constants without types, `readonly` properties):

```php
// NorthbankFile. $problems: list<string>, the plan's texts, in line order; empty <=> $days is usable.
// $days: array<'YYYY-MM-DD', list<array{partner, day, code, campaign: ?int, registrations,
//   first_deposits, commission_minor}>>, days ascending, rows in file order: ready for insert().
private function __construct(public readonly array $problems, public readonly array $days) {}
public static function parse(string $bytes): self;
public static function printable(string $text): string;  // rule P: 0x20..0x7E except \ as is, other bytes as \xHH
private static function show(string $value): string;      // a value in a problem text: cut at 60 bytes + '...', printable
// ImportNorthbankReport. Both run inside DB::transaction(): $before = replaceDays($days); return successLines($days, $before).
private function replaceDays(array $days): array;                 // "before" totals per day
private function successLines(array $days, array $before): array; // list<string>, the lines of O-2
private function write(string $line): void;  // $this->output->writeln($line, OutputInterface::OUTPUT_RAW)
```

`replaceDays` runs three kinds of statement in this order and nothing between them: grouped reads of `partner_reports` for `partner = 'northbank-za'` and `day IN (...)`, deletes with the same filter, both 100 days per statement, then inserts of 100 rows per statement (spec section 4: no statement binds more than 700 values). `successLines` then builds every line of O-2, each unassigned code through `printable()` and then with `,` `(` `)` as `\x2C` `\x28` `\x29` (G-2). After the commit `handle()` only passes the returned lines to `write()`.

## 4. Sequence: a successful import

`fixtures/replacement.csv` after `fixtures/initial.csv` (E3, T2.1): 2026-06-02 is corrected.

```mermaid
sequenceDiagram
    actor OP as Operator
    participant CMD as ImportNorthbankReport
    participant NF as NorthbankFile
    participant DB as SQLite
    OP->>CMD: northbank:import fixtures/replacement.csv
    CMD->>CMD: is_file, is_readable, file_get_contents
    CMD->>NF: parse(bytes)
    NF-->>CMD: days {2026-06-02: 3 rows}, no problems
    CMD->>DB: BEGIN
    CMD->>DB: SELECT day, SUM(...) WHERE partner, day IN (2026-06-02) GROUP BY day
    CMD->>DB: DELETE WHERE partner, day IN (2026-06-02)
    CMD->>DB: INSERT 3 rows
    CMD->>CMD: successLines, codes through printable and the list escapes
    CMD->>DB: COMMIT
    CMD-->>OP: out, raw: O-2 "Imported. Rows: 3. Reporting days: 1."
    CMD-->>OP: out, raw: 2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70, exit 0
```

Everything between `BEGIN` and `COMMIT` is one step (I-4), the lines are ready before `COMMIT`, and after it nothing is left that can fail except writing bytes: the operator never reads "Imported" for a write that was rolled back, and an exit other than 0 never follows a commit (review defects 1 and 2, remark 1). O-1 (`write`, the argument through `printable`) comes first and is left out. A replay and an older file take exactly this path: a replay prints equal figures on both sides of the arrow, and `initial.csv` after `replacement.csv` prints `18 / 3 / 169.70 -> 18 / 4 / 193.45` and wins (T2.6). The refused-import sequence no longer exists: no import is refused for being older.

## 5. Sequence: a failed import

Three ways: the file is malformed (T3.1); the write fails (T2.5); another writer holds the lock, here a dashboard request (critique remark 4; spec run p12).

```mermaid
sequenceDiagram
    actor OP as Operator
    participant CMD as ImportNorthbankReport
    participant NF as NorthbankFile
    participant DB as SQLite
    participant LOG as laravel.log
    participant DASH as Dashboard request
    OP->>CMD: northbank:import file
    CMD->>NF: parse(bytes)
    alt malformed
        NF-->>CMD: problems ["line 4, Net Commission (ZAR): ..."]
        CMD-->>OP: O-3 "Malformed file: 1 problem(s). Nothing was changed.", exit 1
    else valid, the write fails
        NF-->>CMD: days, no problems
        CMD->>DB: BEGIN, SELECT before totals
        CMD->>DB: DELETE, INSERT
        DB-->>CMD: QueryException (forced write failure, no such table)
        CMD->>DB: ROLLBACK
        CMD-->>OP: O-4 "Import failed: " and the message through printable, "Nothing was changed."
        CMD->>LOG: Log error, fixed text and four context keys, in its own try
        opt the log cannot be written
            LOG-->>CMD: exception
            CMD-->>OP: The failure could not be written to the application log.
        end
        CMD-->>OP: exit 1
    else valid, a session write takes the lock first
        NF-->>CMD: days, no problems
        CMD->>DB: BEGIN, SELECT before totals (shared lock)
        DASH->>DB: INSERT INTO sessions (takes the write lock, waits to commit)
        CMD->>DB: DELETE
        DB-->>CMD: database is locked
        CMD->>DB: ROLLBACK
        DB-->>DASH: session row committed
        CMD-->>OP: O-4 "Import failed: ... database is locked ...", "Nothing was changed."
        CMD->>LOG: Log error, as in the branch above
        CMD-->>OP: exit 1
    end
```

A malformed file never reaches the database. A failure inside the transaction is the only exception the command catches, and the rollback restores the day (P-8), so `Nothing was changed.` is true in all three branches. The two lines of O-4 are written before the log entry: an unwritable log cannot take them away, and its failure adds one fixed line (plan G-1; second review remark 1). The third branch is the same for an overlapping import (spec run p4); the remedy is to run the command again. The reviewer saw a second message in that situation, `cannot rollback - no transaction is active`, for a 1,000,000-row import under ten requests a second: SQLite can roll back by itself on some errors, and Laravel's own rollback then throws (spec section 5); nothing was changed either.

## 6. Sequence: the dashboard reads the endpoint

```mermaid
sequenceDiagram
    participant DASH as Dashboard
    participant WEB as web middleware group
    participant RT as Route closure
    participant DB as SQLite
    DASH->>WEB: GET /reports/partners-summary?partner=northbank-za&day=2026-06-02
    WEB->>DB: session row (SESSION_DRIVER=database, F-05)
    WEB->>RT: request
    RT->>RT: validate partner string, day Y-m-d
    RT->>DB: SELECT campaign, SUM(...) WHERE partner, day GROUP BY campaign ORDER BY campaign
    DB-->>RT: null 2 0 -75, 101 11 2 12045, 202 5 1 5000
    RT-->>DASH: 200 {"data": [...]} (J-02-CORRECTED)
```

The endpoint reads `partner_reports` only, so what the dashboard shows is exactly the rows the last import left. A request during an import sees the day before the import's commit, never a half-replaced day (spec run p10). The session write is drawn because it is the dashboard's only effect on an import (section 5).

## 7. State: a reporting day in the report (one partner, one day, as the endpoint shows it)

```mermaid
stateDiagram-v2
    [*] --> Empty
    Empty --> Current: an imported file holds the day
    Current --> Current: an imported file holds the day (newer, older or the same)
    Current --> Drifted: rows changed by hand (A-30)
    Drifted --> Current: an imported file holds the day
    note right of Current
        rows = the rows of the last file imported that holds the day
        malformed or failed import: nothing changes, in any state
    end note
```

`Current` means "equal to the last file imported for this day", not "equal to the latest file the partner sent": the system cannot tell the two apart (`SPEC.md`, question 1), and only the before and after line shows the change. There is no state "partly replaced" (one transaction), and a day never returns to `Empty` (A-19).

**The life of a delivery is now trivial**, so it has no diagram: an import is either applied as a whole or leaves nothing, and nothing about it is stored. The activity diagram below shows every path of a run.

## 8. Activity: the import command, from the file to the exit code

```mermaid
flowchart TD
    A([start: file argument]) --> B{is_file and is_readable?}
    B -- no --> X1[O-3 Cannot read the file] --> E1([exit 1])
    B -- yes --> C[read bytes]
    C --> D[NorthbankFile::parse:<br/>BOM, lines, CR check, quoting check,<br/>header, fields, pairs, day totals]
    D --> P{problems?}
    P -- yes --> X2[O-3 Malformed file, every problem] --> E1
    P -- no --> T[BEGIN transaction]
    T --> S[read before totals of all days,<br/>100 days per query]
    S --> W[DELETE rows of those days, 100 days per statement,<br/>INSERT the file's rows, 100 rows per statement]
    W --> L[build the O-2 lines: before -> after per day,<br/>unassigned codes through printable]
    L --> CM[COMMIT]
    CM --> X3[write the O-2 lines raw] --> E0([exit 0])
    S -. database error .-> RB[ROLLBACK]
    W -. "database error, locked, cannot rollback" .-> RB
    L -. error .-> RB
    RB --> X4[O-4 Import failed, message through printable,<br/>Nothing was changed]
    X4 --> LG{Log::error, fixed text and<br/>four context keys: written?}
    LG -- yes --> E1
    LG -- "no, it threw" --> X5[The failure could not be written<br/>to the application log.] --> E1
    L -. "PHP fatal error, memory" .-> F([exit 255, SQLite rolls back])
```

The order fixes three rules: validation before any database access (I-2), the "before" read inside the transaction and right before the delete (plan output contract; spec section 5), every line built before the commit and written after it. O-1 is printed first on every path and is left out of the diagram. Every write is raw; the problems of O-3 already carry outside text through `printable()`. A PHP fatal error inside the transaction (the memory limit) ends the process before `COMMIT`: exit 255 and nothing stored (plan, review remark 1).

## 9. ERD

```mermaid
erDiagram
    partner_reports {
        integer id PK
        varchar partner UK "unique partner, day, code"
        date day UK "text YYYY-MM-DD"
        varchar code UK "stored as delivered"
        integer campaign "nullable, NULL is unassigned"
        integer registrations
        integer first_deposits
        integer commission_minor
    }
```

**The ERD is now trivial:** one existing table, unchanged (A-14), with no relation; it is kept to show the key that all three statements of `replaceDays` and the endpoint's filter use by its first two columns. Nothing records which file gave a day its figures; that is the delivery log the handover names as unfinished.

## 10. Decisions that are hard to change (ADR)

No RFC: nothing in this document is disputed.

**ADR-1. No stored state about deliveries.** Context: the candidate chose "the last file imported wins" (decision 1); a file carries no date or number (A-22). Decision: the command stores report rows only. Consequences: once a backfill is loaded this way, which file gave a day its figures cannot be recovered from the database; the handover's `tee -a imports.log` is the only record. A delivery log added later is additive (new tables, `partner_reports` untouched) but starts with no history.

**ADR-2. The command contract: `northbank:import {file}`, exit 0 or 1 (255 for a PHP fatal error), output lines O-1..O-4, outside bytes shown as `\xHH`.** Context: operators and any backfill loop read them. Consequences: changing a line, a code or the escaping breaks their scripts; additions go at the end. Exit 1 also covers a crash and a usage error (F-19). Any exit other than 0 means nothing changed.

**ADR-3. Whole days are deleted and inserted, never updated in place.** Context: A-01, the only reading that matches the portal. Consequences: row `id`s change on every import (I-6); nothing may refer to them. The endpoint never shows them (F-02).

## 11. Alternatives considered

- **One class: everything in the command.** Meets every test. Rejected only because the separation fixes "validate everything, then write" by structure (section 1). **`NorthbankFile` also reads the file, or writes the rows.** Rejected: it would gain the file system or the database and lose that property.
- **A service layer** (an importer service, row classes, a repository) or **a general partner import** (an interface per partner, a registry). Rejected: nothing reuses them, one partner exists, and the exercise is "three hours of work in an existing reporting flow" (R-04, R-14).

## 12. Weak points

1. The second class rests on a structural argument, not on a test (section 1).
2. Rows are arrays with shapes in comments; a wrong key is found only by a test.
3. An older file silently wins except for its before and after line (ADR-1; `SPEC.md`, question 1).
4. A year-long file is one transaction: readers are not blocked, but any writer during it, a dashboard request included, can make it fail (section 5).
5. A hand edit is invisible until the day is imported again (`Drifted`); rows from other sources can overflow a day's sum. The O-2 lines are built under the write lock; the log entry has no stack trace (spec weak points).

## 13. Differences

None with the plan's decisions or the code; the log entry's four context keys are in spec section 5.

## Rendering

Each Mermaid block was extracted to `/tmp/reyo-architect/mmd/arch-NN.mmd` and rendered with `mmdc -i arch-NN.mmd -o arch-NN.svg` (mermaid-cli 11.16.0): all eight rendered with exit code 0 (the class, success-sequence, failed-sequence and activity diagrams again after the code review) and no syntax error, and each was also rendered to PNG and looked at. A `;` inside a sequence message ends the statement in Mermaid, so the messages use commas. GitHub's renderer was not checked; only `flowchart`, `sequenceDiagram`, `stateDiagram-v2`, `classDiagram` and `erDiagram` are used.
