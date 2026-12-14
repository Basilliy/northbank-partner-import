# 03. Architecture debate log

Stage 3, round 2. The architect proposes, the candidate criticises, the architect answers. Objections are recorded word for word as the orchestrator passes them. Entries are only added, never rewritten.

## Entry 1. Opening proposal (architect, 14.12)

Full text: `docs/03-architecture.md`. In short:

1. Three classes, as in the agreed folder layout. `NorthbankFile`: bytes in, rows by day or a list of problems out; no file system, no database. `DeliveryLog`: the two log tables, the fingerprint, the state of each day, the write of a delivery. `ImportNorthbankReport`: reads the file, runs the one transaction, replaces whole days in `partner_reports`, prints, returns 0, 1 or 2.
2. Order inside the command: validate before any database access; inside the transaction, judge every day and read the "before" totals before any write; refuse there; otherwise replace the days, and record a delivery unless every day is unchanged; print only after the commit.
3. The only exception the command catches is a failure inside the transaction: rollback, `report()` to the application log, O-6, exit 1.
4. The state of a delivery after it is recorded is derived by query (latest for all, some or none of its days); the log has no status column and is never updated.
5. ADRs for what is hard to change: the log in the same database and transaction; the fingerprint formula frozen; order by delivery id; no link from `partner_reports` to deliveries; the command contract. No RFC, nothing disputed yet.
6. Ten Mermaid diagrams (component, class, four sequences, two state, activity, ERD), all rendered with `mmdc`.

Alternatives rejected: one class for everything; a service layer with repositories and result classes; a general partner framework; the log in JSON or storing figures; `DeliveryLog` also writing `partner_reports`.

Weakest points: the command is the largest class (150 to 200 lines); arrays with documented shapes instead of value classes; a year-long file is one transaction.

Status: waiting for the candidate's criticism.

## Entry 2. Closing of round 2 (14.12, 16:06, Kyiv time)

**The candidate's answer, word for word, as passed by the orchestrator:** «согласовано»

**Argument.** None. The proposal was agreed without criticism; no objection was raised, so there was nothing to accept or reject.

**Outcome.** Round 2 is closed. `docs/03-architecture.md` is marked agreed with the date and time; its content is unchanged.

## Entry 3. Rework after stage 4 (architect, 14.12, after 17:07)

The specification was reworked after the critique (`docs/04-critique.md`) and the candidate's decisions of 14.12, 17:07 (`docs/04-decisions.md`), without a new argument with the candidate.

- Decision 1 ("the last file wins"): `DeliveryLog`, the two log tables, `--override`, exit code 2, the refused-import sequence, the state diagram of a delivery's life, the log part of the ERD and the four decisions about the log are removed. Two classes remain: the command and `NorthbankFile`.
- The second class was reconsidered: it is kept on a structural argument (a parser without database access fixes "validate everything, then write", R-32 and I-2) and because the plan names it; one class is recorded as a defensible alternative that no test would notice.
- Critique remark 4 (accepted): the failed-import sequence has a branch in which a dashboard request's session write makes the import fail with `database is locked`; the component diagram shows the `sessions` table.
- Diagrams now: component, class, three sequences (successful import, failed import, dashboard read), one state diagram (a reporting day), activity, ERD (one table, stated as trivial). All eight rendered with `mmdc`.

## Entry 4. Rework after the code review (architect, 14.12)

The specification was reworked after the code review of 14.12 (`docs/06-code-review.md`) and the planner's attempt 5 (`docs/02-plan.md`), without a new argument with the candidate.

- Review remark 9: the class diagram now shows the code as it will be after the fixes: `out()`, `replaceDays(array $days)`, `importedLines()`, `format()` in the command; `printable()`, `shown()`, `MAX_COUNT`, `MAX_MINOR` in `NorthbankFile`; the `Log` dependency. The names are those of the planner's attempt-5 prototype.
- The success sequence and the activity diagram build the O-2 lines before `COMMIT` and write them raw after it; the activity diagram shows exit 255 for a PHP fatal error inside the transaction. The failed-import sequence logs a fixed text instead of `report($e)` and names `cannot rollback - no transaction is active`. ADR-2 now includes the escaping of outside bytes.
- The class, success-sequence, failed-sequence and activity diagrams were rendered again with `mmdc`; all eight render.

## Entry 5. Aligned after the second code review (architect, 14.12)

Aligned with `docs/06-code-review-2.md` (`VERDICT: PASS`) and plan attempt 6, without a new argument with the candidate: the class diagram and signatures use the code's names (`write`, `successLines`, `show`, `passesLimit`; review-2 remark 5), the failed-import sequence and the activity diagram show O-4 before the log entry and the third line for an unwritable log (G-1), and the unassigned list escapes are named (G-2). All eight diagrams rendered again with `mmdc`.
