<?php

namespace App\Northbank;

/**
 * Bytes of one Northbank ZA CSV file to rows grouped by reporting day.
 * No database, no file system, no output.
 */
final class NorthbankFile
{
    public const PARTNER = 'northbank-za';

    public const HEADER = ['Report Date', 'Tracking ID', 'Sign Ups', 'First Depositors', 'Net Commission (ZAR)'];

    public const CAMPAIGNS = ['NB-A' => 101, 'NB-B' => 202];

    /**
     * @param  list<string>  $problems  empty when $days is usable
     * @param  array<string, list<array>>  $days  'YYYY-MM-DD' ascending => rows in file order, ready for insert()
     */
    private function __construct(public readonly array $problems, public readonly array $days) {}

    public static function parse(string $bytes): self
    {
        $days = [];

        // Simplification: step 1 converts a well-formed file only. The first line is taken as the
        // header and nothing is checked; replace with the reading rules of plan step 3.
        foreach (preg_split('/\r\n|\n/', $bytes) as $i => $line) {
            if ($i === 0 || $line === '') {
                continue;
            }

            [$date, $code, $registrations, $firstDeposits, $amount] = str_getcsv($line, ',', '"', '');

            // Text only, no date object and no float: the day keeps its digits, the amount loses its point.
            $day = substr($date, 6, 4).'-'.substr($date, 3, 2).'-'.substr($date, 0, 2);
            $minor = (int) str_replace(['-', '.'], '', $amount);

            $days[$day][] = [
                'partner' => self::PARTNER,
                'day' => $day,
                'code' => $code,
                'campaign' => self::CAMPAIGNS[$code] ?? null,
                'registrations' => (int) $registrations,
                'first_deposits' => (int) $firstDeposits,
                'commission_minor' => $amount[0] === '-' ? -$minor : $minor,
            ];
        }

        ksort($days, SORT_STRING);

        return new self([], $days);
    }
}
