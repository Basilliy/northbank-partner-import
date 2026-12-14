<?php

namespace App\Console\Commands;

use App\Northbank\NorthbankFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ImportNorthbankReport extends Command
{
    protected $signature = 'northbank:import {file}';

    protected $description = 'Import one Northbank ZA partner CSV file into partner_reports';

    public function handle(): int
    {
        $file = $this->argument('file');

        $this->line("Northbank ZA (northbank-za): {$file}");

        // Simplification: step 1 has no error handling; a missing file or a bad value ends in an
        // uncaught error. Replaced by O-3 and O-4 in steps 2 and 3.
        $parsed = NorthbankFile::parse(file_get_contents($file));
        $days = $parsed->days;

        $before = $this->storedTotals(array_keys($days));
        $rows = array_merge(...array_values($days));
        DB::table('partner_reports')->insert($rows);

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

    /** @return array<string, array{0: int, 1: int, 2: int}> day => registrations, first deposits, commission */
    private function storedTotals(array $days): array
    {
        $totals = [];
        $stored = DB::table('partner_reports')
            ->where('partner', NorthbankFile::PARTNER)
            ->whereIn('day', $days)
            ->groupBy('day')
            ->selectRaw('day, SUM(registrations) AS r, SUM(first_deposits) AS f, SUM(commission_minor) AS c')
            ->get();
        foreach ($stored as $row) {
            $totals[$row->day] = [(int) $row->r, (int) $row->f, (int) $row->c];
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
