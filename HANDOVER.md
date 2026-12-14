# Handover for Operations: Northbank ZA in Partners Summary

What exists: the command `php artisan northbank:import {file}` (see [README.md](README.md)). The dashboard endpoint is unchanged. The rule: the last file imported wins for the days it contains.
Run everything from the project root, after the setup in the README.

## 1. Load the two deliveries

```sh
php artisan migrate
php artisan northbank:import fixtures/initial.csv
php artisan northbank:import fixtures/replacement.csv
```

Each day line reads `<day>  <registrations> / <first deposits> / <commission in ZAR> before -> after`: the stored totals before this import, then what the file wrote. The second import prints `2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70`: the correction. Exit code 0 is success, 1 is failure.

## 2. Compare with the portal

In a second terminal: `php artisan serve`. Then, for each day of `fixtures/portal.csv`:

```sh
curl -s 'http://127.0.0.1:8000/reports/partners-summary?partner=northbank-za&day=2026-06-02'
{"data":[{"campaign":null,"registrations":2,"first_deposits":0,"commission_minor":-75},{"campaign":101,"registrations":11,"first_deposits":2,"commission_minor":12045},{"campaign":202,"registrations":5,"first_deposits":1,"commission_minor":5000}]}
```

The sums of the three figures over all elements of the body (an element with `"campaign": null` holds the unassigned codes and is counted):

```sh
curl -s 'http://127.0.0.1:8000/reports/partners-summary?partner=northbank-za&day=2026-06-02' | php -r '$d = json_decode(stream_get_contents(STDIN), true)["data"]; echo array_sum(array_column($d, "registrations")), " / ", array_sum(array_column($d, "first_deposits")), " / ", array_sum(array_column($d, "commission_minor")), "\n";'
18 / 3 / 16970
```

The same request with `day=2026-06-03` returns `{"data":[{"campaign":101,"registrations":4,"first_deposits":0,"commission_minor":0}]}` and the sum `4 / 0 / 0`.

| Day | Dashboard (registrations / first deposits / commission minor) | Portal row | Match |
|---|---|---|---|
| 2026-06-02 | 18 / 3 / 16970 | 18, 3, 169.70 | yes (169.70 ZAR is 16970 minor units) |
| 2026-06-03 | 4 / 0 / 0 | 4, 0, 0.00 | yes |

Unassigned codes are in the portal's figure: 2026-06-02 has 18 registrations with them and 16 without.

What each check proves. The requests above read the database you loaded, through the endpoint the dashboard uses. `php artisan test --filter=portal` proves the code on the fixtures in a throwaway database and says nothing about loaded data. The "after" figures an import prints are what that import wrote.

## 3. Repeat, a wrong file, an older file

```sh
php artisan northbank:import fixtures/replacement.csv
  2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70
php artisan northbank:import fixtures/portal.csv
line 1, header: expected "Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)"
php artisan northbank:import fixtures/initial.csv
  2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45
php artisan northbank:import fixtures/replacement.csv
  2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70
```

A repeat gives equal figures on both sides of the arrow, exit 0. The portal file is not a delivery: exit 1, nothing changed. The older file `initial.csv` is accepted and undoes the correction; the command does not stop it. Importing `replacement.csv` again brings back the portal's figures.

## 4. Checks before the year-long backfill

Before:
- Portal totals for every day to be loaded.
- An agreed, numbered order of the files. The command cannot know it, because a file carries no date or number.
- A delivery log is not built. Until it exists, keep the output of every run as the only record of what was loaded when: once per shell `set -o pipefail`, then `php artisan northbank:import <file> | tee -a imports.log; echo "exit $?"`. Without `pipefail` the exit code shown is that of `tee`, always 0, even after a failed import.
- A first full run on a copy of the database: `cp database/database.sqlite /tmp/copy.sqlite`, then `DB_DATABASE=/tmp/copy.sqlite php artisan northbank:import <file>`.

During: read every before and after line. A day that had figures and now shows other figures, where no correction was expected, means an older file may have overwritten a newer one. Stop, compare that day with the portal and, if the older figures won, import again, in the agreed order, every file that comes after the wrongly imported one.

After: every day against the portal on all three figures; every unassigned code listed and confirmed with the partner; calendar days that have no rows; a copy of the database file kept to return to.

## 5. Known limits

- A file cut at a line end is still valid and loses the rows after the cut.
- A day the partner withdrew from a later file stays as it was.
- Rows changed by hand in the database are put back only when their file is imported again.
- An import can fail with `Import failed:` and a database message (`database is locked`, or `cannot rollback - no transaction is active`) when something else writes to the database while it runs: another import, or dashboard requests. In the two reviews it was seen for a year of 146,000 rows imported while the endpoint was requested every 0.1 s (4 of 6 runs), for two imports of 75,000 rows started at the same moment (8 of 12 trials) and for a file of 1,000,000 rows under ten requests a second (3 of 3); in other runs of the same sizes it did not happen, so no file size is safe. Nothing is changed; run it again, and run the backfill while the dashboard is quiet.
- A file whose day totals pass the limits (2147483647 sign-ups or first depositors, 9999999999999999.99 of commissions without their signs, on one day), or with a tracking code over 255 bytes, is refused. Rows put into the table by other means can still make a day's sum overflow; then the endpoint and every import of that day fail until those rows are removed by SQL.
- The endpoint has no authentication, as in the starter. `APP_DEBUG=true` in `.env.example` shows a debug page with SQL and paths on an error; set it to `false` on any machine others can reach.

## 6. Unfinished, and how each would be verified

- The year-long backfill itself: run it as in section 4 and compare every day with the portal.
- A delivery log: it must record deliveries, not refuse them (`SPEC.md`, open question 1). Verify with the sequence of section 3.
- A comparison tool for a whole year: today it is the request of section 2 per day.
- Waiting instead of failing when another writer overlaps (a retry of the transaction): verify by repeating the overlap runs of section 5; no `Import failed:`.
- Other databases: run `php artisan test` on MySQL and on PostgreSQL. Only SQLite was used.
- PHP 8.2 and 8.4: only PHP 8.3 was available. Run `composer install` and `php artisan test` on each.
- The partner key, the null campaign on the dashboard, and "enable": outside this repository (`SPEC.md`, open questions 2, 3 and 5).
