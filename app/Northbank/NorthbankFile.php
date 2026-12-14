<?php

namespace App\Northbank;

/**
 * Bytes of one Northbank ZA CSV file to rows grouped by reporting day, or to the list of problems.
 * No database, no file system, no output.
 */
final class NorthbankFile
{
    public const PARTNER = 'northbank-za';

    public const HEADER = ['Report Date', 'Tracking ID', 'Sign Ups', 'First Depositors', 'Net Commission (ZAR)'];

    public const CAMPAIGNS = ['NB-A' => 101, 'NB-B' => 202];

    // Each field is either free of " and ,, or wholly enclosed in quotes with inner quotes doubled.
    private const QUOTING = '/^(?:[^",]*|"[^"]*(?:""[^"]*)*")(?:,(?:[^",]*|"[^"]*(?:""[^"]*)*"))*\z/';

    /**
     * @param  list<string>  $problems  in line order; empty when $days is usable
     * @param  array<string, list<array>>  $days  'YYYY-MM-DD' ascending => rows in file order, ready for insert()
     */
    private function __construct(public readonly array $problems, public readonly array $days) {}

    public static function parse(string $bytes): self
    {
        // One byte order mark is dropped; CRLF or LF ends a line; line numbers are physical, from 1.
        if (str_starts_with($bytes, "\xEF\xBB\xBF")) {
            $bytes = substr($bytes, 3);
        }

        $problems = [];
        $days = [];
        $seen = [];
        $headerSeen = false;
        $dataLines = 0;

        foreach (preg_split('/\r\n|\n/', $bytes) as $i => $text) {
            $n = $i + 1;
            if ($text === '') {
                continue;
            }

            // Line checks come before str_getcsv, which would hide both defects. A line that fails gets
            // that one problem only; on the first non-empty line it is the only problem reported.
            $lineProblem = null;
            if (str_contains($text, "\r")) {
                $lineProblem = ': carriage return outside a CRLF line ending';
            } elseif (! preg_match(self::QUOTING, $text)) {
                $lineProblem = ': broken quoting';
            }

            if ($lineProblem !== null) {
                $problems[] = "line {$n}{$lineProblem}";
                if (! $headerSeen) {
                    break;
                }

                continue;
            }

            $fields = str_getcsv($text, ',', '"', '');

            if (! $headerSeen) {
                $headerSeen = true;
                if ($fields !== self::HEADER) {
                    $problems[] = "line {$n}, header: expected \"".implode(',', self::HEADER).'"';
                    break;
                }

                continue;
            }

            $dataLines++;

            if (count($fields) !== 5) {
                $problems[] = "line {$n}: expected 5 fields, got ".count($fields);

                continue;
            }

            [$date, $code, $registrations, $firstDeposits, $amount] = $fields;
            $day = null;

            // Every pattern covers the whole field and ends in \z ($ also matches before a final line feed);
            // digits are [0-9] ($\d is wider with /u). No float and no date object: the day keeps its digits.
            if (preg_match('/^([0-9]{2})\/([0-9]{2})\/([0-9]{4})\z/', $date, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $day = "{$m[3]}-{$m[2]}-{$m[1]}";
            } else {
                $problems[] = "line {$n}, Report Date: not a real DD/MM/YYYY day: \"{$date}\"";
            }

            if ($code === '' || preg_match('/\A[ \t\x00\x0B]|[ \t\x00\x0B]\z/', $code)) {
                $problems[] = "line {$n}, Tracking ID: empty or with white space at either end: \"{$code}\"";
            } elseif ($day !== null) {
                // Pairs are kept as "$day|$code" strings, not as keys of $days, so a numeric code stays a string.
                if (isset($seen["{$day}|{$code}"])) {
                    $problems[] = "line {$n}, Tracking ID: day and code repeat line {$seen["{$day}|{$code}"]}: \"{$code}\"";
                } else {
                    $seen["{$day}|{$code}"] = $n;
                }
            }

            foreach (['Sign Ups' => $registrations, 'First Depositors' => $firstDeposits] as $name => $value) {
                if (! preg_match('/^[0-9]{1,10}\z/', $value) || (int) $value > 2147483647) {
                    $problems[] = "line {$n}, {$name}: not a whole number from 0 to 2147483647: \"{$value}\"";
                }
            }

            if (! preg_match('/^(-?)([0-9]{1,16})\.([0-9]{2})\z/', $amount, $a)) {
                $problems[] = "line {$n}, Net Commission (ZAR): not an amount with exactly two decimals: \"{$amount}\"";
            }

            if ($problems === []) {
                $minor = (int) ($a[2].$a[3]);
                $days[$day][] = [
                    'partner' => self::PARTNER,
                    'day' => $day,
                    'code' => $code,
                    'campaign' => self::CAMPAIGNS[$code] ?? null,
                    'registrations' => (int) $registrations,
                    'first_deposits' => (int) $firstDeposits,
                    'commission_minor' => $a[1] === '-' ? -$minor : $minor,
                ];
            }
        }

        if ($problems === [] && ! $headerSeen) {
            $problems[] = 'the file is empty';
        } elseif ($problems === [] && $dataLines === 0) {
            $problems[] = 'the file has no data rows';
        }

        if ($problems !== []) {
            return new self($problems, []);
        }

        ksort($days, SORT_STRING);

        return new self([], $days);
    }
}
