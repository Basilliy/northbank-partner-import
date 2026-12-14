# 03. Technology debate log

Stage 3, round 1. The architect proposes, the candidate criticises, the architect answers. Objections are recorded word for word as the orchestrator passes them. Entries are only added, never rewritten.

## Entry 1. Opening proposal (architect, 14.12)

Full text: `docs/03-tech-spec.md`. In short:

1. CSV: PHP built-ins. The file is read whole, split on CRLF or LF, each line passes a quoting check and `str_getcsv($line, ',', '"', '')`, each field one anchored regex. Not Laravel's validator: it gets `007`, `+1`, `+1.00`, `.50` and a trailing newline wrong for our rules and has no rule for a unique (day, code) pair.
2. Money and counts: regex on the text, then an integer from the digit string, sign applied after. No float, no bcmath, no money library.
3. Reporting day: regex plus `checkdate()`, stored as the string `YYYY-MM-DD`. No date object: one bound as a value is stored as `2026-06-02 00:00:00` and the endpoint finds nothing.
4. Data access: the query builder, as the starter route. No Eloquent models.
5. All-or-nothing: one `DB::transaction()` around the log check, the replacement of whole days and the log write; default mode, one attempt. An overlapping run fails with `database is locked` and changes nothing. A retry would make it wait; not chosen, offered as the alternative.
6. Queues: none.
7. Exchange: the existing JSON endpoint, unchanged; the command's output and exit codes 0, 1, 2. Nothing new.
8. Testing: PHPUnit feature tests via `php artisan test`, `RefreshDatabase` on the in-memory database, `Artisan::call`.
9. Style: Pint on explicit paths of new files while it is still installed (the plan removes it in step 6); never on the whole project, which would rewrite two forbidden files. No static analyser.
10. New Composer dependencies: none.

Differences raised with the plan: the transaction mode setting has no effect before PHP 8.4; a broken quote passes the plan's reading rules (proposal: a whole-line quoting check); a day's sum is not bounded (recorded, no change).

Status: waiting for the candidate's criticism.

## Entry 2. Closing of round 1 (14.12, 15:57, Kyiv time)

**The candidate's answer, word for word, as passed by the orchestrator:** «хороший стек, мне нравиться»

**Argument.** None. No objection was raised, so there was nothing to accept or reject.

**The two points the orchestrator put to the candidate by name.** The orchestrator asked separately about (1) the whole-line quoting check with three new test cases (difference 2 of the spec) and (2) the removal of Pint as planned, with Pint run only on explicit paths before that (section 9 of the spec). The candidate did not answer either point separately. The orchestrator took the answer as agreement to the proposal as written, both points included, and told the candidate so. I record it as the orchestrator stated it: these two points are agreed by that reading of a general answer, not by an explicit answer of the candidate.

**Outcome.** Round 1 is closed. `docs/03-tech-spec.md` is marked agreed with the date and time; the only change of content is that difference 2 now names the three test cases (Q1..Q3) for the coder. No decision changed.

## Entry 3. Rework after stage 4 (architect, 14.12, after 17:07)

The specification was reworked after the critique (`docs/04-critique.md`) and the candidate's decisions of 14.12, 17:07 (`docs/04-decisions.md`), without a new argument with the candidate.

- Decision 1 ("the last file wins"): everything for the delivery log removed: `DeliveryLog`, the migration and its two tables, `--override`, exit code 2, the second test file, `file_sha256`. Section 5 now holds only the read of the "before" totals, the delete and the insert.
- Decision 4: the skeleton's workflows are deleted, so no CI is "given"; Pint is removed in plan step 4.
- Critique remark 3 (accepted, fixed): `str_getcsv` drops a carriage return at the end of an unquoted field (rerun: probe p11). A carriage-return check now runs before the quoting check, so "nothing is trimmed" holds by construction.
- Critique remark 4 (accepted, fixed): a dashboard request's session write is a second cause of `database is locked` (rerun: probe p12); section 5 names it and states that the "before" read is inside the transaction.
- Critique remark 8: the status line now says that the line checks and the removal of Pint are an inference of the main session (decision 5), not an explicit answer.
- Unchanged: sections 1 to 4 and 6 to 10 as agreed, the probe numbers p1 to p9, the patterns. Probes p4 and p5 were rerun without the log tables (read totals, delete, insert) with the same results.

## Entry 4. Rework after the code review (architect, 14.12)

The specification was reworked after the code review of 14.12 (`docs/06-code-review.md`, `VERDICT: FAIL`) and the planner's attempt 5 (`docs/02-plan.md`, tasks F-1 to F-10), without a new argument with the candidate.

- Defect 1 (console markup, control bytes): section 1 gains `NorthbankFile::printable()` and the 60-byte cut; section 5 and the rules require raw writing through one method and forbid `line()`, `info()`, `error()`. Checked on the scratch copy (probe p14): `line('<bg=1>')` throws, raw writing passes ESC, `OutputFormatter::escape()` leaves ESC.
- Defect 2 (a day's sum overflows): section 2 gains the day totals rule; weak point 5 now covers only rows from other sources.
- Remarks 5 and 7: the Tracking ID rule is 1 to 255 bytes with no control byte at either end. Remark 1: the O-2 lines are built inside the transaction. Remark 4: the second overlap message is named.
- `report($e)` is replaced by a fixed-text `Log::error` with context, as the plan decides. Proposed, not applied, and returned to the planner: put the context values through `printable()` too, because Monolog writes a C1 control character (U+009B) raw (probe p14), and add the file and line of the error.

## Entry 5. Aligned after the second code review (architect, 14.12)

Aligned with `docs/06-code-review-2.md` (`VERDICT: PASS`) and plan attempt 6 (G-1 to G-3), without a new argument with the candidate: the order inside the `catch` with the third line when the log cannot be written (section 5), the extra escapes of `,`, `(`, `)` in the unassigned list (section 1), the untested "lines built inside the transaction" as weak point 8, and the stale sentence on `SPEC.md` removed from Differences (review-2 remark 5).
