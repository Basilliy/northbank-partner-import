# Sketch: measuring a reporting bottleneck, and deciding whether ClickHouse or a Rust worker would help

This is the optional extension of the exercise. It is a plan of measurement and a decision rule, not a result. There is no code to run, and nothing here was benchmarked.

## The short answer

Measure first. On what is known today, neither ClickHouse nor a Rust worker is indicated for the partner summary endpoint. The result that would change this is a measurement, not a guess: a slow request whose time goes into scanning or summing many rows (ClickHouse), or an import whose time goes into parsing and validating the file in PHP (a Rust worker). The last part says which numbers decide it.

## What exists

- The endpoint runs one grouped sum per request, over the rows of one partner and one day.
- The unique key (`partner`, `day`, `code`) serves that filter by its first two columns.
- Every request also writes a session row (`SESSION_DRIVER=database`).
- The import reads the file whole, validates all of it, and replaces whole days in one transaction.
- The fixtures hold 7 rows for 2 days. Nothing larger is in the repository.

## What was measured here, and how little that is

Each figure below comes from one reviewer or from the architect, working on one machine, and is quoted as its source gives it. Two of the sources state repetitions: 4 of 6 runs, and a best of 5. The others give one figure and do not say how often it was taken. The first four lines were measured on SQLite; the two timings of the last line touch no database. They are not a benchmark and no rule should rest on them.

- The endpoint's query, run directly on the database file with 1,000,000 rows: 0.43 ms, using the unique index (`docs/06-code-review.md`, security table, "Denial of service").
- An import of 1,000,000 rows: 12.4 s and 944 MB of memory (`docs/06-code-review-2.md`, the same row).
- In another run of the same size, 50 reads of one day during an import of 1,000,000 rows all saw the old state, and the slowest took 0.34 s; that import then failed with `database is locked` (`docs/06-code-review-2.md`, "Readers during an import"). The source does not say whether the reads went over HTTP.
- A year of 146,000 rows imported while the endpoint was requested every 0.1 s: 4 of 6 imports failed with `database is locked`, and nothing was changed (`docs/06-code-review-2.md`, remark 2).
- The architect's probe of the validation patterns, written before the application code existed, on 7,300 rows: 0.0135 s (`docs/03-tech-spec.md`, run p2). The application's own parser, `NorthbankFile::parse`, on 7,300 valid rows: 0.0187 s, best of 5 (`docs/06-code-review-3.md`, remark 3).

## What was not measured

- The time of the framework and of the session write within a request: no figure above separates them.
- Any latency under concurrent requests.
- The real volume of a year of Northbank data, and of the other partners.
- The split of the 12.4 s between reading, validating and writing.
- Any database other than SQLite.

## How to measure, in this order

Each step names the number it produces and the decision it feeds.

- **First, agree what "slow" means.** Which report, how many requests, and what response time at which percentile. Output: a target such as `TARGET_P95` and the request rate it holds at, both set by the company. Feeds: whether there is a problem at all.
- **Second, load a year at real volume on a copy and request the endpoint under that load.** Record the 50th, 95th and 99th percentile of the response time. Output: three figures against the target. Feeds: whether to go on.
- **Third, split one request into its parts.** The query plan and the time of the query, against the time of the whole response, including the session write. Output: the share of query, framework and session. Feeds: which cheaper step below applies.
- **Fourth, time the import in its three phases** (read, validate, write), and watch memory and lock failures while the dashboard is in use. Output: seconds per phase, peak memory, failures per run. Feeds: the retry, the pieces, or the worker.
- **Fifth, repeat on the database the production system uses.** A result on SQLite says little about another engine. Output: the same figures. Feeds: every decision below.

## The decision rule

Cheaper steps come first, each tied to one measurement:

- A stateless route, if the session write dominates the response time.
- A retry or a quiet window, if lock failures dominate.
- Reading the file in pieces, if memory dominates.

**ClickHouse** is expected to help if the slow part is a scan or an aggregate over many days or many partners that a row store answers only in minutes. Two cases from the author's practice sit here, and only here. They are not about this endpoint:

- Application logs were kept in files on the servers, and data that came from payment systems, users and other sources was stored in them. That made searching and statistics hard. All logs were moved to ClickHouse: about 5 to 10 GB of logs per feature.
- A marketing report built on 20 to 40 GB of data took 40 minutes to an hour on PostgreSQL and at most 20 minutes on ClickHouse. The reports and queries for analysts and marketing were rebuilt around it.

Against ClickHouse here: this endpoint is a lookup by key that already takes under a millisecond in the database on the one measurement above, and replacing whole days needs a transaction. A second store would have to be kept in step with corrections. Switch only when the second and third steps show a scan or an aggregate over many rows as the dominant time, at more than the company's own figure `MAX_QUERY_TIME` for a report of the agreed size.

**A Rust worker** is expected to help only if the fourth step shows that the time goes to parsing and validating in PHP, and the files are large enough to matter: above the company's `MAX_IMPORT_TIME` for the biggest file it expects. This paragraph is reasoning only: unlike the ClickHouse cases above, no case from practice is given for it. A rewrite of one import step would also add a second language to deploy and to maintain, which is a cost to set against the saved seconds.

If no measurement crosses its threshold, nothing is built.
