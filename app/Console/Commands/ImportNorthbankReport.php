<?php

namespace App\Console\Commands;

use App\Northbank\NorthbankFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ImportNorthbankReport extends Command
{
    protected $signature = 'northbank:import {file}';

    protected $description = 'Import one Northbank ZA partner CSV file into partner_reports';

    public function handle(): int
    {
        $file = $this->argument('file');

        $this->line("Northbank ZA (northbank-za): {$file}");

        // is_file first: under Artisan a read of a missing path or a directory throws instead of returning false.
        $bytes = is_file($file) && is_readable($file) ? file_get_contents($file) : false;
        if ($bytes === false) {
            $this->line('Cannot read the file. Nothing was changed.');

            return 1;
        }

        $parsed = NorthbankFile::parse($bytes);
        if ($parsed->problems !== []) {
            $this->line(sprintf('Malformed file: %d problem(s). Nothing was changed.', count($parsed->problems)));
            foreach ($parsed->problems as $problem) {
                $this->line("  {$problem}");
            }

            return 1;
        }

        $days = $parsed->days;
        $rows = array_merge(...array_values($days));

        try {
            $before = DB::transaction(fn () => $this->replaceDays($days, $rows));
        } catch (Throwable $e) {
            report($e);
            $this->line('Import failed: '.$e->getMessage());
            $this->line('Nothing was changed.');

            return 1;
        }

        $this->line(sprintf('Imported. Rows: %d. Reporting days: %d.', count($rows), count($days)));

        $unassigned = [];
        foreach ($days as $day => $dayRows) {
            $after = [0, 0, 0];
            foreach ($dayRows as $row) {
                $after[0] += $row['registrations'];
                $after[1] += $row['first_deposits'];
                $after[2] += $row['commission_minor'];
                if ($row['campaign'] === null) {
                    $unassigned[] = [$day, $row['code']];
                }
            }
            $this->line("  {$day}  ".$this->format($before[$day] ?? [0, 0, 0]).' -> '.$this->format($after));
        }

        // By day, then by code in byte order.
        usort($unassigned, fn (array $a, array $b) => strcmp($a[0], $b[0]) ?: strcmp($a[1], $b[1]));
        $this->line('Unassigned tracking codes: '.($unassigned
            ? implode(', ', array_map(fn (array $u) => "{$u[1]} ({$u[0]})", $unassigned))
            : 'none'));

        return 0;
    }

    /**
     * Runs inside the transaction: the grouped reads, the deletes, the inserts, in this order and with
     * nothing between them. No statement binds more than 700 values (100 days or 100 rows of 7 columns).
     *
     * @return array<string, array{0: int, 1: int, 2: int}> day => registrations, first deposits, commission, as stored before
     */
    private function replaceDays(array $days, array $rows): array
    {
        $chunks = array_chunk(array_keys($days), 100);
        $totals = [];

        foreach ($chunks as $chunk) {
            $stored = DB::table('partner_reports')
                ->where('partner', NorthbankFile::PARTNER)
                ->whereIn('day', $chunk)
                ->groupBy('day')
                ->selectRaw('day, SUM(registrations) AS r, SUM(first_deposits) AS f, SUM(commission_minor) AS c')
                ->get();
            foreach ($stored as $row) {
                $totals[$row->day] = [(int) $row->r, (int) $row->f, (int) $row->c];
            }
        }

        foreach ($chunks as $chunk) {
            DB::table('partner_reports')->where('partner', NorthbankFile::PARTNER)->whereIn('day', $chunk)->delete();
        }

        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('partner_reports')->insert($chunk);
        }

        return $totals;
    }

    /** "<registrations> / <first deposits> / <commission>", the commission built with integers. */
    private function format(array $totals): string
    {
        [$registrations, $firstDeposits, $minor] = $totals;
        $abs = abs($minor);

        return sprintf('%d / %d / %s%d.%02d', $registrations, $firstDeposits, $minor < 0 ? '-' : '', intdiv($abs, 100), $abs % 100);
    }
}
