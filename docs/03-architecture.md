# 03. Architecture: Northbank ZA in Partners Summary

Stage 3, round 2. **Status: agreed by the candidate on 14.12 at 16:06 (Kyiv time), without objections, as proposed.** The record is in `docs/03-arch-debate.md`, entry 2.

Built on the agreed technology (`docs/03-tech-spec.md`, "the spec") and on the plan (`docs/02-plan.md`, its data model, output contract O-1..O-6 and tests T-n). Other references as in the spec: R, F, A, I, V, L, W from `docs/01-analysis.md`. Every diagram below was rendered with `mmdc` 11.16.0 (section "Rendering"). Names of tables and fields are those of the plan's data model, unchanged.

## 1. Shape in one paragraph

Three new classes and one migration, nothing else in `app/`. `NorthbankFile` turns bytes into rows grouped by reporting day, or into a list of problems; it touches no file and no database. `DeliveryLog` owns the two log tables: it computes fingerprints, judges each day of a file against the log and records an accepted delivery. `ImportNorthbankReport`, the Artisan command, does the input and output: it reads the file, calls the two classes, runs the one transaction, replaces the rows of `partner_reports`, prints and returns the exit code. The endpoint, the starter table and the starter test are not touched; they are shown only to make the data flow complete.

| Component | File | Owns | Never does |
|---|---|---|---|
| `ImportNorthbankReport` | `app/Console/Commands/ImportNorthbankReport.php` | the file system read, the transaction, `partner_reports` writes and "before" totals, all output, the exit code | parse a field, compute a fingerprint |
| `NorthbankFile` | `app/Northbank/NorthbankFile.php` | header, fields, quoting check, conversion, mapping NB-A 101 and NB-B 202, the partner key | read a file, query the database |
| `DeliveryLog` | `app/Northbank/DeliveryLog.php` | `partner_deliveries`, `partner_delivery_days`, fingerprint, day states L-5 | touch `partner_reports`, print |
| Endpoint (existing) | `routes/web.php` | `GET /reports/partners-summary` | is never changed |

## 2. Component interaction

```mermaid
flowchart LR
    OP([Operator]) -- "php artisan northbank:import file [--override]" --> CMD
    CSV[/Northbank CSV file/] -- bytes --> CMD
    subgraph APP[Laravel application]
        CMD[ImportNorthbankReport<br/>command]
        NF[NorthbankFile<br/>parse and validate]
        DL[DeliveryLog<br/>judge and record]
        RT[Route closure<br/>routes/web.php, unchanged]
    end
    subgraph DB[SQLite database file]
        PR[(partner_reports)]
        PD[(partner_deliveries)]
        PDD[(partner_delivery_days)]
    end
    CMD -- "bytes" --> NF
    NF -- "rows by day, or problems" --> CMD
    CMD -- "days of the file" --> DL
    DL -- "state of each day" --> CMD
    DL -- "read history, insert delivery" --> PD
    DL -- "read history, insert days" --> PDD
    CMD -- "before totals, delete and insert whole days" --> PR
    CMD -- "text on stdout, exit 0, 1 or 2" --> OP
    CMD -. "O-6 errors" .-> LOG[/storage/logs/laravel.log/]
    DASH([Dashboard]) -- "GET partner, day" --> RT
    OPS([Operations]) -- "curl, same GET" --> RT
    RT -- "SUM ... GROUP BY campaign" --> PR
    RT -- "JSON data" --> DASH
    OPS -. "compare daily sums" .-> PORTAL[/Partner portal totals/]
```

The only writer of Northbank rows and of the log is the command, and the only reader of `partner_reports` for the dashboard is the unchanged route. The log has no consumer other than the command and the handover's `tinker` query, so it needs no API. This is the whole context as well (people, outside systems), so no separate C4 context diagram is drawn.

## 3. Class diagram

```mermaid
classDiagram
    class ImportNorthbankReport {
        <<final>>
        #string signature = northbank:import file --override
        -REFUSED = 2
        +handle() int
        -apply(NorthbankFile file, string fileName, string sha256, bool override) array
        -totals(array days) array
        -replaceDays(array days) void
        -printOutcome(array outcome) void
        -printProblems(array problems) void
    }
    class NorthbankFile {
        <<final>>
        +PARTNER = northbank-za
        +HEADER
        +CAMPAIGNS = NB-A 101, NB-B 202
        +array problems
        +array days
        +parse(string bytes)$ NorthbankFile
    }
    class DeliveryLog {
        <<final>>
        +NEW, UNCHANGED, CORRECTION, SUPERSEDED
        -string partner
        +fingerprint(array rows)$ string
        +judge(array days) array
        +record(string fileName, string sha256, bool isOverride, array verdicts) int
    }
    Command <|-- ImportNorthbankReport
    ImportNorthbankReport ..> NorthbankFile : parses with
    ImportNorthbankReport ..> DeliveryLog : judges and records with
    DeliveryLog ..> NorthbankFile : row shape
```

`NorthbankFile` is a value: built once by `parse`, read-only after. `DeliveryLog` gets the partner in its constructor (A-31) and keeps no state between calls, so a retry of the transaction (the spec's alternative in section 5) could be added later without changing it. Rows and verdicts are arrays with documented shapes, not classes: the agreed layout has three files. Signatures where precision matters (PHP 8.2: constants without types, `readonly` properties):

```php
// NorthbankFile. $days: array<'YYYY-MM-DD' ascending, list<array{day, code, campaign: ?int, registrations,
//   first_deposits, commission_minor}>>, rows in file order; $problems: list<string>, empty <=> $days usable
private function __construct(public readonly array $problems, public readonly array $days) {}
public static function parse(string $bytes): self;
// DeliveryLog. judge returns array<day, array{state, fingerprint, latest: ?stdClass (id, accepted_at, file_name)}>,
//   latest = the entry with the highest delivery id for the day; fingerprint = SHA-256 of the plan's text
public function __construct(private readonly string $partner) {}
public static function fingerprint(array $rows): string;
public function judge(array $days): array;
public function record(string $fileName, string $sha256, bool $isOverride, array $verdicts): int;
```

`judge` reads with one query for all days of the file: `partner_delivery_days` joined to `partner_deliveries` on `delivery_id`, `partner = ?`, `day IN (...)`, ordered by `delivery_id`. State per day: no entry, `new`; fingerprint of the highest id equal, `unchanged`; equal to any earlier entry, `superseded`; otherwise `correction` (plan step 4). `record` writes one `partner_deliveries` row and one `partner_delivery_days` row per day, `displaced_delivery_id` = `latest.id` for `correction` and `superseded`, NULL otherwise.

## 4. Sequence: a successful import (`replacement.csv` after `initial.csv`, W1.2: 2026-06-02 a correction)

```mermaid
sequenceDiagram
    actor OP as Operator
    participant CMD as ImportNorthbankReport
    participant NF as NorthbankFile
    participant DL as DeliveryLog
    participant DB as SQLite
    OP->>CMD: northbank:import fixtures/replacement.csv
    CMD->>CMD: is_file, is_readable, file_get_contents, sha256
    CMD->>NF: parse(bytes)
    NF-->>CMD: days {2026-06-02: 3 rows}, no problems
    CMD->>DB: BEGIN
    CMD->>DL: judge(days)
    DL->>DB: SELECT history of 2026-06-02 for northbank-za
    DL-->>CMD: 2026-06-02 correction, latest = delivery 1
    CMD->>DB: SELECT day, SUM(...) before
    CMD->>DB: DELETE rows of northbank-za, 2026-06-02, INSERT 3 rows
    CMD->>DL: record(file, sha256, false, verdicts)
    DL->>DB: INSERT partner_deliveries, partner_delivery_days
    DL-->>CMD: delivery 2
    CMD->>DB: COMMIT
    CMD-->>OP: O-2 "Accepted as delivery 2", 18 / 4 / 193.45 -> 18 / 3 / 169.70, exit 0
```

Everything between `BEGIN` and `COMMIT` is one step (I-4, L-7), and the output comes after `COMMIT`, so the operator never reads "Accepted" for a write that was rolled back. A replay follows the same path without `record`: rows are rewritten (I-6, T2.4), no log row, O-3, exit 0.

## 5. Sequence: a refused import (`initial.csv` after both deliveries, W1.3)

```mermaid
sequenceDiagram
    actor OP as Operator
    participant CMD as ImportNorthbankReport
    participant NF as NorthbankFile
    participant DL as DeliveryLog
    participant DB as SQLite
    OP->>CMD: northbank:import fixtures/initial.csv
    CMD->>NF: parse(bytes)
    NF-->>CMD: days {2026-06-02, 2026-06-03}, no problems
    CMD->>DB: BEGIN
    CMD->>DL: judge(days)
    DL->>DB: SELECT history of both days
    DL-->>CMD: 02 superseded (latest 2), 03 unchanged (latest 1)
    CMD->>DB: SELECT day, SUM(...) before
    CMD->>DB: COMMIT, nothing written (a superseded day, no --override: refused)
    CMD-->>OP: O-4 "Refused", delivery 2, now 18 / 3 / 169.70, this file 18 / 4 / 193.45, exit 2
```

The refusal is decided inside the transaction that would have written, so no other run can change the log between the check and the decision (I-9). With `--override` the same call continues as in section 4 and `record` gets `isOverride = true`.

## 6. Sequence: a failed import (malformed, T3.1; or a failed write, T2.5, T4.6)

```mermaid
sequenceDiagram
    actor OP as Operator
    participant CMD as ImportNorthbankReport
    participant NF as NorthbankFile
    participant DL as DeliveryLog
    participant DB as SQLite
    OP->>CMD: northbank:import broken.csv
    CMD->>NF: parse(bytes)
    alt malformed
        NF-->>CMD: problems ["line 4, Net Commission (ZAR): ..."]
        CMD-->>OP: O-5 "Malformed file: 1 problem(s). Nothing was changed.", exit 1
    else valid, the write fails
        NF-->>CMD: days, no problems
        CMD->>DB: BEGIN
        CMD->>DL: judge(days)
        DL-->>CMD: states
        CMD->>DB: DELETE, INSERT rows
        DB-->>CMD: QueryException (forced write failure, locked, no such table)
        CMD->>DB: ROLLBACK, then report(exception) to laravel.log
        CMD-->>OP: O-6 "Import failed: ...", "Nothing was changed.", exit 1
    end
```

A malformed file never reaches the database, with or without `--override` (L-6). A failure inside the transaction is the only exception the command catches; it rolls back rows and log together (L-10), so `Nothing was changed.` is true in both branches.

## 7. Sequence: the dashboard reads the endpoint

```mermaid
sequenceDiagram
    participant DASH as Dashboard
    participant WEB as web middleware group
    participant RT as Route closure
    participant DB as SQLite
    DASH->>WEB: GET /reports/partners-summary?partner=northbank-za&day=2026-06-02
    WEB->>RT: request, session started (F-05)
    RT->>RT: validate partner string, day Y-m-d
    RT->>DB: SELECT campaign, SUM(registrations), SUM(first_deposits), SUM(commission_minor) WHERE partner, day GROUP BY campaign ORDER BY campaign
    DB-->>RT: null 2 0 -75, 101 11 2 12045, 202 5 1 5000
    RT-->>DASH: 200 {"data": [...]} (J-02-CORRECTED)
```

The endpoint reads `partner_reports` only; it never sees the log, so every guarantee about what the dashboard shows comes from the rows the command leaves (L-11). A request during an import sees the state before or after the import's transaction, never a half-replaced day: run p10 (a writer holds a transaction with the day's rows deleted; a reader in another process saw the old row at 0.00 s and 1.01 s, the new one after the commit).

## 8. State: the life of a delivery

```mermaid
stateDiagram-v2
    [*] --> Read: command started with a file
    Read --> Failed: unreadable or malformed
    Read --> Judged: valid, inside the transaction
    Judged --> Refused: a day superseded, no --override
    Judged --> Replay: every day unchanged, rows rewritten, no log row
    Judged --> Writing: a day new or a correction, or --override with a day superseded
    Writing --> Failed: database error, rollback
    Writing --> Recorded: commit
    state Recorded {
        [*] --> LatestForAll
        LatestForAll --> LatestForSome: a later delivery holds one of its days
        LatestForSome --> LatestForNone: later deliveries hold all its days
        LatestForAll --> LatestForNone: a later delivery holds all its days
    }
    Failed --> [*]
    Refused --> [*]
    Replay --> [*]
```

Only `Recorded` leaves a trace: one `partner_deliveries` row and its `partner_delivery_days` rows, never changed afterwards (L-11). Inside `Recorded` the state is derived, not stored: whether the delivery still has the highest id for a day is a query, which is why the log needs no status column and no update. `Failed`, `Refused` and `Replay` leave no row (A-25, A-26).

## 9. State: a reporting day in the report (one partner, one day, as the endpoint shows it)

```mermaid
stateDiagram-v2
    [*] --> Empty
    Empty --> Current: accepted file holds the day (new)
    Current --> Current: accepted file or replay holds the day
    Current --> Drifted: rows changed by hand (A-30)
    Drifted --> Current: accepted file or replay holds the day
    note right of Current
        rows = figures of the latest delivery of the day (L-11)
        correction, unchanged, replay, --override: whole day rewritten
        refused or failed run: nothing changes, in any state
    end note
```

`Current` means the rows are exactly the figures of the latest delivery holding the day (L-11); every path of the command keeps or restores that, whether the day's figures change (correction, `--override`) or not (unchanged, replay). The report has no state "partly replaced": the delete and insert of a day are inside one transaction. A day cannot go back to `Empty` (A-19): no file says "this day has no rows".

## 10. Activity: the import command, from the file to the exit code

```mermaid
flowchart TD
    A([start: file argument, --override]) --> B{is_file and is_readable?}
    B -- no --> X1[O-5 Cannot read the file] --> E1([exit 1])
    B -- yes --> C[read bytes, sha256]
    C --> D[NorthbankFile::parse]
    D --> P{problems?}
    P -- yes --> X2[O-5 Malformed file, every problem] --> E1
    P -- no --> T[BEGIN transaction]
    T --> J[DeliveryLog::judge every day]
    J --> S[read before totals per day]
    S --> Q{a day superseded?}
    Q -- "yes, no --override" --> R[refused: write nothing, COMMIT] --> X3[O-4 Refused] --> E2([exit 2])
    Q -- "no, or --override" --> W[DELETE and INSERT rows of every day]
    W --> U{every day unchanged?}
    U -- yes --> X4[COMMIT, O-3 Replay] --> E0([exit 0])
    U -- no --> L[DeliveryLog::record, is_override when used and needed]
    L --> X5[COMMIT, O-2 Accepted as delivery n] --> E0
    W -. database error .-> RB[ROLLBACK, report to laravel.log]
    L -. database error .-> RB
    J -. database error .-> RB
    RB --> X6[O-6 Import failed, Nothing was changed] --> E1
```

The order fixes three rules: validation before any database access (I-2, L-6), judgement before any write (I-9), output after commit. Exit 2 has one source only, the refusal; every other failure is 1 (plan "Names").

## 11. ERD

```mermaid
erDiagram
    partner_deliveries ||--|{ partner_delivery_days : "delivery_id"
    partner_deliveries |o--o{ partner_delivery_days : "displaced_delivery_id"
    partner_delivery_days }o..o{ partner_reports : "same partner and day, no foreign key"
    partner_reports {
        integer id PK
        varchar partner UK "unique partner, day, code"
        date day UK
        varchar code UK
        integer campaign "nullable, NULL is unassigned"
        integer registrations
        integer first_deposits
        integer commission_minor
    }
    partner_deliveries {
        integer id PK "delivery number, order of acceptance"
        varchar partner
        text file_name "audit only"
        varchar file_sha256 "audit only"
        tinyint is_override
        datetime accepted_at "UTC, display only"
    }
    partner_delivery_days {
        integer id PK
        integer delivery_id FK,UK "unique day, delivery_id"
        date day UK
        varchar fingerprint "SHA-256 of the day's figures"
        integer displaced_delivery_id FK "nullable"
    }
```

Types are those SQLite reports for the migration (spec, run p3 and p6). `partner_reports` is the starter table, unchanged (A-14); the dotted line is the relation that L-11 keeps by transaction, not by a key, because the starter table has no column for one. Both foreign keys restrict deletion and SQLite enforces them (spec, run p3); the log is append-only.

## 12. Decisions that are hard to change (ADR)

No RFC: nothing in this proposal is disputed yet; one is added if the argument leaves a point open.

**ADR-1. The delivery log lives in the same database as the report and is written in the same transaction.** Context: L-11 needs rows and log to agree after any failure. Decision: two tables next to `partner_reports`, one `DB::transaction()`. Consequences: a second database, a file or a cache cannot hold the log; moving the report to another store moves the log with it.

**ADR-2. The fingerprint formula is frozen.** Context: stored fingerprints are compared with new ones forever. Decision: the text of the plan's data model, SHA-256, without campaign, order or bytes (L-3, A-29). Consequences: any change of the formula, the integer format or the code ordering makes every old file look like a correction and lets it through. A future change needs a version column or a recomputation of the stored fingerprints, never an edit in place.

**ADR-3. Delivery order is the `id` of `partner_deliveries`.** Context: files carry no date or sequence (A-22). Decision: higher id is later; `accepted_at` is for display only. Consequences: the order of the first load of a backfill is decided by people before it starts (W5); copying the log between databases must keep the ids.

**ADR-4. `partner_reports` is not linked to deliveries.** Context: the starter table and the endpoint stay unchanged (A-14, R-35). Decision: no `delivery_id` on report rows; the latest delivery of a day is found from the log. Consequences: a hand edit of rows is not noticed (A-30, state `Drifted`); a later check of rows against the log needs the figures again, not only the fingerprint.

**ADR-5. The command contract: name, option, exit codes and output lines.** Context: operators and a backfill loop depend on them (6.2). Decision: `northbank:import {file} {--override}`, exit 0, 1, 2, output O-1..O-6 of the plan. Consequences: changing a line or a code breaks scripts; additions go at the end.

## 13. Alternatives considered

- **Everything in the command, one class.** Rejected: parsing (pure, many rules) and the log (queries, states) would sit between output formatting and the transaction in one file of several hundred lines; the reviewer reads one long class instead of three short ones.
- **A service layer:** an importer service, result and verdict classes, a repository per table (six to eight classes). Rejected: nothing reuses them; the spec's layout has three files and the exercise asks for "three hours of work in an existing reporting flow" (R-04, R-14).
- **A general partner import (an interface per partner, a registry).** Rejected: one partner (A-31, plan "Not doing"); the second partner shows what is actually common.
- **The log as one table with the days in JSON, or a log that stores the figures and rebuilds the report.** Rejected: `judge` needs an index on the day (plan data model); storing figures duplicates every row and makes the starter's table a copy.
- **`DeliveryLog` writes `partner_reports` too.** Rejected: one class would own the report and the log, and the "before" totals for the output would move away from the output code. Kept as the option if the command grows past what a reviewer reads comfortably.

## 14. Weak points

1. The command is the largest class: transaction, row replacement and the six output forms. Estimate 150 to 200 lines.
2. Rows and verdicts are arrays with shapes in docblocks; a wrong key is found only by a test.
3. A year-long file is one transaction: the write lock is held for all of it, and an overlapping run fails (spec section 5).
4. The fingerprint is frozen (ADR-2); a mistake in it found after the first real delivery is expensive.
5. If the output fails after `COMMIT` (a closed terminal), the delivery is recorded but the operator does not see it; a replay then reports it.

## 15. Differences

None found against the plan's data model, sequences W1..W11 or the output contract. The three cases Q1..Q3 of the spec (Differences 2) belong to `NorthbankFile` and change no diagram.

## Rendering

Each Mermaid block of this file was extracted to `/tmp/reyo-architect/mmd/arch-NN.mmd` and rendered with `mmdc -i arch-NN.mmd -o arch-NN.svg` (mermaid-cli 11.16.0): all ten rendered with exit code 0 and no syntax error in the output; the class diagram, the ERD, both state diagrams, the activity, the component diagram and the failed-import sequence were also rendered to PNG and looked at. Found while rendering: a `;` inside a sequence message ends the statement and fails the parse, so the messages use commas. Run p10 (`/tmp/reyo-architect/probes/p10_reader.php`) is the reader-during-import check of section 7. GitHub's renderer was not checked here; the diagrams use only `flowchart`, `sequenceDiagram`, `stateDiagram-v2`, `classDiagram` and `erDiagram`.
