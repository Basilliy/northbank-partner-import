# Commit names: the two rewrites of 14.12.2026

The history of this repository was rewritten twice on 14.12.2026 (Kyiv time), both times before anything was published and both times on the candidate's decision (`docs/06-decisions.md`). Documents and worklog rows name commits by the names they had when the lines were written. They were left as written. The table at the end gives the present name for each.

## The first rewrite, 20:15–20:16

Reason: one remark of the candidate that is not about the exercise had been written into the record of the questionnaire and copied from there into four documents. The third review (`docs/06-code-review-3.md`, defect 1) found that removing it from the current files was not enough while earlier commits still held it.

What it did: in every commit after the baseline it removed the remark from five documents, in each wording it had there: the words that the removal commit (`b0da0fc` by its first name) took out of the current files, and an earlier sentence of the plan that held the same remark in other words. Every rewritten version of the record of the questionnaire therefore carries the note of an omission that was decided only at 19:32. The fourth review checked this rewrite pair by pair (`docs/06-code-review-4.md`).

## The second rewrite, 21:27

Reason: two wordings about the candidate that agents had written and the candidate did not want published (`docs/06-decisions.md`, sections 4 and 5).

1. A sentence of the first version of the sketch about the candidate and Rust, which nobody had asked the candidate about, and the places that quoted or retold it: two lines of the plan, one row of the worklog, one line of the code report, one remark of the third review. In the six commits whose sketch held it, the sentence now reads as the plan later reworded it. In the other places the wording is replaced by a note in square brackets that says so; in the third review two sentences that explained how the wording reads were replaced by such a note as well.
2. A phrase of the critique, repeated in the record of the decisions after it, on where the systems of the candidate's two cases were. Both places now say only what the record of the questionnaire says: two cases from practice.

This rewrite changed the files of the last commit too, in those places: `docs/04-critique.md`, `docs/04-decisions.md`, `docs/05-code-report.md`, `docs/06-code-review-3.md`, `docs/worklog.md`. Remarks 1 and 7 of the fourth review describe the state before it.

## What both rewrites kept and what they changed

Kept: the number and order of the commits, their authors, dates and messages; every file outside the places named above, byte for byte; the baseline commit `516f1ad`, with its name.

Changed besides the removed words: the names of the commits. After the first rewrite every commit but the baseline had a new name. After the second, the baseline and the 13 commits before the critique kept the name they had, and the 64 later ones got a new one. Commits are signed by the environment they are made in; a rewritten commit loses that signature, so only the baseline and the commits made after 21:27 carry one.

## The table

"First name": before 20:16. "Second name": between 20:16 and 21:27. A dash: the commit did not exist yet.

| First name | Second name | Present name | Commit message |
|---|---|---|---|
| `516f1ad` | `516f1ad` | `516f1ad` | Baseline: Laravel 12 project, starter files and fixtures of the exercise, unchanged |
| `4cb2392` | `115ebef` | `115ebef` | Add the worklog and the instructions for the orchestrator and the analyst |
| `2ee0914` | `a61ee6e` | `a61ee6e` | Stage 1: analysis by a clean-context agent and a draft of SPEC.md |
| `396cc3f` | `09d82cb` | `09d82cb` | Stage 1: the candidate's decisions from the grilling |
| `8133898` | `692f597` | `692f597` | Stage 1: final SPEC.md and the analysis after the grilling, before any code |
| `6a84b34` | `ecb69c4` | `ecb69c4` | Stage 2: TDD implementation plan by a clean-context agent |
| `ba6bf04` | `7274e1c` | `7274e1c` | Decision: keep the stock files of the Laravel skeleton |
| `810e269` | `5f22de0` | `5f22de0` | Plan, attempt 2: keep the skeleton files; make the lockfile install on PHP 8.2 |
| `3abb6c7` | `b307f7d` | `b307f7d` | Stage 3, round 1: technology proposal by the architect agent (not yet agreed) |
| `9804a51` | `6090ba2` | `6090ba2` | Worklog: the candidate agreed the technology proposal without objections |
| `832cfb3` | `3dc5fe5` | `3dc5fe5` | Stage 3: technology spec agreed; architecture proposal with diagrams (not yet agreed) |
| `91281a3` | `600a100` | `600a100` | Worklog: the candidate agreed the architecture proposal without objections |
| `47ff6b8` | `f2f2dd2` | `f2f2dd2` | Stage 3: architecture spec agreed by the candidate without objections |
| `314991a` | `6fda071` | `6fda071` | Plan, attempt 3: align with the agreed specs; instruction for the critic |
| `9d45144` | `e1fd76a` | `c79ead1` | Stage 4: critique by a clean-context agent, verdict PASS with nine remarks |
| `4c23609` | `fe60818` | `372f458` | Stage 4: the candidate's decisions on the critique |
| `a2730bf` | `98fb8b4` | `77edc68` | Rework after the critique: SPEC.md and the analysis without the delivery log |
| `19ac1af` | `96f8679` | `0d8fa71` | Plan, attempt 4: no delivery log; the last file wins; remarks of the critic answered |
| `16dace1` | `b49caa9` | `c97d840` | Rework after the critique: specifications and plan for 'the last file wins' |
| `4cd9008` | `be3c3d6` | `26c2ba6` | Step 1: the first delivery reaches the dashboard |
| `e3a41a3` | `0987081` | `1f2e48c` | Step 2: correction and replay replace whole days, all or nothing |
| `88f2383` | `11c48e7` | `901efe2` | Step 3: a malformed file fails and leaves the report intact |
| `bd3151b` | `8b40d9f` | `4345963` | Step 3: correct the case count in the code report |
| `90312e3` | `c4cbe7e` | `7b2a487` | Worklog: coder run 1 (steps 1-3) |
| `e7485b0` | `4eb404e` | `bd4b316` | Step 4: README with the documented command; remove laravel/pint and the skeleton files |
| `675201f` | `0711cc3` | `60c9867` | Step 5: HANDOVER.md for Operations |
| `f070fcb` | `57772ee` | `f4461c9` | Step 5: correct the line count and the copy check in the code report |
| `01bb5a1` | `3003856` | `e0d6457` | Step 6: the clean-clone check |
| `f541e44` | `c1f3c44` | `3dfeb2c` | Final check: report the full clean-clone run, the acceptance checks and the limits |
| `026fcf9` | `424c6c3` | `a148d7d` | Worklog: coder run 2 (steps 4-6), stage 5 done |
| `dae4744` | `d63fef4` | `8b33840` | Stage 6: code and security review by a clean-context agent, verdict FAIL |
| `6ea7d79` | `992891a` | `f5574fb` | Plan, attempt 5: tasks for the fixes after the code review |
| `5e2ed44` | `4879fa3` | `1328f1d` | SPEC.md and the analysis: rules tightened after the code review |
| `9e2a717` | `3ce05d4` | `b9d65b9` | Specifications: aligned with the fixes planned after the code review |
| `b887e52` | `afcc6e0` | `fd2adce` | Plan and specifications: the log entry after the review; wording as in SPEC.md |
| `99c9bc6` | `541e97f` | `76e40df` | Fix F-1: test more days than one chunk (T2.8) |
| `88a9e2d` | `7d1a3bf` | `f8b196c` | Fix F-2: NorthbankFile::printable() and the 60-byte cut in problem texts |
| `3f29fb2` | `e482e49` | `542ecde` | Fix F-3: write every line raw; the argument and the codes through printable() |
| `e6f38f9` | `545bb59` | `ad172a7` | Fix F-4: O-4 message through printable(); Log::error with four context keys |
| `f4d69e9` | `34a7d09` | `21c28bb` | Fix F-5: build the lines of O-2 inside the transaction |
| `6137d19` | `1ca262f` | `777b4e5` | Fix F-6: Tracking ID of at most 255 bytes, no space or control character at an end |
| `d315eeb` | `358ee16` | `9d11ff4` | Fix F-7: day totals obey the limit of a single value |
| `abdbfc8` | `2d24a1d` | `ad58f05` | Fix F-8: README lists as in SPEC.md, printed text, exit 255, APP_DEBUG |
| `fa1d2bc` | `0df10dd` | `9ee28c8` | Fix F-9: HANDOVER pipefail form, lock text, new limits, access |
| `fa6bbc9` | `8e59fce` | `1de7b00` | Fix F-10: clean-clone check runs the handover's tee form; ignore ._* files |
| `b6ffef6` | `652fa4e` | `72ec027` | Add case X16: a line break inside quotes is malformed |
| `b3d6100` | `a24d432` | `68a1c5f` | Worklog: fixes after the code review; start of review attempt 2 |
| `a2601fc` | `e685b8c` | `14c45a9` | Stage 6, attempt 2: verdict PASS; six non-blocking remarks |
| `e720fc5` | `0b71730` | `cf46b40` | Plan, attempt 6: remarks of the second review and the sketch |
| `0bf79fa` | `97beb28` | `0a17205` | Specifications: aligned with attempt 6 of the plan |
| `d63396e` | `048ceb8` | `c21ce83` | Fix G-1: a failed write with an unwritable log still prints the two lines of O-4 |
| `cf18697` | `33c3ed7` | `77479f7` | Fix G-2: show a comma and parentheses of an unassigned code as \x2C, \x28, \x29 |
| `9fc7d9a` | `1eeeb75` | `7894edb` | Fix G-3: test that the file name in the log goes through rule P |
| `1b49cfd` | `c6441d2` | `1af522f` | Fix G-4: README says what the command does with text from the file |
| `7142f8c` | `ff9fbed` | `bd5b4cd` | Fix G-5: HANDOVER states the lock runs of the two reviews, names waiting as unfinished |
| `caa6304` | `58a8599` | `991d642` | Step 7: the sketch on measuring a reporting bottleneck, with its link in the README |
| `826decc` | `6eb14af` | `1c73c9a` | Final check: repeat the full check after run 4 and record the report of G-1 to G-6 |
| `b0da0fc` | `04f5a0a` | `7ebc049` | Remove a private remark of the candidate from five documents |
| `65898fb` | `5522a4f` | `1ee7cba` | Stage 6, attempt 3: verdict FAIL on the git history only |
| `63f5387` | `419e6c0` | `7c93f66` | Stage 2, attempt 7: plan for the remarks of the third review |
| `4868e49` | `07a8773` | `fd3e20f` | SPEC: name the three extra escapes in the list of unassigned codes |
| `330f8a7` | `7393cd4` | `acfd018` | H-1: sketch: five lines corrected after the third review |
| `251a9d7` | `7f13977` | `95b6ae2` | H-2: README: the three extra escapes of the unassigned list |
| `3fa776c` | `b0496dd` | `c8f4708` | H-3: three tests closed against surviving mutants and the log line |
| `de5e432` | `6f2f04a` | `fb4ebe8` | H-4: clean-clone check fails when the test suite writes into the application log |
| `d8aad53` | `9816dfb` | `75ae893` | Code report: run 5, tasks H-1 to H-4 |
| `b05688d` | `19fbe9e` | `fc64e28` | Worklog: run 5 of the coder, the check after it, the trial of the history clean-up |
| — | `bf7085a` | `3a6bcc0` | After the third review: the candidate's decisions, the table of commit names, the time cells of the README |
| — | `cf60056` | `0d6a2df` | Worklog: checks after the rewrite, start of the fourth review |
| — | `e1f0957` | `d4c7a9a` | Stage 6, attempt 4: verdict PASS; the note on the rewrite made exact |
| — | `7da0094` | `73e53a9` | Stage 2, attempt 8: plan for the remarks of the fourth review |
| — | `79ff6bb` | `11b8090` | I-1: sketch line 19 says what the sources say about repetitions |
| — | `7165975` | `bfbcd72` | I-2: test T2.12, any failure inside the transaction is reported |
| — | `77008e2` | `0c61329` | I-3: the clean-clone script states that it runs on Linux only |
| — | `60ec16f` | `5ac1b8a` | Code report: run 6, tasks I-1 to I-3 |
| — | `e3c0fdc` | `745b866` | Worklog: run 6 of the coder and the check after it |
| — | `03d7a5a` | `608408e` | Worklog: tests on PHP 8.2 and 8.4, the candidate's first run on his Mac |
| — | `65ce9b4` | `077a623` | Worklog: the final check on the candidate's Mac, PHP 8.2 and 8.4 |
