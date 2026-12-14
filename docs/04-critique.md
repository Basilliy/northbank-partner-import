VERDICT: PASS

# 04. Critique: Northbank ZA in Partners Summary

Stage 4. I read the exercise twice before the analysis. Then every input document in full. "(run)" marks output of code I ran under `/tmp/reyo-critic` on a scratch copy (PHP 8.3.6, Laravel 12.77.0, SQLite 3.45.1). The list is in "What was checked". Nothing in the repository was changed except this file. Git was not touched.

No blocking defect was proven. There are 9 non-blocking remarks and 5 decisions for the candidate. Two of the decisions (the timebox and the delivery log) carry more risk with the company than any remark.

## Own reading of the exercise

**What is asked.** One Artisan command that imports one Northbank CSV into the existing `partner_reports` table. A file is a complete snapshot of every reporting day it contains; a later file replaces those days. Unknown codes stay, with no campaign. Money becomes integer minor units. Replaying a delivery is safe. A malformed file fails and changes nothing. The proof goes through the unchanged `GET /reports/partners-summary`. Around it: a short `SPEC.md` before coding, feature tests for import, correction, replay and failed import, a short handover with runnable commands, a portal comparison and proposed backfill checks.

**What is scored.** The text names one thing: "The full core score is available with Laravel alone." It also says what will happen: "Be ready to demonstrate your changes and explain your decisions." The timebox is stated twice: "Timebox the required work to three hours after setup" and "Stop at three hours even if you skip the extension." "Record unfinished work and how you would verify it" shows the company expects the time to run out and wants to see what was cut.

**Where the text is ambiguous.**
- "replaces those days": per day, per (day, code), or everything. Only "per day" matches the portal (run, below).
- "repeat a delivery safely": the same file again, or also an older file after a newer one. The file carries no date or number.
- "malformed" is not defined.
- "visible as unassigned": the starter column is nullable and the route groups NULL, so `"campaign": null` is the reading the starter invites.
- The partner key ("Northbank ZA", "Northbank").
- Whether AI working time counts in the three hours.

## Blocking defects

None.

I looked for four kinds: a wrong result on what the company checks, a required delivery not met, a false basis, a place where the coder must decide. The findings below are real, but each is either loud and safe, outside what the company checks, or a decision the candidate took knowingly.

## Non-blocking remarks

**1. The backfill checks do not say what to do at a refusal, and a late override silently overwrites newer days.** Stage 2, `docs/02-plan.md` step 7 ("expect no refusal and no override, and explain each one"); source rules A-24 and A-26 of `docs/01-analysis.md`.
Evidence (run, prototype of the plan's rules). Four valid files, each run once, in the partner's order:
- f1: `01/06/2026,NB-A,10,2,100.00`
- f2: `01/06/2026,NB-A,10,3,150.00`; `02/06/2026,NB-A,5,1,50.00`
- f3: `01/06/2026,NB-A,10,2,100.00` (the day returns to its first figures); `02/06/2026,NB-A,6,1,50.00`; `03/06/2026,NB-A,4,0,0.00`
- f4: `02/06/2026,NB-A,7,2,80.00`; `03/06/2026,NB-A,5,0,0.00`; `04/06/2026,NB-A,1,0,0.00`

Expected by the exercise ("A later file replaces those days"): 01 = 10 / 2 / 100.00, 02 = 7 / 2 / 80.00, 03 = 5 / 0 / 0.00, 04 = 1 / 0 / 0.00.
Actual: exit codes 0, 0, 2, 0. f3 is refused whole, so its correction of 02 and its new day 03 are blocked by day 01. After f4: 01 = 10 / 3 / 150.00. Wrong, and the last command exited 0.
Then the operator resolves the refusal with `f3 --override`: exit 0, and 02 goes from 7 / 2 / 80.00 back to 6 / 1 / 50.00, 03 from 5 / 0 / 0.00 back to 4 / 0 / 0.00. The output calls both days `correction`. The system saw f3 before f4, but refused runs are not remembered (A-26). f4 is then refused too and needs a second override.
A day that returns to earlier figures is plausible here: the commission is signed and the fixtures already hold a negative adjustment.
Condition after the fix: the handover's backfill checks state what an operator does at exit 2 so that this sequence ends with the expected figures, and warn that an override applies to every day of the file. Returns to: the planner; the candidate decides whether the rule itself changes (decision 2).

**2. The figure that D-1 rests on is not recorded anywhere.** Stage 1 and 2. `docs/01-grilling.md:19` says "The worklog records both". `docs/02-plan.md` step 7 says "The worklog holds no figure for the candidate's active time: write the cell as `TO BE FILLED`" and, in the next sentence, "It is filled from the worklog". `docs/worklog.md` holds message times only. From them the candidate's time so far is somewhere between 23 and 60 minutes, depending on whether waiting counts (14:12 to 14:49 has no message). The orchestrator's own rule forbids estimates (`.claude/agents/orchestrator.md:35`).
Condition: before submission the handover's time table either rests on a recorded source or says plainly that the figure is an estimate and how it was made. Returns to: the orchestrator.

**3. "Fields are never trimmed" is false for the chosen parser.** Stage 3, `docs/03-tech-spec.md` section 1; `docs/02-plan.md` step 3 rule (f) and the Tracking ID rule ("no ... CR, LF ... at either end").
Evidence (run): `str_getcsv("a,b,1.00\r", ',', '"', '')` returns `["a","b","1.00"]`; `str_getcsv("a\r,b", ...)` returns `["a","b"]`. PHP drops a trailing CR or LF from an unquoted field. So `NB-A\r` is read as `NB-A` (campaign 101), and a file whose lines end in CR CR LF is accepted: `problems=[] rows=3` for `replacement.csv` in that form. Neither case is in V-9 or in T3.3. No figure is wrong; the documents state a behaviour the code will not have.
Condition: the spec and the plan state the real behaviour and say whether such a file is tolerated or malformed, with a case in T3.2 or T3.3 either way. Returns to: the architect, then the planner.

**4. An import can fail because of a dashboard request, not only because of a second import.** Stage 3, `docs/03-tech-spec.md` section 5, `docs/03-architecture.md` section 7; `docs/02-plan.md` step 4 item 5. The documents test two imports and a reader. But every dashboard request also writes a session row to the same SQLite file (analysis F-05, `.env:30`).
Evidence (run, two processes): the import reads the log; a session `INSERT` starts; the import's first `DELETE` fails at once with `SQLSTATE[HY000]: General error: 5 database is locked`; the session row is written. Rows unchanged. The window is short (between the log read and the first write), the failure is loud and the rerun works. It comes from "read first, then write", which the log introduced (analysis P-10).
Condition: the handover's known limits name this cause of `database is locked`, not only overlapping imports. Returns to: the architect (a fact of section 7), the planner (handover text).

**5. `SPEC.md` and the plan disagree in three places.** Stage 1 against stage 2. `SPEC.md` is read by the company.
- `SPEC.md:25` defines malformed. The plan also rejects a tracking code with surrounding white space (X5), broken quoting (Q1..Q3), a count above 2147483647 (X1) and an amount with more than 16 digits before the point (X4). `SPEC.md:15` says "Any other code is kept". Step 6 tells the README to carry "the malformed and tolerated lists of `SPEC.md`", so the README would under-document the command.
- `SPEC.md:19`: on a replay "nothing changes, in the report or in the log". Plan step 4 and T2.4: the rows are rewritten, and a row changed by hand goes from 99 back to 11 (run).
- `SPEC.md:53`: a code assigned later is re-mapped "by importing the current files again". With the fixtures themselves this fails: `initial.csv` holds the current figures of 2026-06-03, but it is refused because of 2026-06-02 (run: exit 2, `2026-06-03  unchanged`).
Condition: no sentence of `SPEC.md` or of the README is contradicted by a rule the command enforces. Returns to: the analyst (`SPEC.md`), the planner (README content).

**6. Small places where the coder must decide or may stop without need.** Stage 2, `docs/02-plan.md`.
- T4.1: the stated red is `Failed asserting that 0 is identical to 2`. The test must read `partner_deliveries` to know d2. If it reads before the third import, the red is `no such table`, and common rule 10 says "stop and report". The order inside the test is not given.
- O-2 and O-3 print `unchanged  <totals>`. "Totals" is undefined when the stored rows differ from the file (T2.4): before or after.
- T2.2: "check the header of F-14". F-14 holds two headers; the notation H means the delivery header, the file is `portal.csv`.
- Rule (d): a first line with broken quoting has no test (the worklog, 16:06, says so).
- Step 8 item 7: "the baseline commit named in the worklog". The worklog names no hash.
Condition: each of the five is fixed in the text. Returns to: the planner.

**7. The handover is addressed to Operations but carries material for others, and one of its "ways to repeat" does not look at the loaded data.** Stage 2, step 7. The exercise asks for "a short handover" for Operations with three things. The plan adds the kept GitHub workflow (`git push origin HEAD:refs/heads/check.x`, `gh run list`) and the time table. And `php artisan test --filter=portal` runs on the in-memory database of `phpunit.xml:26-27`: it proves the code on the fixtures, not that the database the operator loaded matches the portal.
Condition: the handover says what each check proves; material not for Operations has another home. Returns to: the planner.

**8. Agreement was inferred, and the status line hides it.** Stage 3. `docs/03-tech-spec.md:3` says agreed "Differences 2 and the handling of Pint ... included". `docs/03-tech-debate.md` entry 2 says "agreed by that reading of a general answer, not by an explicit answer of the candidate". The answer was «хороший стек, мне нравиться».
Condition: the two points are confirmed by the candidate or marked as an agent's choice. Returns to: the orchestrator (decision 5).

**9. Volume against "short" and "three hours".** `SPEC.md` is 1202 words; the exercise is 548. The application itself is small: my prototype of steps 1 to 5 is 228 lines in four files, about 45% of it for the log. It is not a framework. The excess is around it: step 8 (a clone into a folder with non-Latin letters, CRLF checkout, lock checks as PHP 8.2.0 and 8.4.0), the Pint and workflow chain, and 33,000 words in `docs/` that D-6 publishes. None of it is asked by the exercise. Returns to: the candidate (decisions 1, 3, 4).

## What I tried to break and could not

- **"Replace whole days" (A-01).** From the fixtures alone (run, `readings.py`): per day gives 18 / 3 / 16970 and 4 / 0 / 0, equal to the portal. Per (day, code) gives 21 / 4 / 18970. Replace-all loses 2026-06-03. Wrong order gives 18 / 4 / 19345. Without unknown codes: 16 / 3 / 17045. The analysis is right on every number.
- **The requirement list.** I compared `docs/00-task.md` sentence by sentence with R-00..R-43. Nothing is missing, merged or paraphrased.
- **The plan's expected results on an independent implementation.** I wrote my own prototype from the plan and the spec and ran: W1, W2 by hand (exit codes 0, 0, 0, 2, 0, 2, 0; the two HTTP bodies equal step 8 item 9 byte for byte); T1.2 (all nine bodies, including 9007199254740993 and `[null,6,1,-19]`); T2.5 and T4.6 (both triggers: exit 1, bodies and ids unchanged, then accepted); T4.2 (the pinned time; the fingerprint literal equals `sha256("4:NB-A|4|0|0\n")`); T4.3 and T4.4 (W6, W7, W8, W10); 22 malformed cases of T3.2, each also with `--override`; M24; T1..T5 and X7; T5.2; T2.4. 28 tests, all as the plan says.
- **A test that stays green with wrong code.** I checked sixteen wrong variants against the plan's tests, by reasoning, not by running (float, sign split, month first, `checkdate` arguments swapped, upsert, delete without the partner, delete without the day, no transaction, log outside the transaction's rollback, byte fingerprint, previous-delivery-only lookup, displaced id taken from the equal delivery, override mark always or never, "before" read after the write, replay that skips the rewrite). Each fails a named test. Two pass and are harmless today: a log lookup that ignores the partner, and a non-byte sort of codes in the fingerprint.
- **A failure between two writes.** Rows and log share one transaction; T4.6 on my prototype confirms that a failed log write restores the rows.
- **Two overlapping imports.** As the spec says. The new case is remark 4.
- **Technology facts.** Confirmed: `transaction_mode` is used only from PHP 8.4 (`SQLiteConnection.php:28-38`); `database is locked` is a retry cause (`ConcurrencyErrorDetector.php:30`); foreign keys on by default (`config/database.php:40`); a model with a `date` cast stores `2026-06-02 00:00:00` and the endpoint's filter finds 0 rows (run); a missing argument, an unknown option, an unknown command all exit 1 (run), so 2 is free for "refused"; `str_getcsv` reads `"1.00` and `"1.0"0` as `1.00` (run), so the quoting check is needed; NULL sorts first (HTTP run).
- **The lockfile.** `laravel/pint v1.32.3` requires `php ^8.3.0`; it is the only locked package that excludes 8.2 (run over `composer.lock`). `composer remove --dev laravel/pint --no-install` on a copy removes only that entry and one line of `composer.json` (run).
- **The diagrams.** Sequences, activity, states, class signatures and ERD agree with the plan's data model and output contract. I found no difference.

## What was checked

Read in full: `docs/00-task.md` (twice, first), `SPEC.md`, `docs/01-analysis.md`, `docs/01-grilling.md`, `docs/02-decisions.md`, `docs/02-plan.md`, `docs/03-tech-spec.md`, `docs/03-tech-debate.md`, `docs/03-architecture.md`, `docs/03-arch-debate.md`, `docs/worklog.md`, the five agent instructions, `routes/web.php`, the starter migration and test, the three fixtures (`cat -A`), `phpunit.xml`, `.env`, `composer.json`, `.gitattributes`, `.gitignore`, `.github/workflows/tests.yml`.

Run, all under `/tmp/reyo-critic` (a copy of the project without `.git`, its own database files):
- `php artisan migrate`, `php artisan test` on the copy: 3 passed.
- `readings.py`: the readings of A-01 against `fixtures/portal.csv`.
- A prototype of the plan (three classes, the log migration) and `tests/Feature/CriticTest.php`: 28 passed; one extra case of mine failed and became remark 3.
- Hand sequences through `php artisan northbank:import` with `DB_DATABASE=<file>`: the fixtures (W1, W2), then f1..f4 of remark 1.
- `php artisan serve` and `curl` for both days.
- `conc_a.php` and `conc_b.php`: an import against a session write (remark 4).
- `str_getcsv` probes; the Eloquent `date` cast probe; Artisan exit codes.
- `lock.php` over `composer.lock`; `composer remove --dev laravel/pint --no-install` on a copy of the two Composer files.

Not verified: the advisory id `PKSA-dsy9-9bhh-pkx6` and the claim that every Pint version allowing PHP 8.2 is under it. `packagist.org` refused the connection from here (HTTP 403 at the proxy). The package page at https://root.packagist.org/packages/laravel/pint shows v1.32.3 with `php ^8.3.0` and one security advisory, without its id or range. Also not verified: PHP 8.2 and 8.4, MySQL and PostgreSQL, anything on GitHub, the repository's git. My prototype is a check of the plan, not an implementation to copy.

## Decisions for the candidate

**1. How the three hours are counted (D-1).** The text: "Timebox the required work to three hours after setup" and "Stop at three hours even if you skip the extension." It times the work, not the person's attention, and in this pipeline the work is done by agents. Facts from `docs/worklog.md`: setup ended 13:56; the critic started 16:09, that is 2 h 13 min by the clock; the agent stage intervals sum to 77 minutes; `app/` holds no application code. The clock limit is 16:56. D-6 publishes the worklog, so the company sees all of this.
- Keep D-1 (active time only). Costs nothing now. Risk: under this rule no amount of agent work is ever out of time, so "stop" and "record unfinished work" never apply. A reviewer who reads the rule literally sees a submission several hours over, with a figure nobody measured (remark 2).
- Count the clock. Then the required work is already unfinished at 16:56 and the honest submission is the documents plus a record of what is unfinished.
- Count working time: agents' intervals plus the candidate's. Between about 40 and 80 minutes would remain for the fixes, the code and the review, depending on the candidate's figure. That forces a cut of scope, and the cut is what the exercise asks to see.

**2. The delivery log and the override (D-2, D-3).** The text supports the worry: "An operator must be able to repeat a delivery safely", and an old file run again does undo a correction (18 / 4 / 193.45 instead of 18 / 3 / 169.70, run). The text also says "A later file replaces those days for that partner", without conditions, and asks for open business questions with "a provisional recommendation", not for a built answer.
- Keep as planned. Cost: two tables, one class, 9 of the 19 planned tests, exit code 2, the option, two of eight acceptance checks. Risks: it contradicts the contract sentence when a day returns to earlier figures (remark 1); it protects only against a file already accepted here, and any other stale file passes as a `correction`; a reviewer may read it as scope beyond three hours built on a question the company has not answered.
- Do not build it: last file wins, totals before and after in the output, the question in `SPEC.md`, the log named as a condition for the backfill. Cost: `SPEC.md`, the plan, both specifications return to their authors. Risk: the old-file case stays silent until reconciliation.
The plan is cut so that steps 1 to 3 stand without the log. Either choice is buildable.

**3. A public repository with everything in it (D-6).** `docs/01-grilling.md` question 6 names no risk for this advice. What becomes public: the company's exercise text and fixtures (`docs/00-task.md`), the candidate's own account of two cases from practice (`docs/01-grilling.md:73-77`), and 33,000 words of process documents. The exercise asks only for "the app source and Composer lockfile".
- Public, as decided. Risk: a company usually does not want its exercise published; only the candidate can ask HR.
- A private repository with access for the reviewer, or a ZIP. Risk: the history that shows `SPEC.md` before the code is less visible in a ZIP.

**4. The skeleton files and the removal of Pint.** `.gitattributes:9-11` marks `.github`, `CHANGELOG.md` and `.styleci.yml` as `export-ignore`. The exercise's own command uses `--prefer-dist`, so on a machine where archives download these paths do not exist. They are here only because this sandbox cloned with git. Keeping them led to the removal of `laravel/pint` (an agent's choice, worklog 15:40), to lock checks in step 8 and to a workflow section in the handover.
- Keep the files and remove Pint (the plan). Risk: the submitted tree and `composer.json` differ from what the company's command produces, for reasons outside the exercise.
- Remove the three paths and leave the Composer files as created. Risk: a reviewer on PHP 8.2 cannot install the lock; that is true of any lock made on 8.3.
- Keep both. Risk: the kept workflow fails every day on its 8.2 job.

**5. Two points taken as agreed.** The whole-line quoting check with three tests, and Pint on explicit paths until its removal, were put to the candidate by name and not answered by name (remark 8). Also an agent's choice the candidate will have to explain at the demonstration: the log recognises the figures of each day, not the file ("a fingerprint of every file" was the wording offered in the grilling; worklog 15:02). Confirm or reject each.
