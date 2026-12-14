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
