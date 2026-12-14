VERDICT: FAIL

Stage 6, attempt 1. Reviewed: commit `026fcf9` (code from `4cd9008`, baseline `516f1ad`). PHP 8.3.6, SQLite, Linux. All runs were on clones under `/tmp/reyo-review`; the repository was only read. My scripts are in `/tmp/reyo-review/scripts`, the logs in `/tmp/reyo-review/logs`.

Short form. The import itself is right: 1,754 comparisons of the running endpoint and of the command's output against my own model found no mismatch, and all 56 tests pass. Two defects block. Both are reached with a file that `SPEC.md` calls valid, and in both the command stores the rows and then exits 1, which `README.md:27` says cannot happen.

`H` below is the header line `Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)`.

## Blocking defects

### 1. Text from the file and from the argument is read as console markup; a valid file is stored and then reported as failed

**What is wrong.** `app/Console/Commands/ImportNorthbankReport.php:20` (the argument), `:34` (problem texts, which quote field values: `app/Northbank/NorthbankFile.php:91, 95, 99, 107, 112`) and `:71-73` (tracking codes) pass outside text to `$this->line()`. Laravel gives the string to Symfony's formatter (`vendor/laravel/framework/src/Illuminate/Console/Concerns/InteractsWithIO.php:304-309`). The formatter reads `<...>` as a style tag and throws on an unknown colour or option (`vendor/symfony/console/Color.php:131` and `:63`). The only `catch` covers the transaction (`:43-51`). The printing comes after the commit.

**Evidence A: stored, then exit 1.** File: `H`, `02/06/2026,NB-A,1,0,1.00`, `02/06/2026,<bg=1>,2,0,2.00`. The code `<bg=1>` is not empty and has no white space at its ends, so the file is valid by `SPEC.md`. On an empty migrated database:

```
Northbank ZA (northbank-za): /tmp/reyo-review/x/t.csv
Imported. Rows: 2. Reporting days: 1.
  2026-06-02  0 / 0 / 0.00 -> 3 / 0 / 3.00
  Invalid "1" color; expected one of (black, red, green, ...).
[exit 1]
```

The endpoint then returns `{"data":[{"campaign":null,"registrations":2,...,"commission_minor":200},{"campaign":101,"registrations":1,...,"commission_minor":100}]}`: both rows are stored. The line `Unassigned tracking codes:` is never printed. The same happens with `<fg=zzz>`, `<fg=#12>` and `<options=zzz>`. `README.md:27` says: "Exit code 1: the file was not imported and nothing was changed." The plan's output contract says "O-2 success, exit 0".

**Evidence B: the printed code is not the stored code.** Same file, other codes, exit 0 each time:

| Stored code | Printed in `Unassigned tracking codes:` |
|---|---|
| `<info>NB-A</info>` | `NB-A (2026-06-02)` |
| `<fg=red>NB-B` | `NB-B (2026-06-02)` |
| `<error>` and `</>` | ` (2026-06-02)` (nothing) |
| `A\<fg=zzz>` | `A<fg=zzz> (2026-06-02)` |

The plan's O-2 says the line lists `<code>`. `HANDOVER.md:68` asks Operations to confirm "every unassigned code listed" with the partner.

**Evidence C: other outputs.** A malformed file with `<fg=zzz>` in the amount of line 2 and `1.0` on line 3 prints `Malformed file: 2 problem(s). Nothing was changed.` and then the colour exception instead of the two problems (exit 1, nothing changed). A file named `<bg=q>.csv` fails with the same exception before the first line.

**Evidence D: terminal control bytes pass through.** After both fixtures, a file with the rows of `initial.csv` whose third code is `X` followed by `ESC[2K ESC[1A ESC[2K ESC[G`, the text `  2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70` and `ESC[8m` is valid and exits 0. `cat -v` of standard output:

```
  2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45
Unassigned tracking codes: X^[[2K^[[1A^[[2K^[[G  2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70^[[8m (2026-06-02)
```

These are the standard sequences for "erase line" and "cursor up". On a terminal they replace the true day line, which the plan calls "the only signal that an older file undid a correction". I showed the bytes; I did not render them in a terminal emulator.

**Condition after the fix.** Every character that comes from the file or from the argument reaches the output as itself or in a visibly escaped form, never as markup and never as a control sequence. No such text can raise an exception. A run that stored rows exits 0, and a run that exits non-zero has changed nothing. The inputs of A to D each have a test that runs the command.

### 2. A file that passes validation leaves a day the endpoint cannot serve and no later import can replace

**What is wrong.** `SPEC.md:20` and `NorthbankFile.php:111` allow 16 digits before the point. Ten such amounts on one day pass 64-bit integers. The "after" sum in PHP becomes a float (`ImportNorthbankReport.php:61`) and `intdiv` refuses it (`:118`), after the commit. From then on SQLite's `SUM` fails for that day, both in `routes/web.php` and in the command's own "before" read (`:90-95`).

**Evidence.** File: `H` and ten rows `02/06/2026,C1,1,0,9999999999999999.99` ... `02/06/2026,C10,...`. On an empty migrated database:

```
Northbank ZA (northbank-za): /tmp/reyo-review/x/big10.csv
Imported. Rows: 10. Reporting days: 1.
   TypeError
  intdiv(): Argument #1 ($num1) must be of type int, float given
  at app/Console/Commands/ImportNorthbankReport.php:118
[exit 1]
```

Ten rows are stored. `GET /reports/partners-summary?partner=northbank-za&day=2026-06-02` now returns HTTP 500. Then a correct file, `H` and `02/06/2026,NB-A,1,0,1.00`:

```
Import failed: SQLSTATE[HY000]: General error: 1 integer overflow (... SQL: select day, SUM(registrations) AS r, ...
Nothing was changed.
[exit 1]
```

The ten rows stay. Every later file that holds this day fails the same way, so the command cannot repair the day; only SQL by hand can.

**What the documents say.** `docs/03-tech-spec.md` ("Weak points", 5) and the plan ("Not doing") name that the endpoint would fail and say the PHP sum "would silently become a float". They do not name the exit 1 after the commit, and they do not name that the day can never be imported again. `SPEC.md`, `README.md` and `HANDOVER.md` do not name the limit at all. I say plainly: this needs ten amounts near 10^16 ZAR on one day, which no honest report has. It blocks because the file is input from outside, it passes the rules the specification itself set, and one such file stops a day for the dashboard and for the command.

**Condition after the fix.** No file that validation accepts can leave a day whose stored totals the endpoint or the command's "before" read cannot compute; a file that would do so is refused with nothing changed. The exit code rule of defect 1 holds here too. The bound that is chosen is stated in `SPEC.md` and the README.

## Non-blocking remarks

1. **Memory.** With `memory_limit=128M` (PHP's default; this machine's CLI has `-1`) a year of 365 days with 400 unassigned codes (146,000 rows, 4.4 MB) is committed and then dies at `ImportNorthbankReport.php:62` (`Allowed memory size ... exhausted`) with exit 255 after 273 of 365 day lines; 146,000 rows are stored. A file of 365,000 rows dies before the transaction, nothing changed. The README names neither exit 255 nor a memory need. With `-1`: 1,000,000 rows took 12.5 s and 963 MB.
2. **More than 100 days is untested.** The mutant "only the first chunk of days is read and deleted" passes all 56 tests. The plan names this gap. I ran 364 and 150 days through the endpoint: correct.
3. **`HANDOVER.md:63`** recommends `php artisan northbank:import <file> | tee -a imports.log`. After a failed import of `fixtures/portal.csv` in that form the shell's `$?` is 0. A loop built on it does not stop on a failure.
4. **`HANDOVER.md:75`.** Two real overlapping imports of 75,000 rows: 19 trials, both exit 0 every time, one after the other, with correct "before" lines. `database is locked` appeared only when another process held the write lock. A 1,000,000-row import under ten requests a second failed 3 times of 3 after 9 to 12 s with `Import failed: ... cannot rollback - no transaction is active`, not the quoted message, and not "in the instant between its read and its write". Nothing was changed each time. Files of 36,500 and 146,000 rows passed 3 times of 3 under the same requests.
5. **White space.** `SPEC.md:21` and `README.md:73` say "white space at either end". `NorthbankFile.php:94` checks space, tab, NUL and vertical tab, as the plan lists. A code ending in a form feed (0x0C) or a no-break space is accepted and stored as its own unassigned code.
6. **Quoting messages.** A quoted field with a line break inside, which is correct CSV, is refused with `broken quoting` on both lines; `SPEC.md:25` says "correctly quoted fields are accepted". A line of 10,000 or more fields is also called `broken quoting`, because the pattern hits PCRE's JIT stack limit. Both fail safe: exit 1, nothing changed.
7. **No bound on a tracking code.** One code of 20 MB is accepted, stored and printed in full (1.2 s).
8. **Documents and access.** No document says that the endpoint has no authentication, or that the README's setup leaves `APP_DEBUG=true` (from `.env.example`): the HTTP 500 of defect 2 is a debug page of 892 kB with the SQL, the path of the database file and the stack trace. Both are starter behaviour.
9. **Architecture, section 3.** The class diagram has `replaceDays(array $days)`, `printProblems` and `printImported`. The code has `replaceDays(array $days, array $rows)` and `format()`, and prints inline. Behaviour is not affected.
10. **`.gitignore`** ignores `.DS_Store` but not `._*`: with such files present `git status` lists 77 untracked files.

## Security

| Class | Applies | What was checked | Result |
|---|---|---|---|
| Access control, IDOR | Yes, inherited | Requests without any credential for `legacy`, `northbank-za`, unknown keys | Anyone who reaches the endpoint reads any partner's daily sums by its key. The command is open to anyone with a shell and write access to the database file. Unchanged starter behaviour; no document names it (remark 8) |
| SQL injection | Yes | Codes `'; DROP TABLE partner_reports;--`, `%`, `a"b`, `x,y` imported; `partner=northbank-za' OR 1=1--`, `partner[]=`, `day=2026-06-02'` requested | Stored and matched as text; `{"data":[]}` or HTTP 422. All statements use bound values |
| OS command injection | No | `grep` for `exec`, `system`, `proc_open`, backticks, `eval`, `unserialize` in both classes | None |
| XSS | No | Response headers and body | JSON only, numbers and `campaign`; codes never leave through the endpoint |
| Console and terminal injection | Yes | Markup and ESC bytes in codes, in field values and in the file name | **Blocking defect 1** |
| SSRF | No | `http://`, `php://stdin`, `data://` as the argument | `Cannot read the file`. The path comes from the operator only |
| CSRF | No | `POST` to the route | 405. No state-changing route was added |
| Authentication, session | Inherited | Response headers | A session cookie and a `sessions` row per request (starter). No login exists |
| Configuration, secrets | Yes | `git ls-files`; `git log -p --all` searched for keys; `.env` against `.env.example` | `.env`, the database file and `vendor/` are not tracked and never were. No key in the history. `APP_DEBUG=true` in `.env.example` (remark 8) |
| Supply chain | Yes | `git diff 516f1ad -- composer.json composer.lock`; `composer validate`; a real `composer install` from the lock; workflow files | Only `laravel/pint` removed, nothing added. Lock valid, 111 packages installed. No workflow file is left. Known advisories were **not** checked (see the last section) |
| Denial of service | Yes | File sizes, memory, the endpoint's query plan at 1,000,000 rows, requests during imports | One file stops a day: **blocking defect 2**. Memory: remark 1. The endpoint's query, run directly on the file, uses the unique index: 0.43 ms at 1,000,000 rows. Lock: remark 4 |

## Conditions of the run

| Condition | What was run | Result |
|---|---|---|
| Fresh checkout, README commands only, in the README's order | Clone of `026fcf9` with no `.env`, no `vendor/`, no database file; `composer install`, `cp`, `key:generate`, `touch`, `migrate`, `test` | Every command exit 0. Composer: 111 installs from the lock in 1 min 25 s (archives refused, git clones used). 56 passed (689 assertions). `git status` empty after the run |
| Clone made with `umask 077` | Files 600, directories 700; setup with a copied `vendor/`; tests; six imports; both days over HTTP | 56 passed; exits 0, 0, 0, 1, 0, 0; bodies and sums as in the handover |
| Folder `Пів ніч's банк 北/app clone` (space, apostrophe, non-Latin) | The same | The same |
| `core.autocrlf=true` | `git clone -c core.autocrlf=true`, the same | The same. Files stay LF: `.gitattributes` has `eol=lf` |
| Checkout forced to CRLF | `* text=auto eol=crlf` in `.git/info/attributes`, the same | The same; `routes/web.php` and the fixtures had CRLF |
| `._*` and `.DS_Store` beside every file | 87 and 40 such files, the same | 56 passed; imports as above; the command is listed once (remark 10) |
| Lockfile on PHP 8.2 and 8.4 | `composer install --dry-run` with the lock's platform set to 8.1.0, 8.2.0, 8.2.30, 8.3.0, 8.4.0, 8.5.0 | 8.1.0 fails (control); the others exit 0. No test ran on 8.2 or 8.4: only 8.3.6 is installed and no Docker daemon runs |
| The repository's own check | `bash tests/clean-clone-check.sh <vendor>` from a clone | Exit 3 with `NOT READY TO SUBMIT`, all else passed, as stated while the time cells are open |

## What I tried to break and could not

- **Sequences.** 15 deliveries against `php artisan serve` on a database with a `legacy` row and a row of a second partner on a Northbank day: a first file of 9 days, a correction of 2 of them that removes and adds codes, its replay, a malformed file between good ones, the older file again, the correction again, odd codes (`101`, `nb-b`, `x,y`, `a"b`, non-ASCII), a header-only file, CRLF with a byte order mark and no final newline, an empty file, a month-first date, a year of 364 days with 12 codes, a correction of 150 of those days in descending order, its replay, the year again. Day pairs `04/03` and `03/04`, `12/11` and `11/12`. Amounts `1.15`, `0.57`, `0.58`, `4.35`, `8.20`, `16.90`, `19.99`, `64.10`, `-0.01`, `-00.10`, `-0.00`.
- **Parser against an independent model of the `SPEC.md` rules.** 8,620 random files, 4,730 of them valid: no disagreement on valid or malformed, nor on any row.
- **Odd files and paths.** Empty, newlines only, a byte order mark alone, two byte order marks, UTF-16, a trailing Ctrl-Z, a trailing NUL, Arabic-Indic digits, impossible dates, spaces in fields, a directory, a missing path, an empty argument, a FIFO, `/dev/null`: exit 1 and the stored rows identical each time. A file without read permission, run as user `nobody`: `Cannot read the file`, exit 1. A symlink to a good file: imported.
- **Failures inside the transaction.** A trigger that fails on row 221 (third insert chunk) and one on the last of 75,000 rows: exit 1, the previous 75,000 rows intact. `kill -9` at 8 moments, 3 of them with a hot rollback journal of 2 to 6 MB on disk: the previous rows intact.
- **Readers during imports.** 1,257 reads of one day while two imports replaced it: only the three complete states were seen.
- **Tests that check nothing.** 34 mutants of the two classes: 33 fail the suite (float amounts, swapped day and month, lost sign, lenient mapping, no delete, delete of all the partner's rows, delete across partners, no transaction, upsert, each validation rule, exit codes, sort order). The one survivor is remark 2. No test decides a result from the table.

## What was checked

- All tests: `php artisan test` gives `56 passed (689 assertions)` in a fresh clone, as the coder's report says.
- `SPEC.md` acceptance checks 1 to 6: run by the suite and again by hand and by `tests/clean-clone-check.sh`. `git diff 516f1ad HEAD` is empty for `routes/web.php`, `tests/Feature/PartnerSummaryTest.php`, `database/migrations`, `fixtures`, `config`, `phpunit.xml`.
- Portal: worked out by hand from the fixtures, `2026-06-02` is 18 / 3 / 16970 and `2026-06-03` is 4 / 0 / 0. The endpoint over HTTP returns bodies with those sums; `fixtures/portal.csv` has `18,3,169.70` and `4,0,0.00`.
- The four requirements named by word: a repeat is safe (replays in the suite and in my sequences); a malformed file fails and leaves the report intact (the cases above); the `legacy` response is byte for byte the same after every import; unknown codes are one element with `"campaign": null` and are listed. Each holds except under defects 1 and 2.
- Architecture: two classes with the stated duties; `NorthbankFile` touches no file, database or output; validation before any database access; one `DB::transaction`, default mode, one attempt; reads, deletes, inserts in that order with nothing between; at most 700 bound values per statement; no float, `round`, `number_format`, `is_numeric`, date object, model, option or new table; patterns end in `\z` and use `[0-9]`. Output lines O-1 and O-2 compared character for character in 11 successful deliveries.
- Documents: the three README samples (lines 34-38, 44-48, 56-60) are identical to real output. Every command of `HANDOVER.md` sections 1 to 4 ran as written, on port 8000; line 22 is identical to the real body; the sums print `18 / 3 / 16970` and `4 / 0 / 0`. `SPEC.md` was last changed at 17:14, the first code commit is 17:37. No fact about the candidate appears in `SPEC.md`, the README or the handover.
- History: the commits of steps 1 to 6 change only the files the plan names for each step, and the code report.

## What was not checked and why

- **Known advisories against the locked versions.** `composer audit` was refused by the safety check of this environment, and I did not try another route. The coder's report quotes `No security vulnerability advisories found.` from `composer remove`; I could not confirm it.
- **Tests on PHP 8.2 and 8.4.** Not installed, no Docker daemon. I read the three PHP files for newer syntax and found none.
- **An older file "with the override".** The override was removed by decision 1 of `docs/04-decisions.md`; only "without" exists and was run.
- **The effect of evidence D on a real terminal.** Only the bytes were shown.
- **A `COMMIT` that fails** after a reader holds its lock for the full 60 s of PDO's default wait. A 3 s reader made the import wait and succeed.
- **MySQL, PostgreSQL, Windows, macOS, the rendering on GitHub.** Not available here.
- **The sketch and the two time cells of the README.** Not written yet; by the plan they come after this review.
