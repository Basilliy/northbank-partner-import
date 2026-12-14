<?php

namespace App\Console\Commands;

use App\Northbank\NorthbankFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

final class ImportNorthbankReport extends Command
{
    protected $signature = 'northbank:import {file}';

    protected $description = 'Import one Northbank ZA partner CSV file into partner_reports';

    public function handle(): int
    {
        $file = $this->argument('file');

        $this->write('Northbank ZA (northbank-za): '.NorthbankFile::printable($file));

        // is_file first: under Artisan a read of a missing path or a directory throws instead of returning false.
        $bytes = is_file($file) && is_readable($file) ? file_get_contents($file) : false;
        if ($bytes === false) {
            $this->write('Cannot read the file. Nothing was changed.');

            return 1;
        }

        $parsed = NorthbankFile::parse($bytes);
        if ($parsed->problems !== []) {
            $this->write(sprintf('Malformed file: %d problem(s). Nothing was changed.', count($parsed->problems)));
            foreach ($parsed->problems as $problem) {
                $this->write("  {$problem}");
            }

            return 1;
        }

        $days = $parsed->days;

        try {
            // The lines are built inside the transaction, so a failure while building them (memory, say)
            // ends before the commit: an exit code other than 0 means nothing was changed.
            $lines = DB::transaction(function () use ($days) {
                $before = $this->replaceDays($days);

                return $this->successLines($days, $before);
            });
        } catch (Throwable $e) {
            // Not report($e): its first log line is the raw message. The context goes through rule P as well,
            // so the log line is printable ASCII; no stack trace, it would carry bytes of the file.
            // The two lines come first and the log has its own try: an unwritable log must not hide them,
            // and nothing it throws is written (its text may carry bytes of the file).
            $message = NorthbankFile::printable($e->getMessage());
            $this->write('Import failed: '.$message);
            $this->write('Nothing was changed.');
            try {
                Log::error('northbank:import failed, nothing was changed', [
                    'file' => NorthbankFile::printable($file),
                    'exception' => $e::class,
                    'message' => $message,
                    'at' => NorthbankFile::printable($e->getFile().':'.$e->getLine()),
                ]);
            } catch (Throwable) {
                $this->write('The failure could not be written to the application log.');
            }

            return 1;
        }

        foreach ($lines as $line) {
            $this->write($line);
        }

        return 0;
    }

    /**
     * Runs inside the transaction: the grouped reads, the deletes, the inserts, in this order and with
     * nothing between them. No statement binds more than 700 values (100 days or 100 rows of 7 columns).
     *
     * @return array<string, array{0: int, 1: int, 2: int}> day => registrations, first deposits, commission, as stored before
     */
    private function replaceDays(array $days): array
    {
        $rows = array_merge(...array_values($days));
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

    /**
     * The lines of O-2: from the file's rows and the totals stored before. The "after" totals and the unassigned
     * codes are what the file wrote; called inside the transaction, after the inserts.
     *
     * @param  array<string, array{0: int, 1: int, 2: int}>  $before
     * @return list<string>
     */
    private function successLines(array $days, array $before): array
    {
        $lines = [sprintf('Imported. Rows: %d. Reporting days: %d.', array_sum(array_map('count', $days)), count($days))];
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
            $lines[] = "  {$day}  ".$this->format($before[$day] ?? [0, 0, 0]).' -> '.$this->format($after);
        }

        // By day, then by code in byte order. In a code a comma and parentheses are escaped as well (and only here),
        // so the list can be split again at ", " and " (".
        usort($unassigned, fn (array $a, array $b) => strcmp($a[0], $b[0]) ?: strcmp($a[1], $b[1]));
        $lines[] = 'Unassigned tracking codes: '.($unassigned
            ? implode(', ', array_map(fn (array $u) => strtr(NorthbankFile::printable($u[1]), [',' => '\x2C', '(' => '\x28', ')' => '\x29'])." ({$u[0]})", $unassigned))
            : 'none');

        return $lines;
    }

    /** The one place that writes a line. Raw: the console formatter never reads it, so no text is taken for markup. */
    private function write(string $line): void
    {
        $this->output->writeln($line, OutputInterface::OUTPUT_RAW);
    }

    /** "<registrations> / <first deposits> / <commission>", the commission built with integers. */
    private function format(array $totals): string
    {
        [$registrations, $firstDeposits, $minor] = $totals;
        $abs = abs($minor);

        return sprintf('%d / %d / %s%d.%02d', $registrations, $firstDeposits, $minor < 0 ? '-' : '', intdiv($abs, 100), $abs % 100);
    }
}
