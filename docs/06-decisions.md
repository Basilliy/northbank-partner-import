# The candidate's decisions after the third and the fourth review

14.12.2026, Kyiv time. The candidate's words are quoted as written, in Russian.

## 1. The git history

The third review ended with `VERDICT: FAIL` on one defect: a remark of the candidate that is not about the exercise had been removed from the current files, but earlier commits still held it, and the full history is to be published (`docs/06-code-review-3.md`, defect 1). The main session asked the candidate at 19:33, before the verdict, and again after it, whether to rewrite the history before publication (its advice) or to leave it.

**The candidate (20:13):** «а что не так с историей git»

The main session explained: git keeps every earlier version, so in a public repository the remark could be read in an old commit; a rewrite gives the same commits without it and changes the names of the commits; leaving it keeps it readable.

**The candidate (20:14):** «Переписать историю»

Done at 20:16; what was done and the table of old and present commit names are in `docs/commit-names.md`.

## 2. The candidate's active time

The main session could count only the times of the candidate's messages: about 26 minutes up to the critique stage (worklog, the note after stage 4). It could not measure the reading of the critique and the later decisions, and asked the candidate for the figure to put into the README.

**The candidate (20:13):** «моё активное время: около 26 минут до этапа критика.»

**The candidate (20:15):** «время моей работы над задачей 1 час и 17 минут»

The README gives 1 h 17 min as the candidate's figure.

## 3. The Rust sentence of the sketch: not answered at first

The third review asked whether the candidate has experience with Rust, because the first version of the sketch carried a sentence about it that nobody had asked the candidate about. The plan, attempt 7, reworded the sentence so that it says nothing about the candidate. The candidate had not answered by then. The answer is in section 5.

## 4. A phrase of the critique

The fourth review (remark 1) asked the candidate to read two lines before any push: a phrase of `docs/04-critique.md`, repeated in `docs/04-decisions.md`, on where the systems of the candidate's two cases were. The main session put the question to the candidate after the fourth verdict and repeated it until 21:24: leave the phrase or remove it; its advice in the last of these messages was to leave it.

**The candidate (21:25):** «1) Убрать»

## 5. Rust

The main session's question, in the same messages: an earlier sentence of the sketch about the candidate and Rust, which nobody had asked the candidate about, is still in six commits; should it stay there.

**The candidate (21:25):** «2) Опыт есть, убери фразу»; the candidate then quoted the sentence in Russian, and the quotation is left out here on his request to remove it.

So the candidate has experience with Rust. No document of this repository says more about it than this line: the sketch gives no case from practice for its paragraph on a Rust worker, and says so.

## 6. Publication

**The candidate (21:25):** «3) да», in answer to: a public repository on the candidate's GitHub account, created empty by the main session through his browser and filled by his own `git push`.

Sections 4 and 5 were carried out at 21:27 by a second rewrite of the history; `docs/commit-names.md` says what it did.
