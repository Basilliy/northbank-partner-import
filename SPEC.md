# SPEC: Northbank ZA in Partners Summary

> **Draft.** Written before any code. Open points are marked; the final version replaces this one before implementation starts.

## What changes

One new Artisan command imports one Northbank CSV file into the existing `partner_reports` table, under the partner key `northbank-za`. The summary endpoint, its route, the table and the existing test are not changed.

## Affected data flow

1. An operator runs the command with the path of one delivery file.
2. The whole file is checked before anything is written. If any line is wrong, the command lists the problems with line numbers, exits with a failure and changes nothing.
3. Each row becomes: partner, reporting day, tracking code, campaign, registrations, first deposits, commission in minor units.
   - The reporting day `DD/MM/YYYY` is stored as the same calendar day, `YYYY-MM-DD`. No time zone conversion.
   - `NB-A` becomes campaign 101, `NB-B` becomes 202. Any other code is kept with its own code and no campaign: "unassigned".
   - Commission `123.45` becomes `12345`; `-0.75` becomes `-75`. The conversion is exact, without floating point.
4. For every reporting day present in the file, all stored Northbank rows of that day are replaced by the rows of the file, in one all-or-nothing step. Days that are not in the file, and other partners, are not touched.
5. The dashboard calls `GET /reports/partners-summary?partner=northbank-za&day=YYYY-MM-DD` as it does for other partners. Unassigned codes of a day appear together as one entry with `"campaign": null`.
6. Operations compare the daily sums of that response with the partner portal.

## What counts as a malformed file

A missing or empty file; a header other than `Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)`; a row without exactly five fields; a date that is not a real `DD/MM/YYYY` day; a count that is not a whole number of zero or more; a commission that is not an optionally negative number with exactly two decimals; an empty tracking code; the same day and code twice in one file.

Windows line endings, a byte order mark, a missing final newline and empty lines are accepted, because they carry no data.

## Acceptance checks

1. The existing test for the `legacy` partner passes unchanged, and `routes/web.php` is unchanged.
2. **First delivery.** After `fixtures/initial.csv`, the endpoint returns for 2026-06-02: unassigned 3 / 1 / 2000, campaign 101 10 / 2 / 12345, campaign 202 5 / 1 / 5000; and for 2026-06-03: campaign 101 4 / 0 / 0.
3. **Correction.** After `fixtures/replacement.csv`, 2026-06-02 returns: unassigned 2 / 0 / -75, campaign 101 11 / 2 / 12045, campaign 202 5 / 1 / 5000. The code `NB-OLD` from the first file no longer counts. 2026-06-03 is unchanged.
4. **Portal.** After both deliveries the daily sums equal `fixtures/portal.csv`:

   | Day | Dashboard: registrations / first deposits / commission | Portal |
   |---|---|---|
   | 2026-06-02 | 18 / 3 / 169.70 ZAR (16970 minor units) | 18 / 3 / 169.70 |
   | 2026-06-03 | 4 / 0 / 0.00 ZAR (0 minor units) | 4 / 0 / 0.00 |

5. **Replay.** Importing the same file a second time succeeds and the endpoint returns exactly the same response for both days. No duplicates, no double counting.
6. **Failed import.** A file with valid rows for both days followed by one malformed row fails, names the line, and the endpoint returns exactly what it returned before, for both days.
7. **Other partners.** The response for `legacy` is identical before and after every import.
8. Each check is a Laravel feature test that reads the result through the endpoint, not from the table.

## Open business questions

1. **Partner key.** Which key will the dashboard use for this partner? *Provisional:* `northbank-za`. A different key returns an empty list, not an error, so it should be confirmed before enabling.
2. **Unassigned codes on the dashboard.** They arrive as one entry with `"campaign": null`. Can the dashboard display it? *Provisional:* keep it and label it "Unassigned". The daily totals match the portal only when these codes are included (18 registrations on 2026-06-02 with them, 16 without).
3. **An older file run after a newer one.** A delivery file carries no date or sequence number, so the import cannot tell which file is newer. Today the last file imported wins for its days: re-running `initial.csv` after `replacement.csv` would bring back 18 / 4 / 193.45 for 2026-06-02. *Provisional:* accept this for now, show the totals before and after in the command output, and compare with the portal after every import. Before the backfill, either agree a fixed delivery order or add a delivery log that refuses a superseded file.
4. **A code that is assigned later.** If `NB-X` is mapped to a campaign next month, should past days move to that campaign? *Provisional:* yes, by importing the affected files again once the mapping is updated. Not built now.
5. **The year-long backfill.** In what form does the year arrive (one file per day, per month, with corrections?), in which order, and are portal totals available for the whole year? *Provisional:* do not start the backfill without portal totals for every day and a fixed order of files. First validate all files without writing, then load them on a copy, then reconcile every day.
6. **"Enable".** The endpoint serves a partner as soon as it has rows. *Provisional:* load and reconcile first; the dashboard starts requesting the key only after Operations confirm the comparison.

## Not in this change

The backfill itself, a delivery log, support for other partners or currencies, and any change to the endpoint.
