# Commit names before and after 14.12.2026, 20:16

On 14.12.2026 at 20:16 (Kyiv time) the history of this repository was rewritten once, before anything was published. Reason: one remark of the candidate that is not about the exercise had been written into the record of the questionnaire and copied from there into four documents. The third review (`docs/06-code-review-3.md`, defect 1) found that removing it from the current files was not enough while earlier commits still held it. The candidate decided to rewrite the history (`docs/06-decisions.md`).

What the rewrite did: in every commit after the baseline it removed the remark from five documents, in each wording it had there: the words that the removal commit (`b0da0fc` by its old name) took out of the current files, and an earlier sentence of the plan that held the same remark in other words. Every rewritten version of the record of the questionnaire therefore carries the note of an omission that was decided only at 19:32. What stayed the same: the number and order of the commits, their authors, dates and messages, and the files of the last commit before the rewrite, byte for byte. What else changed: the baseline commit `516f1ad` kept its name and every later commit got a new one; the commits made before the rewrite had a signature put on them by the environment they were made in, and the 66 rewritten commits have none, because a rewrite cannot keep it. The fourth review checked the rewrite pair by pair (`docs/06-code-review-4.md`).

Documents and worklog rows written before 20:16 name commits by their old names. They were left as written. This table gives the present name for each.

| Old name | Present name | Commit message |
|---|---|---|
| `516f1ad` | `516f1ad` | Baseline: Laravel 12 project, starter files and fixtures of the exercise, unchanged |
| `4cb2392` | `115ebef` | Add the worklog and the instructions for the orchestrator and the analyst |
| `2ee0914` | `a61ee6e` | Stage 1: analysis by a clean-context agent and a draft of SPEC.md |
| `396cc3f` | `09d82cb` | Stage 1: the candidate's decisions from the grilling |
| `8133898` | `692f597` | Stage 1: final SPEC.md and the analysis after the grilling, before any code |
| `6a84b34` | `ecb69c4` | Stage 2: TDD implementation plan by a clean-context agent |
| `ba6bf04` | `7274e1c` | Decision: keep the stock files of the Laravel skeleton |
| `810e269` | `5f22de0` | Plan, attempt 2: keep the skeleton files; make the lockfile install on PHP 8.2 |
| `3abb6c7` | `b307f7d` | Stage 3, round 1: technology proposal by the architect agent (not yet agreed) |
| `9804a51` | `6090ba2` | Worklog: the candidate agreed the technology proposal without objections |
| `832cfb3` | `3dc5fe5` | Stage 3: technology spec agreed; architecture proposal with diagrams (not yet agreed) |
| `91281a3` | `600a100` | Worklog: the candidate agreed the architecture proposal without objections |
| `47ff6b8` | `f2f2dd2` | Stage 3: architecture spec agreed by the candidate without objections |
| `314991a` | `6fda071` | Plan, attempt 3: align with the agreed specs; instruction for the critic |
| `9d45144` | `e1fd76a` | Stage 4: critique by a clean-context agent, verdict PASS with nine remarks |
| `4c23609` | `fe60818` | Stage 4: the candidate's decisions on the critique |
| `a2730bf` | `98fb8b4` | Rework after the critique: SPEC.md and the analysis without the delivery log |
| `19ac1af` | `96f8679` | Plan, attempt 4: no delivery log; the last file wins; remarks of the critic answered |
| `16dace1` | `b49caa9` | Rework after the critique: specifications and plan for 'the last file wins' |
| `4cd9008` | `be3c3d6` | Step 1: the first delivery reaches the dashboard |
| `e3a41a3` | `0987081` | Step 2: correction and replay replace whole days, all or nothing |
| `88f2383` | `11c48e7` | Step 3: a malformed file fails and leaves the report intact |
| `bd3151b` | `8b40d9f` | Step 3: correct the case count in the code report |
| `90312e3` | `c4cbe7e` | Worklog: coder run 1 (steps 1-3) |
| `e7485b0` | `4eb404e` | Step 4: README with the documented command; remove laravel/pint and the skeleton files |
| `675201f` | `0711cc3` | Step 5: HANDOVER.md for Operations |
| `f070fcb` | `57772ee` | Step 5: correct the line count and the copy check in the code report |
| `01bb5a1` | `3003856` | Step 6: the clean-clone check |
| `f541e44` | `c1f3c44` | Final check: report the full clean-clone run, the acceptance checks and the limits |
| `026fcf9` | `424c6c3` | Worklog: coder run 2 (steps 4-6), stage 5 done |
| `dae4744` | `d63fef4` | Stage 6: code and security review by a clean-context agent, verdict FAIL |
| `6ea7d79` | `992891a` | Plan, attempt 5: tasks for the fixes after the code review |
| `5e2ed44` | `4879fa3` | SPEC.md and the analysis: rules tightened after the code review |
| `9e2a717` | `3ce05d4` | Specifications: aligned with the fixes planned after the code review |
| `b887e52` | `afcc6e0` | Plan and specifications: the log entry after the review; wording as in SPEC.md |
| `99c9bc6` | `541e97f` | Fix F-1: test more days than one chunk (T2.8) |
| `88a9e2d` | `7d1a3bf` | Fix F-2: NorthbankFile::printable() and the 60-byte cut in problem texts |
| `3f29fb2` | `e482e49` | Fix F-3: write every line raw; the argument and the codes through printable() |
| `e6f38f9` | `545bb59` | Fix F-4: O-4 message through printable(); Log::error with four context keys |
| `f4d69e9` | `34a7d09` | Fix F-5: build the lines of O-2 inside the transaction |
| `6137d19` | `1ca262f` | Fix F-6: Tracking ID of at most 255 bytes, no space or control character at an end |
| `d315eeb` | `358ee16` | Fix F-7: day totals obey the limit of a single value |
| `abdbfc8` | `2d24a1d` | Fix F-8: README lists as in SPEC.md, printed text, exit 255, APP_DEBUG |
| `fa1d2bc` | `0df10dd` | Fix F-9: HANDOVER pipefail form, lock text, new limits, access |
| `fa6bbc9` | `8e59fce` | Fix F-10: clean-clone check runs the handover's tee form; ignore ._* files |
| `b6ffef6` | `652fa4e` | Add case X16: a line break inside quotes is malformed |
| `b3d6100` | `a24d432` | Worklog: fixes after the code review; start of review attempt 2 |
| `a2601fc` | `e685b8c` | Stage 6, attempt 2: verdict PASS; six non-blocking remarks |
| `e720fc5` | `0b71730` | Plan, attempt 6: remarks of the second review and the sketch |
| `0bf79fa` | `97beb28` | Specifications: aligned with attempt 6 of the plan |
| `d63396e` | `048ceb8` | Fix G-1: a failed write with an unwritable log still prints the two lines of O-4 |
| `cf18697` | `33c3ed7` | Fix G-2: show a comma and parentheses of an unassigned code as \x2C, \x28, \x29 |
| `9fc7d9a` | `1eeeb75` | Fix G-3: test that the file name in the log goes through rule P |
| `1b49cfd` | `c6441d2` | Fix G-4: README says what the command does with text from the file |
| `7142f8c` | `ff9fbed` | Fix G-5: HANDOVER states the lock runs of the two reviews, names waiting as unfinished |
| `caa6304` | `58a8599` | Step 7: the sketch on measuring a reporting bottleneck, with its link in the README |
| `826decc` | `6eb14af` | Final check: repeat the full check after run 4 and record the report of G-1 to G-6 |
| `b0da0fc` | `04f5a0a` | Remove a private remark of the candidate from five documents |
| `65898fb` | `5522a4f` | Stage 6, attempt 3: verdict FAIL on the git history only |
| `63f5387` | `419e6c0` | Stage 2, attempt 7: plan for the remarks of the third review |
| `4868e49` | `07a8773` | SPEC: name the three extra escapes in the list of unassigned codes |
| `330f8a7` | `7393cd4` | H-1: sketch: five lines corrected after the third review |
| `251a9d7` | `7f13977` | H-2: README: the three extra escapes of the unassigned list |
| `3fa776c` | `b0496dd` | H-3: three tests closed against surviving mutants and the log line |
| `de5e432` | `6f2f04a` | H-4: clean-clone check fails when the test suite writes into the application log |
| `d8aad53` | `9816dfb` | Code report: run 5, tasks H-1 to H-4 |
| `b05688d` | `19fbe9e` | Worklog: run 5 of the coder, the check after it, the trial of the history clean-up |
