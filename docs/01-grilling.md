# Stage 1. Grilling

The purpose of the grilling is to clarify the analysis. The analyst left assumptions in `docs/01-analysis.md` and a short list of questions that cannot be answered from the exercise text or the repository. The main Claude session puts them to the candidate one at a time, each with a recommendation. The candidate decides. Answers are recorded word for word, in the language of the answer.

Questions whose answer follows from the exercise text or the repository are not asked here: the analyst closed them with recorded assumptions (`docs/01-analysis.md`, section 3) and the critic checks them at stage 4.

## 1. How are the "three hours" counted?

**Asked:** 14.12, 14:12. **Answered:** 14.12, 14:49.

**Why it is the candidate's question:** the exercise says "Timebox the required work to three hours after setup" and "Stop at three hours even if you skip the extension". It does not say whether the working time of AI agents counts. The scope of every later stage depends on the answer.

**Claude's advice:** count only the candidate's active time, as in the candidate's previous exercise, and say so openly in the handover with both figures: the candidate's time and the agents' time. The risk named with the advice: the company may read the rule literally.

**The other option offered:** three hours by the clock from the end of setup (until 16:57 on 14.12), with fewer stages and the unfinished work recorded.

**Candidate's answer:** «считать как в прошлый раз, только моё активное время»

**Decision:** only the candidate's active time counts towards the three hours. The working time of the agents does not. The worklog records both, and the handover states both figures.

## 2. Is a guard against an older file run after a newer one built now?

**Asked:** 14.12, 14:49. **Answered:** 14.12, 14:49.

**Why it is the candidate's question:** it is a decision about scope. The exercise asks that "an operator must be able to repeat a delivery safely"; a replay of the same file is safe under the plain rule "the last file imported wins", but an older file run after a newer one silently restores the old figures (18 / 4 / 193.45 instead of 18 / 3 / 169.70 for 2026-06-02), and the file carries no delivery date or number.

**Advice of the analyst and of Claude:** do not build the guard. Show the totals before and after in the command output, put the question to the company in `SPEC.md`, and name a delivery log in the handover as a condition for the backfill.

**The other option offered:** build a delivery log now: a table with a fingerprint of every file, and the command refuses a file that a later delivery has already replaced.

**Candidate's answer:** «построить журнал поставок сейчас»

**Decision:** the delivery log is built now, against the advice. The analyst defines its rules in the analysis and in `SPEC.md`; the question stays in `SPEC.md` as an open business question with this as the provisional answer.

## 3. Can an operator override the refusal of the delivery log?

**Asked:** 14.12, 14:49. **Answered:** 14.12, 14:50.

**Why it is the candidate's question:** it follows from answer 2 and is a product decision. A legitimate case exists: the partner withdraws a correction and sends the earlier figures again; such a file is byte for byte the old one, and the log would refuse it.

**Claude's advice:** refuse by default, with an explicit flag (for example `--force`) that lets such a file through and leaves a record in the log that the override was used. Who may use the override stays a question to the business in `SPEC.md`.

**The other option offered:** a hard refusal with no override.

**Candidate's answer:** «отказ по умолчанию и явный флаг»

**Decision:** the command refuses a superseded file by default; an explicit flag overrides the refusal, and the use of the override is recorded in the delivery log.

## 4. Is the optional extension done, and which one?

**Asked:** 14.12, 14:50. **Answered:** 14.12, 14:53.

**Why it is the candidate's question:** the exercise leaves the choice to the candidate: an independent Python reconciliation check, or a sketch of how to measure a reporting bottleneck and decide whether ClickHouse or a Rust worker would help, or nothing.

**Claude's advice:** the Python check: small, verified by running, and it answers the request of Operations directly.

**The other options offered:** the sketch about ClickHouse; or nothing beyond the core.

**Candidate's answer:** «набросок про ClickHouse»

**Decision:** the optional extension is the sketch: how to measure a reporting bottleneck and decide whether ClickHouse or a Rust worker would help. It is written after the core is done and reviewed.

## 5. Is the sketch built on the candidate's own experience or on engineering reasoning alone?

**Asked:** 14.12, 14:53. **Answered:** 14.12, 14:57 and 15:00.

**Why it is the candidate's question:** only the candidate knows their experience, and at the demonstration they will be asked where the criteria in the sketch come from.

**Claude's advice:** give three to five facts from the candidate's own experience in their own words; the agent builds the sketch around them and adds no fact about the candidate.

**The other option offered:** a neutral sketch with no reference to experience.

**Candidate's answer (14:57):** «дай три-пять фактов из своего опыта своими словами: Я могу описать 2 момента из своей практики, которые первый вспомнил. Один из них связан с логированием, второй связан с аналитикой данных. Что было связано у нас с логированием? У нас очень много логов хранилось непосредственно в файлах на сервере, что очень сильно мешало выстроению статистики по ним, ибо много данных, которые к нам приходили от платежных систем, от пользователей и еще из других источников, складировались именно в логах. И, соответственно, для разработчиков было очень неудобно искать по логам, из-за этого выстраивать свою работу, находить ошибки и, как бы то ни было, в других контекстах с логами взаимодействовать. Поэтому было принято решение, что мы все наши логи переносим в ClickHouse. На основе этих логов мы смогли построить очень удобную метрику как для руководителя команды, так и для менеджмента, так и для руководителя IT-отдела и непосредственно для самих разработчиков, что очень сильно бустануло нашу продуктивность, ибо теперь тратилось значительно меньше времени на анализ какой бы то ни было новой фичи. То есть, условно, реально мы могли еще там во вторник какую-то новую идею от разработчика обсудить, эту идею внести на стейджинг, часть данных с прода прокинуть по стейджу, потом по записям в кликхаусе посмотреть, какие статистические метрики мы собрали, и на основе этого делать вывод, хорошая фича, плохая фича, даем добро на MVP, либо не, ну, даем добро на дальнейшее развитие после MVP, потому что, понятное дело, что мы накидывали данные именно на готовый MVP, который участник команды делал с помощью нейронок. Второй случай – это работа с аналитикой данных. Вот поскольку аналитики не всегда хорошо понимают разработчики, а разработчики не всегда хорошо понимают аналитиков, то было принято решение, что все наши отчеты, которые мы отдаем аналитикам, строятся на основе данных из ClickHouse. Почему так? Все очень просто. Данных было очень много, и Postgres база не справлялась с такими нагрузками в те периоды времени, которые были нужны аналитикам. То есть Postgres база могла делать отчеты, но она не могла их делать вовремя и в нужном качестве. Поэтому, помимо того, что мы все эти отчеты перенесли в ClickHouse, так же самое мы переделали полностью все формирование, все выписки, все запросы и всю другую экосистему по работе с аналитиками и маркетологами в окружении ClickHouse.»

**Follow-up asked by Claude (14:57):** does the candidate remember the order of the figures.

**Candidate's answer (15:00), without its first words, a private remark that is not about the exercise:** «порядок цифр: объём логов - На одну фичу приходилось,  примерно от 5 до 10 гигабайт, объём данных - Один отчет для маркетологов мог строиться на основании от 20 до 40 гигабайтов данных. Генерация отчета на "Постгресе" могла занимать от 40 минут до часа, а ClickHouse смог ускорить этот процесс до 20 минут максимум.»

**Decision:** the sketch is built on these two cases and these figures. Facts about the candidate beyond what is quoted here are not added by any agent. In short, in English:

- Logs: application logs (payment systems, users, other sources) lived in files on the servers, which made searching and statistics hard for developers. All logs were moved to ClickHouse; about 5 to 10 GB of logs per feature. Metrics for the team lead, management, the head of IT and the developers were built on them, and a new idea could be judged within days from the metrics collected on staging with part of the production data.
- Reports: one report for marketing was built on 20 to 40 GB of data. On PostgreSQL it took 40 minutes to an hour; on ClickHouse at most 20 minutes. The reports, extracts and queries for analysts and marketing were rebuilt around ClickHouse.

## 6. In what form is the work submitted?

**Asked:** 14.12, 14:57 and again 15:01. **Answered:** 14.12, 15:02.

**Why it is the candidate's question:** the exercise says only "Submit the app source and Composer lockfile, excluding vendor/, .env and local database files". The channel and what goes with the source are the candidate's choice.

**Claude's advice:** a public GitHub repository and a link in the reply to HR. The history shows that `SPEC.md` was written before the code. `docs/` and `.claude/` stay in; the stock Laravel `README.md` is replaced.

**The other option offered:** a ZIP archive with the application, `SPEC.md` and the handover only.

**Candidate's answer:** «публичный репозиторий на GitHub и ссылка в ответе HR»

**Decision:** a public GitHub repository with the full history, `docs/` and `.claude/` included; the stock `README.md` is replaced by the project's own.
