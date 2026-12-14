# Stage 4. The candidate's decisions on the critique

The critic's verdict: `docs/04-critique.md`, `VERDICT: PASS`, no blocking defect, nine non-blocking remarks and five decisions for the candidate. The main Claude session retold the main finding (remark 1: a sequence of four valid files in which the refusal of the delivery log leaves a wrong day) and the five decisions, each with its advice, at 16:24 on 14.12. The candidate answered at 17:07. The answers are recorded word for word.

| No | Question | Claude's advice | Candidate's answer |
|---|---|---|---|
| 1 | The delivery log and the override | Drop them and return to "the last file wins": totals before and after in the command output, the question kept in `SPEC.md`, a delivery log named as a condition for the backfill | «побеждает последний файл» |
| 2 | How the three hours are counted | Keep the decision: the candidate's active time only. The risk of a literal reading by the company stays | «оставить как решил, по активному времени» |
| 3 | Public repository | Change to a private repository with reviewer access, or a ZIP with the git history: a public repository publishes the company's exercise text and the candidate's account of two cases from practice | «Публичный репозиторий» |
| 4 | The skeleton files (`.github/`, `CHANGELOG.md`, `.styleci.yml`) and Pint | Keep the earlier decision ("do not delete") | «Удаляй, если это большая проблема» |
| 5 | Confirm what the main session took as agreed: the whole-line quoting check and the removal of Pint | — | not answered |

## Decisions

1. **The delivery log and the override are not built.** This reverses decisions 2 and 3 of the grilling (`docs/01-grilling.md`). The rule is "the last file imported wins for its days". The command shows the totals of each day before and after. The order of deliveries stays an open business question in `SPEC.md`, and a delivery log is named in the handover as a condition for the year-long backfill.
2. **Only the candidate's active time counts towards the three hours**, as decided in the grilling. The handover states both figures.
3. **The work is submitted as a public GitHub repository**, as decided in the grilling, against the advice given here.
4. **The three skeleton paths are removed.** The candidate left the judgement to the main session ("delete if it is a big problem"). The main session's judgement, stated to the candidate: it is not a large problem, but it is a risk with no benefit. The three paths are not part of the exercise and would not exist after the `--prefer-dist` install the exercise prescribes; they are here only because this environment cloned the skeleton with git. Kept, they start a daily test run in the public repository on PHP 8.2, 8.3 and 8.4 that cannot be tried before publication. This reverses `docs/02-decisions.md`.
5. **Not answered, so still an inference of the main session:** the whole-line quoting check with its three test cases, and the removal of the dev dependency `laravel/pint` so that the lockfile installs on PHP 8.2 (the exercise says "PHP 8.2+"; `laravel/pint v1.32.3` in the lockfile requires PHP 8.3, verified by the main session). Both stay in the plan. The candidate has been told twice that they are treated as agreed unless they object.

## Non-blocking remarks

Remarks 3 to 7 and 9 of the critique are corrections of facts and of documents, not decisions. They are returned to the authors of the documents together with the decisions above. Remark 2 (the candidate's active time was not recorded as a figure) is answered in `docs/worklog.md`. Remark 8 (inferred agreement) is answered by decision 5.
