# SPEC: Northbank ZA in Partners Summary

Written before any code. On 14.12.2026, after the code review, the rules for a tracking code, for the totals of one day and for printed text were tightened.

## Affected data flow

1. An operator runs a new Artisan command with the path of one Northbank CSV file. The summary endpoint and the `partner_reports` table are not changed.
2. The whole file is checked first. If it is malformed, the command lists every problem with its line number, fails and changes nothing.
3. Rows are stored under the partner key `northbank-za`. `DD/MM/YYYY` becomes the same calendar day `YYYY-MM-DD`, with no time zone conversion. `NB-A` is campaign 101, `NB-B` is 202; any other code is kept without a campaign ("unassigned"). Commission becomes exact integer minor units: `-0.75` is `-75`.
4. For every reporting day in the file, all stored Northbank rows of that day are replaced by the file's rows, all or nothing. Other days and other partners are not touched. The command prints each day's totals before and after.
5. The dashboard reads `GET /reports/partners-summary?partner=northbank-za&day=YYYY-MM-DD`. A day's unassigned codes appear as one entry with `"campaign": null`.

A file is **malformed** if:

- it is missing, unreadable, empty or has no data rows;
- its header is not exactly `Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)`;
- a row does not have five fields, or a field has broken CSV quoting or a line break inside quotes;
- a date is not a real `DD/MM/YYYY` day;
- a count is not 1 to 10 digits with a value up to 2147483647;
- a commission is not an optional `-`, 1 to 16 digits, a point and two digits;
- a tracking code is empty, longer than 255 bytes, or begins or ends with a space or an ASCII control character;
- on one reporting day the sign-ups or the first depositors add up to more than 2147483647, or the commissions, added without their signs, to more than 9999999999999999.99;
- a day and code occur twice;
- a carriage return appears outside a CRLF line ending.

CRLF line endings, a byte order mark, a missing final newline, empty lines and correctly quoted fields without a line break inside are accepted.

Text taken from the file or from its path is printed with every byte outside printable ASCII, and the backslash, as `\xHH`; in the list of unassigned codes a comma and parentheses inside a code are printed as `\x2C`, `\x28` and `\x29` as well.

## Acceptance checks

Laravel feature tests that read the endpoint. Figures: registrations / first deposits / commission in minor units.

1. The existing `legacy` test and `routes/web.php` are unchanged; the `legacy` response is the same after every import.
2. **First delivery.** After `fixtures/initial.csv`, 2026-06-02 returns unassigned 3 / 1 / 2000, campaign 101 10 / 2 / 12345, campaign 202 5 / 1 / 5000; 2026-06-03 returns campaign 101 4 / 0 / 0.
3. **Correction.** After `fixtures/replacement.csv`, 2026-06-02 returns unassigned 2 / 0 / -75, campaign 101 11 / 2 / 12045, campaign 202 5 / 1 / 5000; 2026-06-03 is unchanged.
4. **Portal.** The daily sums then equal `fixtures/portal.csv`: 18 / 3 / 16970 and 4 / 0 / 0.
5. **Replay.** Importing `replacement.csv` again succeeds: its days are written again and both responses stay the same.
6. **Failed import.** A file with valid rows for both days and one malformed row fails and names the line; both responses stay the same.

## Open business questions

1. **Order of deliveries.** A file carries no date or number, so the last file imported wins for its days. If `initial.csv` is run again after `replacement.csv`, 2026-06-02 goes back from 18 / 3 / 169.70 to 18 / 4 / 193.45; the command prints that change and does not stop it. *Provisional:* accept this for single deliveries and compare with the portal after each import. Before the year-long backfill, agree the order of the files and add a delivery log. A log that refuses older figures is not built now: a partner can legitimately return a day to its earlier figures, and the refusal would block that correction.
2. **Partner key.** *Provisional:* `northbank-za`. Another key returns an empty list, not an error.
3. **Unassigned codes.** Can the dashboard show `"campaign": null`? *Provisional:* keep it, labelled "Unassigned"; the portal counts these codes (18 registrations on 2026-06-02 with them, 16 without).
4. **A code assigned later.** Should past days move to its campaign? *Provisional:* yes. Not built: the mapping is fixed in the code; after a change the files must be imported again in their original order.
5. **Backfill and "enable".** The endpoint serves a partner as soon as it has rows. *Provisional:* backfill only with portal totals for every day, on a copy first; the dashboard requests the key after Operations confirm the comparison.
