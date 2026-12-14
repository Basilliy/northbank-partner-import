# SPEC: Northbank ZA in Partners Summary

Written before any code.

## What changes

A new Artisan command imports one Northbank CSV file into the existing `partner_reports` table under the partner key `northbank-za`. A new delivery log records every accepted file, so that an older file cannot silently undo a correction. The summary endpoint, the reporting table and the existing test are not changed. The command and its options are documented in the README.

## Affected data flow

1. An operator runs the command with the path of one delivery file.
2. The whole file is checked before anything is written. If any line is wrong, the command lists the problems with line numbers, exits with a failure and changes nothing.
3. Each row becomes: partner, reporting day, tracking code, campaign, registrations, first deposits, commission in minor units.
   - The reporting day `DD/MM/YYYY` is stored as the same calendar day, `YYYY-MM-DD`. No time zone conversion.
   - `NB-A` becomes campaign 101, `NB-B` becomes 202. Any other code is kept with its own code and no campaign: "unassigned".
   - Commission `123.45` becomes `12345`; `-0.75` becomes `-75`. The conversion is exact, without floating point.
4. The file is compared with the delivery log, one reporting day at a time. The log remembers, in the order of arrival, the figures every accepted file carried for each day. A day in the new file is new, unchanged, a correction (figures never seen for that day) or superseded (figures delivered earlier and later replaced by different ones). The log recognises figures, not file names or bytes: an old file saved again with other line endings is still the old file.
5. If any day is superseded, the command refuses the whole file, names the delivery that holds the current figures, fails and changes nothing. With an explicit override option the file is accepted as a new delivery, and the log records that the override was used and which delivery it displaced.
6. Otherwise, for every reporting day in the file, all stored Northbank rows of that day are replaced by the rows of the file, and the delivery is written to the log, in one all-or-nothing step. Other days and other partners are not touched. If every day is unchanged, the run succeeds and nothing changes, in the report or in the log.
7. The dashboard calls `GET /reports/partners-summary?partner=northbank-za&day=YYYY-MM-DD` as it does for other partners. Unassigned codes of a day appear together as one entry with `"campaign": null`.
8. Operations compare the daily sums of that response with the partner portal.

## What counts as a malformed file

A missing or empty file; a header other than `Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)`; a row without exactly five fields; a date that is not a real `DD/MM/YYYY` day; a count that is not a whole number of zero or more; a commission that is not an optionally negative number with exactly two decimals; an empty tracking code; the same day and code twice in one file.

Windows line endings, a byte order mark, a missing final newline and empty lines are accepted, because they carry no data. The override option never makes a malformed file acceptable.

## Acceptance checks

Each check is a Laravel feature test that reads the result through the endpoint. Totals are registrations / first deposits / commission.

1. The existing test for the `legacy` partner passes unchanged, `routes/web.php` is unchanged, and the response for `legacy` is identical before and after every import.
2. **First delivery.** After `fixtures/initial.csv`, 2026-06-02 returns: unassigned 3 / 1 / 2000, campaign 101 10 / 2 / 12345, campaign 202 5 / 1 / 5000; 2026-06-03 returns: campaign 101 4 / 0 / 0.
3. **Correction.** After `fixtures/replacement.csv`, 2026-06-02 returns: unassigned 2 / 0 / -75, campaign 101 11 / 2 / 12045, campaign 202 5 / 1 / 5000. The code `NB-OLD` from the first file no longer counts. 2026-06-03 is unchanged.
4. **Portal.** After both deliveries the daily sums equal `fixtures/portal.csv`:

   | Day | Dashboard | Portal |
   |---|---|---|
   | 2026-06-02 | 18 / 3 / 169.70 ZAR (16970 minor units) | 18 / 3 / 169.70 |
   | 2026-06-03 | 4 / 0 / 0.00 ZAR (0 minor units) | 4 / 0 / 0.00 |

5. **Replay.** Importing `replacement.csv` a second time succeeds; the endpoint returns exactly the same response for both days and the log still holds two deliveries.
6. **Failed import.** A file with valid rows for both days followed by one malformed row fails and names the line. The endpoint returns exactly what it returned before, for both days, and the log has no new entry. A good file imported afterwards is accepted as usual.
7. **Older file after a newer one.** After both deliveries, `initial.csv` is refused: the command fails, 2026-06-02 still totals 18 / 3 / 169.70 and the log is unchanged. The same holds for `initial.csv` saved again with other line endings and row order.
8. **Override.** The same run with the override option is accepted: 2026-06-02 returns the figures of the first delivery (18 / 4 / 193.45), 2026-06-03 is unchanged, and the log holds a third delivery marked as an override of the second.

## Open business questions

1. **Order of deliveries and the override.** A delivery file carries no date or sequence number, so the system cannot know which file the partner sent later. *Provisional, as built:* the order is the order in which files were accepted here, and figures that were replaced do not come back without the override. To decide: who may use the override (today anyone who can run the command; the log records its use but not the person), and whether it should require a name or a reason. Files loaded for the first time in the wrong order are accepted, so the backfill needs an agreed order before its first file.
2. **Partner key.** Which key will the dashboard use for this partner? *Provisional:* `northbank-za`. A different key returns an empty list, not an error, so it should be confirmed before enabling.
3. **Unassigned codes on the dashboard.** They arrive as one entry with `"campaign": null`. Can the dashboard display it? *Provisional:* keep it and label it "Unassigned". The daily totals match the portal only when these codes are included (18 registrations on 2026-06-02 with them, 16 without).
4. **A code that is assigned later.** If `NB-X` is mapped to a campaign next month, should past days move to that campaign? *Provisional:* yes, by importing the current files again once the mapping is updated. Not built now.
5. **The year-long backfill.** In what form does the year arrive, and are portal totals available for the whole year? *Provisional:* do not start without portal totals for every day. Validate all files without writing, load them on a copy, then reconcile every day.
6. **"Enable".** The endpoint serves a partner as soon as it has rows. *Provisional:* load and reconcile first; the dashboard starts requesting the key only after Operations confirm the comparison.

## Not in this change

The backfill itself; a record of who ran an import and of failed attempts; support for other partners or currencies; any change to the endpoint.
