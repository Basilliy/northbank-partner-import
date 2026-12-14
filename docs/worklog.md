# Worklog

Kyiv time. Kept while the work goes on. Every time is taken from the clock at the moment of the event. A wrong row is corrected by a new row, never rewritten.

| Time | Stage | Who | What was done |
|---|---|---|---|
| 14.12, 13:45 | Start | candidate | The exercise archive from the company arrived in the chat. |
| 14.12, 13:48 | Start | candidate | The candidate chose the full six-stage pipeline: analysis and grilling, TDD plan, technology and architecture, critic, implementation, code and security review. Each stage is done by a separate agent with a clean context. |
| 14.12, 13:48–13:56 | Setup | Claude (Fable 5.2), main session | The commands from the exercise README were run as written: `composer create-project --prefer-dist laravel/laravel app '^12.0'` (Laravel 12.77.0, PHP 8.3.6), the starter files and fixtures copied in, `php artisan migrate`, `php artisan test`: 3 passed. Composer could not download package archives from GitHub in this environment and cloned each package with git instead; the lockfile is unaffected. Setup is outside the company's three-hour timebox by its own wording. |
| 14.12, 13:56–13:57 | Preparation | Claude (Fable 5.2), main session | Baseline commit of the project as set up. The exercise text saved as received in `docs/00-task.md`. Instructions written for the orchestrator and the analyst in `.claude/agents/`. |
| 14.12, 13:57–14:12 | Stage 1, analysis | analyst agent, Fable 5.2, high effort, clean context | `docs/01-analysis.md` (293 lines: 46 requirement lines verbatim, 20 facts, 20 assumptions, worked examples with exact JSON, questions for the candidate) and a draft of `SPEC.md`. By the agent's report: only the "replace whole days" reading matches the portal totals; the worked numbers come from a reference script outside the repository; behaviour on MySQL or PostgreSQL was not verified. No blocking questions. |
