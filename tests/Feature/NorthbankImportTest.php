<?php

namespace Tests\Feature;

use App\Northbank\NorthbankFile;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NorthbankImportTest extends TestCase
{
    use RefreshDatabase;

    private const H = "Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)\n";

    private const B = "02/06/2026,NB-A,1,0,1.00\n";

    // The three rows of fixtures/replacement.csv, written out so that no variant is built from fixture bytes.
    // The text of a Tracking ID problem up to the quoted value.
    private const CODE_TEXT = 'line 2, Tracking ID: empty, longer than 255 bytes, or with a space or an ASCII control character at either end: "';

    private const R = self::H."02/06/2026,NB-A,11,2,120.45\n02/06/2026,NB-B,5,1,50.00\n02/06/2026,NB-X,2,0,-0.75\n";

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('partner_reports')->insert([
            'partner' => 'legacy', 'day' => '2026-06-02', 'code' => 'OLD',
            'campaign' => 7, 'registrations' => 4, 'first_deposits' => 1,
            'commission_minor' => 1250,
        ]);
    }

    /** Runs the command on a file and returns the exit code; the text is Artisan::output(). */
    private function import(string $path): int
    {
        return Artisan::call('northbank:import', ['file' => $path]);
    }

    /** Writes bytes to a temporary file, imports it, removes it, returns the exit code. */
    private function importBytes(string $bytes): int
    {
        $path = tempnam(sys_get_temp_dir(), 'nb');
        file_put_contents($path, $bytes);

        try {
            return $this->import($path);
        } finally {
            unlink($path);
        }
    }

    /** @param list<array{0: ?int, 1: int, 2: int, 3: int}> $elements [campaign, registrations, first_deposits, commission_minor] */
    private function assertDay(string $day, array $elements, string $partner = 'northbank-za'): void
    {
        $data = array_map(fn (array $e) => [
            'campaign' => $e[0], 'registrations' => $e[1],
            'first_deposits' => $e[2], 'commission_minor' => $e[3],
        ], $elements);

        $this->getJson("/reports/partners-summary?partner={$partner}&day={$day}")
            ->assertOk()
            ->assertExactJson(['data' => $data]);
    }

    private function importBoth(): void
    {
        $this->assertSame(0, $this->import(base_path('fixtures/initial.csv')));
        $this->assertSame(0, $this->import(base_path('fixtures/replacement.csv')));
    }

    /** J-02-CORRECTED, J-03 and J-LEGACY. */
    private function assertCorrectedState(): void
    {
        $this->assertDay('2026-06-02', [[null, 2, 0, -75], [101, 11, 2, 12045], [202, 5, 1, 5000]]);
        $this->assertDay('2026-06-03', [[101, 4, 0, 0]]);
        $this->assertLegacy();
    }

    private function assertInitialState(): void
    {
        $this->assertDay('2026-06-02', [[null, 3, 1, 2000], [101, 10, 2, 12345], [202, 5, 1, 5000]]);
        $this->assertDay('2026-06-03', [[101, 4, 0, 0]]);
        $this->assertLegacy();
    }

    private function assertLegacy(): void
    {
        $this->assertDay('2026-06-02', [[7, 4, 1, 1250]], 'legacy');
    }

    public function test_first_delivery_reaches_the_dashboard(): void
    {
        $this->assertSame(0, $this->import(base_path('fixtures/initial.csv')));

        $this->assertDay('2026-06-02', [[null, 3, 1, 2000], [101, 10, 2, 12345], [202, 5, 1, 5000]]);
        $this->assertDay('2026-06-03', [[101, 4, 0, 0]]);
        $this->assertDay('2026-02-06', []);

        $out = Artisan::output();
        $this->assertStringContainsString('Imported. Rows: 4. Reporting days: 2.', $out);
        $this->assertStringContainsString('2026-06-02  0 / 0 / 0.00 -> 18 / 4 / 193.45', $out);
        $this->assertStringContainsString('2026-06-03  0 / 0 / 0.00 -> 4 / 0 / 0.00', $out);
        $this->assertStringContainsString('Unassigned tracking codes: NB-OLD (2026-06-02)', $out);

        $this->assertLegacy();
    }

    public function test_own_data_amounts_codes_and_limits(): void
    {
        $this->assertSame(0, $this->importBytes(self::H
            ."01/07/2026,NB-A,1,0,1.15\n"
            ."02/07/2026,NB-A,1,0,0.57\n"
            ."03/07/2026,NB-A,1,0,19.99\n"
            ."04/07/2026,NB-A,1,0,8.20\n"
            ."05/07/2026,NB-A,1,0,-1.75\n"
            ."06/07/2026,NB-A,1,0,-0.00\n"
            ."07/07/2026,NB-A,1,0,90071992547409.93\n"
            ."13/07/2026,NB-Z,3,0,-0.30\n"
            ."13/07/2026,NB-Q,2,1,0.10\n"
            ."13/07/2026,nb-a,1,0,0.01\n"
            ."13/07/2026,NB-B,1,1,1.00\n"
            ."13/07/2026,NB-A,007,0,007.50\n"
            ."14/07/2026,NB-B,2147483647,0,9999999999999999.99\n"
            ."15/07/2026,NB-X,2,0,-0.75\n"
            ."15/07/2026,NB-B,1,0,0.05\n"));

        $this->assertDay('2026-07-01', [[101, 1, 0, 115]]);
        $this->assertDay('2026-07-02', [[101, 1, 0, 57]]);
        $this->assertDay('2026-07-03', [[101, 1, 0, 1999]]);
        $this->assertDay('2026-07-04', [[101, 1, 0, 820]]);
        $this->assertDay('2026-07-05', [[101, 1, 0, -175]]);
        $this->assertDay('2026-07-06', [[101, 1, 0, 0]]);
        $this->assertDay('2026-07-07', [[101, 1, 0, 9007199254740993]]);
        $this->assertDay('2026-07-13', [[null, 6, 1, -19], [101, 7, 0, 750], [202, 1, 1, 100]]);
        $this->assertDay('2026-07-14', [[202, 2147483647, 0, 999999999999999999]]);
        $this->assertDay('2026-07-15', [[null, 2, 0, -75], [202, 1, 0, 5]]);

        $out = Artisan::output();
        $this->assertStringContainsString('2026-07-15  0 / 0 / 0.00 -> 3 / 0 / -0.70', $out);
        $this->assertStringContainsString(
            'Unassigned tracking codes: NB-Q (2026-07-13), NB-Z (2026-07-13), nb-a (2026-07-13), NB-X (2026-07-15)',
            $out
        );

        $this->assertLegacy();
    }

    public function test_correction_replaces_whole_days(): void
    {
        $this->assertSame(0, $this->import(base_path('fixtures/initial.csv')));
        $this->assertSame(0, $this->import(base_path('fixtures/replacement.csv')));

        $this->assertCorrectedState();

        $out = Artisan::output();
        $this->assertStringContainsString('2026-06-02  18 / 4 / 193.45 -> 18 / 3 / 169.70', $out);
        $this->assertStringNotContainsString('2026-06-03', $out);
    }

    public function test_daily_totals_match_portal(): void
    {
        $this->importBoth();

        $lines = preg_split('/\r\n|\n/', trim(file_get_contents(base_path('fixtures/portal.csv'))));
        $this->assertSame('day,registrations,first_deposits,commission_zar', array_shift($lines));
        $this->assertCount(2, $lines);

        foreach ($lines as $line) {
            [$day, $registrations, $firstDeposits, $commissionZar] = explode(',', $line);
            $data = $this->getJson("/reports/partners-summary?partner=northbank-za&day={$day}")->assertOk()->json('data');

            $this->assertSame((int) $registrations, array_sum(array_column($data, 'registrations')));
            $this->assertSame((int) $firstDeposits, array_sum(array_column($data, 'first_deposits')));
            $this->assertSame((int) str_replace('.', '', $commissionZar), array_sum(array_column($data, 'commission_minor')));
        }

        $sums = fn (string $day) => array_map(
            fn (string $key) => array_sum(array_column($this->getJson("/reports/partners-summary?partner=northbank-za&day={$day}")->json('data'), $key)),
            ['registrations', 'first_deposits', 'commission_minor']
        );
        $this->assertSame([18, 3, 16970], $sums('2026-06-02'));
        $this->assertSame([4, 0, 0], $sums('2026-06-03'));
        $this->assertLegacy();
    }

    public function test_replay_gives_the_same_state(): void
    {
        $initial = base_path('fixtures/initial.csv');
        $replacement = base_path('fixtures/replacement.csv');

        $this->assertSame(0, $this->import($initial));
        $this->assertSame(0, $this->import($initial));
        $this->assertInitialState();

        $this->assertSame(0, $this->import($replacement));
        $this->assertSame(0, $this->import($replacement));
        $this->assertCorrectedState();
        $this->assertStringContainsString('2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70', Artisan::output());
    }

    public function test_a_replay_writes_the_days_again(): void
    {
        $replacement = base_path('fixtures/replacement.csv');
        $this->importBoth();

        $nbA = fn () => DB::table('partner_reports')->where(['partner' => 'northbank-za', 'day' => '2026-06-02', 'code' => 'NB-A']);
        $nbB = fn () => DB::table('partner_reports')->where(['partner' => 'northbank-za', 'day' => '2026-06-02', 'code' => 'NB-B']);

        $nbA()->update(['registrations' => 99]);
        $this->assertSame(0, $this->import($replacement));
        $this->assertCorrectedState();
        $this->assertStringContainsString('2026-06-02  106 / 3 / 169.70 -> 18 / 3 / 169.70', Artisan::output());

        // Same day total (18), other split: a replay that skips a day with equal totals would keep this.
        $nbA()->update(['registrations' => 10]);
        $nbB()->update(['registrations' => 6]);
        $this->assertDay('2026-06-02', [[null, 2, 0, -75], [101, 10, 2, 12045], [202, 6, 1, 5000]]);
        $this->assertSame(0, $this->import($replacement));
        $this->assertCorrectedState();
        $this->assertStringContainsString('2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70', Artisan::output());
    }

    public function test_failed_write_changes_nothing(): void
    {
        $this->importBoth();

        DB::unprepared("CREATE TRIGGER t_fail BEFORE INSERT ON partner_reports WHEN NEW.code = 'NB-FAIL' BEGIN SELECT RAISE(ABORT, 'forced write failure'); END");

        // The failed import logs an error: keep it out of the real storage/logs/laravel.log.
        Log::spy();

        $file = self::H
            ."02/06/2026,NB-A,99,9,999.99\n"
            ."03/06/2026,NB-A,7,7,7.00\n"
            ."03/06/2026,NB-FAIL,1,0,1.00\n";

        $this->assertSame(1, $this->importBytes($file));
        $out = Artisan::output();
        $this->assertStringContainsString('Import failed:', $out);
        $this->assertStringContainsString('forced write failure', $out);
        $this->assertStringContainsString('Nothing was changed.', $out);
        $this->assertStringNotContainsString('Imported.', $out);
        $this->assertCorrectedState();

        DB::unprepared('DROP TRIGGER t_fail');

        $this->assertSame(0, $this->importBytes($file));
        $this->assertDay('2026-06-02', [[101, 99, 9, 99999]]);
        $this->assertDay('2026-06-03', [[null, 1, 0, 100], [101, 7, 7, 700]]);
        $this->assertLegacy();
    }

    public function test_an_older_file_wins_and_the_output_shows_it(): void
    {
        $this->importBoth();

        $this->assertSame(0, $this->import(base_path('fixtures/initial.csv')));
        $this->assertInitialState();
        $out = Artisan::output();
        $this->assertStringContainsString('2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45', $out);
        $this->assertStringContainsString('2026-06-03  4 / 0 / 0.00 -> 4 / 0 / 0.00', $out);

        $this->assertSame(0, $this->import(base_path('fixtures/replacement.csv')));
        $this->assertCorrectedState();
    }

    /** T2.9: a failed write with markup and control bytes in the rows; the output and the log entry are printable (O-4). */
    public function test_failed_write_with_markup_and_control_bytes_is_shown_and_logged_as_text(): void
    {
        $this->importBoth();

        DB::unprepared("CREATE TRIGGER t_fail BEFORE INSERT ON partner_reports WHEN NEW.code = 'NB-FAIL' BEGIN SELECT RAISE(ABORT, 'forced write failure'); END");

        $logged = null;
        Log::spy();

        $this->assertSame(1, $this->importBytes(self::H
            ."02/06/2026,<bg=1>,1,0,1.00\n"
            ."02/06/2026,E\x1B[8m,1,0,1.00\n"
            ."02/06/2026,C\xC2\x9Bq,1,0,1.00\n"
            ."02/06/2026,NB-FAIL,1,0,1.00\n"));

        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString('Import failed: ', $out);
        $this->assertStringContainsString('forced write failure', $out);
        $this->assertStringContainsString('<bg=1>', $out);
        $this->assertStringContainsString('E\x1B[8m', $out);
        $this->assertStringContainsString('Nothing was changed.', $out);
        $this->assertStringNotContainsString('Imported.', $out);

        Log::shouldHaveReceived('error')->once()->withArgs(function ($text, $context) use (&$logged) {
            $logged = [$text, $context];

            return true;
        });
        [$text, $context] = $logged;
        $this->assertSame('northbank:import failed, nothing was changed', $text);
        $this->assertSame(['file', 'exception', 'message', 'at'], array_keys($context));
        $this->assertSame('Illuminate\Database\QueryException', $context['exception']);
        $this->assertStringContainsString('forced write failure', $context['message']);
        $this->assertStringContainsString('E\x1B[8m', $context['message']);
        $this->assertStringContainsString('C\xC2\x9Bq', $context['message']);
        $this->assertSame(0, preg_match('/[^\x20-\x7E]/', $context['file'].$context['message'].$context['at']));
        $this->assertMatchesRegularExpression('/:[0-9]+\z/', $context['at']);
        $this->assertCorrectedState();
    }

    /** T2.11: the file name reaches the log through rule P (review 2, remark 4b). */
    public function test_the_file_name_in_the_log_is_printable(): void
    {
        $this->importBoth();

        DB::unprepared("CREATE TRIGGER t_fail BEFORE INSERT ON partner_reports WHEN NEW.code = 'NB-FAIL' BEGIN SELECT RAISE(ABORT, 'forced write failure'); END");

        Log::spy();

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nb-'.bin2hex(random_bytes(4))." (x), \xC3\x9C.csv";
        file_put_contents($path, self::H."02/06/2026,NB-FAIL,1,0,1.00\n");

        try {
            $this->assertSame(1, $this->import($path));
        } finally {
            unlink($path);
        }

        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString(' (x), \xC3\x9C.csv'."\n", $out);

        $logged = null;
        Log::shouldHaveReceived('error')->once()->withArgs(function ($text, $context) use (&$logged) {
            $logged = $context;

            return true;
        });
        $this->assertSame(NorthbankFile::printable($path), $logged['file']);
        $this->assertStringEndsWith(' (x), \xC3\x9C.csv', $logged['file']);
        $this->assertSame(0, preg_match('/[^\x20-\x7E]/', $logged['file']));
        $this->assertCorrectedState();
    }

    /** T2.10: a failed write when the log cannot be written: the two lines of O-4 and a third (review 2, remark 1). */
    public function test_failed_write_with_an_unwritable_log_still_reports(): void
    {
        $this->importBoth();

        DB::unprepared("CREATE TRIGGER t_fail BEFORE INSERT ON partner_reports WHEN NEW.code = 'NB-FAIL' BEGIN SELECT RAISE(ABORT, 'forced write failure'); END");

        Log::shouldReceive('error')->once()->andThrow(new \Error('<info>the log</info> is down'));

        $this->assertSame(1, $this->importBytes(self::H
            ."02/06/2026,<info>NB-Q</info>,1,0,1.00\n"
            ."02/06/2026,NB-FAIL,1,0,1.00\n"));

        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString('Import failed: ', $out);
        $this->assertStringContainsString('<info>NB-Q</info>', $out);
        $this->assertStringEndsWith("Nothing was changed.\nThe failure could not be written to the application log.\n", $out);
        $this->assertCorrectedState();
    }

    /** T2.12: any failure inside the transaction is reported and changes nothing, whatever its class (review 4, remark 6). */
    public function test_any_failure_inside_the_transaction_is_reported_and_changes_nothing(): void
    {
        $this->importBoth();

        Log::spy();

        // After the two deliveries, or they fail too. An Error is not an Exception: only catch (Throwable) sees it.
        DB::listen(function ($query) {
            if (str_starts_with($query->sql, 'insert into "partner_reports"')) {
                throw new \Error('<info>listener</info> failed');
            }
        });

        $this->assertSame(1, $this->importBytes(self::H
            ."02/06/2026,NB-A,99,9,999.99\n"
            ."03/06/2026,NB-A,7,7,7.00\n"));

        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString("Import failed: <info>listener</info> failed\nNothing was changed.\n", $out);
        $this->assertStringNotContainsString('Imported.', $out);

        Log::shouldHaveReceived('error')->once()->withArgs(function ($text, $context) {
            return $context['exception'] === \Error::class && $context['message'] === '<info>listener</info> failed';
        });
        $this->assertCorrectedState();
    }

    public function test_more_rows_than_one_chunk(): void
    {
        $rows = '';
        for ($i = 1; $i <= 250; $i++) {
            $rows .= sprintf("01/08/2026,U%03d,1,0,0.01\n", $i);
        }

        $this->assertSame(0, $this->importBytes(self::H.$rows));
        $this->assertDay('2026-08-01', [[null, 250, 0, 250]]);
        $this->assertStringContainsString('2026-08-01  0 / 0 / 0.00 -> 250 / 0 / 2.50', Artisan::output());
        $this->assertLegacy();
    }

    /** T2.8: more days than one chunk of 100 days (review remark 2). Like T2.7, green on arrival. */
    public function test_more_days_than_one_chunk(): void
    {
        $start = new DateTimeImmutable('2027-01-01', new DateTimeZone('UTC'));
        $file = function (string $signUps, string $amount) use ($start): string {
            $rows = '';
            for ($i = 0; $i < 150; $i++) {
                $rows .= $start->modify("+{$i} days")->format('d/m/Y').",NB-A,{$signUps},0,{$amount}\n";
            }

            return self::H.$rows;
        };

        $this->assertSame(0, $this->importBytes($file('1', '0.01')));
        $this->assertSame(0, $this->importBytes($file('2', '0.02')));

        $out = Artisan::output();
        $this->assertStringContainsString('Imported. Rows: 150. Reporting days: 150.', $out);
        foreach (['2027-01-01', '2027-04-10', '2027-04-11', '2027-05-30'] as $day) {
            $this->assertStringContainsString("{$day}  1 / 0 / 0.01 -> 2 / 0 / 0.02", $out);
            $this->assertDay($day, [[101, 2, 0, 2]]);
        }
        $this->assertLegacy();
    }

    /** T3.4, first part: values quoted in problem texts are shown by rule P and cut at 60 bytes (review, evidence C). */
    public function test_problem_texts_are_printable_and_cut(): void
    {
        $this->importBoth();

        $bytes = self::H
            ."02/06/2026,NB-B,1,0,1.0\n"
            ."02/06/2026,T\x1B[8m ,1,0,".str_repeat('9', 100)."\n";

        $this->assertSame(1, $this->importBytes($bytes));
        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString('Malformed file: 3 problem(s). Nothing was changed.', $out);
        $this->assertStringContainsString('line 2, Net Commission (ZAR): not an amount with exactly two decimals: "1.0"', $out);
        $this->assertStringContainsString('at either end: "T\x1B[8m "', $out);
        $this->assertStringContainsString('two decimals: "'.str_repeat('9', 60).'..."', $out);
        $this->assertStringNotContainsString(str_repeat('9', 61), $out);
        $this->assertCorrectedState();
    }

    /** T1.3: markup in tracking codes is text, in the stored code and in the printed one (review, evidence A and B). */
    public function test_markup_in_codes_is_text(): void
    {
        $codes = ['<info>NB-A</info>', '<fg=red>NB-B', '<error>', '</>', 'A\\<fg=zzz>'];
        $rows = '';
        foreach ($codes as $code) {
            $rows .= "02/06/2026,{$code},1,0,0.01\n";
        }

        $this->assertSame(0, $this->importBytes(self::H.self::B."02/06/2026,<bg=1>,2,0,2.00\n".$rows));

        $this->assertDay('2026-06-02', [[null, 7, 0, 205], [101, 1, 0, 100]]);
        $out = Artisan::output();
        $this->assertStringContainsString('2026-06-02  0 / 0 / 0.00 -> 8 / 0 / 3.05', $out);
        $this->assertStringContainsString(
            'Unassigned tracking codes: </> (2026-06-02), <bg=1> (2026-06-02), <error> (2026-06-02), <fg=red>NB-B (2026-06-02), <info>NB-A</info> (2026-06-02), A\x5C<fg=zzz> (2026-06-02)'."\n",
            $out
        );
        $this->assertLegacy();
    }

    /** T1.5: the list of unassigned codes can be split again at ", " and " (" (review 2, remark 3). */
    public function test_the_list_of_unassigned_codes_can_be_read_back(): void
    {
        $this->assertSame(0, $this->importBytes(self::H
            .'02/06/2026,"NB-X (2026-06-02), NB-Y",1,0,1.00'."\n"
            ."02/06/2026,NB-Z,1,0,1.00\n"));

        $this->assertDay('2026-06-02', [[null, 2, 0, 200]]);
        $out = Artisan::output();
        $this->assertStringContainsString('Imported. Rows: 2. Reporting days: 1.', $out);
        $this->assertStringContainsString(
            'Unassigned tracking codes: NB-X \x282026-06-02\x29\x2C NB-Y (2026-06-02), NB-Z (2026-06-02)'."\n",
            $out
        );
        $this->assertLegacy();
    }

    /** T1.4: control bytes in a code are shown, not sent to the terminal (review, evidence D). */
    public function test_control_bytes_in_codes_are_shown_not_sent(): void
    {
        $this->importBoth();

        $c1 = "X\x1B[2K\x1B[1A\x1B[2K\x1B[G  2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70\x1B[8m";
        $c2 = "\xC3\x9C\x9B\x7Fz";

        $this->assertSame(0, $this->importBytes(self::H
            ."02/06/2026,NB-A,10,2,123.45\n"
            ."02/06/2026,NB-B,5,1,50.00\n"
            ."02/06/2026,{$c1},3,1,20.00\n"
            ."02/06/2026,{$c2},0,0,0.00\n"));

        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString("\n  2026-06-02  18 / 3 / 169.70 -> 18 / 4 / 193.45\n", $out);
        $this->assertStringContainsString(
            'Unassigned tracking codes: X\x1B[2K\x1B[1A\x1B[2K\x1B[G  2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70\x1B[8m (2026-06-02), \xC3\x9C\x9B\x7Fz (2026-06-02)'."\n",
            $out
        );
        $this->assertDay('2026-06-02', [[null, 3, 1, 2000], [101, 10, 2, 12345], [202, 5, 1, 5000]]);
        $this->assertLegacy();
    }

    /** T3.4, second part: markup in a problem text and in the file argument is text (review, evidence C). */
    public function test_markup_in_problem_texts_and_in_the_argument_is_text(): void
    {
        $this->importBoth();

        $this->assertSame(1, $this->importBytes(self::H."02/06/2026,NB-A,1,0,<fg=zzz>\n02/06/2026,NB-B,1,0,1.0\n"));
        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString('Malformed file: 2 problem(s). Nothing was changed.', $out);
        $this->assertStringContainsString('line 2, Net Commission (ZAR): not an amount with exactly two decimals: "<fg=zzz>"', $out);
        $this->assertStringContainsString('line 3, Net Commission (ZAR): not an amount with exactly two decimals: "1.0"', $out);
        $this->assertCorrectedState();

        $this->assertSame(1, $this->import("<bg=q>\x1B[2K \\.csv"));
        $out = Artisan::output();
        $this->assertSame(0, preg_match('/[^\x20-\x7E\n]/', $out));
        $this->assertStringContainsString("\nNorthbank ZA (northbank-za): <bg=q>\\x1B[2K \\x5C.csv\n", "\n".$out);
        $this->assertStringContainsString('Cannot read the file. Nothing was changed.', $out);
        $this->assertCorrectedState();
    }

    /** T3.5: day totals at the limit are accepted and can be replaced; a code of 255 bytes is accepted. */
    public function test_day_totals_at_the_limit_are_accepted_and_can_be_replaced(): void
    {
        $long = str_repeat('K', 255);

        $this->assertSame(0, $this->importBytes(self::H
            ."02/06/2026,A,2147483646,0,9999999999999999.98\n"
            ."02/06/2026,NB-A,1,2147483647,-0.01\n"
            ."03/06/2026,C,2147483647,2147483647,-9999999999999999.99\n"
            ."03/06/2026,{$long},0,0,0.00\n"));

        $this->assertDay('2026-06-02', [[null, 2147483646, 0, 999999999999999998], [101, 1, 2147483647, -1]]);
        $this->assertDay('2026-06-03', [[null, 2147483647, 2147483647, -999999999999999999]]);
        $out = Artisan::output();
        $this->assertStringContainsString('2026-06-02  0 / 0 / 0.00 -> 2147483647 / 2147483647 / 9999999999999999.97', $out);
        $this->assertStringContainsString('2026-06-03  0 / 0 / 0.00 -> 2147483647 / 2147483647 / -9999999999999999.99', $out);
        $this->assertStringContainsString("Unassigned tracking codes: A (2026-06-02), C (2026-06-03), {$long} (2026-06-03)", $out);

        $this->assertSame(0, $this->importBytes(self::H.self::B."03/06/2026,NB-A,4,0,0.00\n"));
        $out = Artisan::output();
        $this->assertStringContainsString('2026-06-02  2147483647 / 2147483647 / 9999999999999999.97 -> 1 / 0 / 1.00', $out);
        $this->assertStringContainsString('2026-06-03  2147483647 / 2147483647 / -9999999999999999.99 -> 4 / 0 / 0.00', $out);
        $this->assertDay('2026-06-02', [[101, 1, 0, 100]]);
        $this->assertDay('2026-06-03', [[101, 4, 0, 0]]);
        $this->assertLegacy();
    }

    public function test_malformed_file_fails_and_leaves_the_report_intact(): void
    {
        $this->importBoth();

        $broken = self::H
            ."02/06/2026,NB-A,99,9,999.99\n"
            ."03/06/2026,NB-A,7,7,7.00\n"
            ."03/06/2026,NB-B,1,0,12.3\n";

        $this->assertSame(1, $this->importBytes($broken));
        $out = Artisan::output();
        $this->assertStringContainsString('Malformed file: 1 problem(s). Nothing was changed.', $out);
        $this->assertStringContainsString('line 4, Net Commission (ZAR): not an amount with exactly two decimals: "12.3"', $out);
        $this->assertCorrectedState();

        $this->assertSame(0, $this->importBytes(self::H."04/06/2026,NB-A,1,0,1.00\n"));
        $this->assertDay('2026-06-04', [[101, 1, 0, 100]]);
        $this->assertCorrectedState();
    }

    /** M01 and X9: a path that does not exist, the path of a directory. */
    public function test_unreadable_path_fails_and_leaves_the_report_intact(): void
    {
        $this->importBoth();

        foreach ([sys_get_temp_dir().'/nb-no-such-file-'.uniqid(), sys_get_temp_dir()] as $path) {
            $this->assertSame(1, $this->import($path));
            $out = Artisan::output();
            $this->assertStringContainsString('Cannot read the file', $out);
            $this->assertStringContainsString('Nothing was changed.', $out);
            $this->assertCorrectedState();
        }
    }

    /** @return array<string, array{0: string, 1: list<string>}> bytes, substrings of the output */
    public static function malformedFiles(): array
    {
        $h = self::H;
        $b = self::B;
        $row = fn (string $date = '02/06/2026', string $code = 'NB-A', string $signUps = '1', string $firstDeposits = '0', string $amount = '1.00') => "{$date},{$code},{$signUps},{$firstDeposits},{$amount}\n";
        $cases = [
            'M02 zero bytes' => ['', ['the file is empty']],
            'M03 header alone' => [$h, ['the file has no data rows']],
            'M04 header renamed' => [str_replace('Report Date', 'Date', $h).$b, ['line 1, header']],
            'M05 header names swapped' => ["Tracking ID,Report Date,Sign Ups,First Depositors,Net Commission (ZAR)\n".$b, ['line 1, header']],
            'M06 no header' => [$b, ['line 1, header']],
            'M07 four fields' => [$h."02/06/2026,NB-A,1,0\n", ['line 2: expected 5 fields, got 4']],
            'M08 six fields' => [$h."02/06/2026,NB-A,1,0,1.00,x\n", ['line 2: expected 5 fields, got 6']],
            'M09 31/02/2026' => [$h.$row(date: '31/02/2026'), ['line 2, Report Date']],
            'M10 ISO date' => [$h.$row(date: '2026-06-02'), ['line 2, Report Date']],
            'M11 2/6/2026' => [$h.$row(date: '2/6/2026'), ['line 2, Report Date']],
            'M12 Sign Ups -1' => [$h.$row(signUps: '-1'), ['line 2, Sign Ups']],
            'M13 Sign Ups 3.0' => [$h.$row(signUps: '3.0'), ['line 2, Sign Ups']],
            'M15 Sign Ups 11 digits' => [$h.$row(signUps: '99999999999'), ['line 2, Sign Ups']],
            'M25 Sign Ups 2147483648' => [$h.$row(signUps: '2147483648'), ['line 2, Sign Ups']],
            'M14 First Depositors empty' => [$h.$row(firstDeposits: ''), ['line 2, First Depositors']],
            'M16 amount 12.3' => [$h.$row(amount: '12.3'), ['line 2, Net Commission (ZAR)']],
            'M17 amount quoted with a comma' => [$h.$row(amount: '"1,234.56"'), ['line 2, Net Commission (ZAR)']],
            'M18 amount R12.30' => [$h.$row(amount: 'R12.30'), ['line 2, Net Commission (ZAR)']],
            'M19 amount 12.345' => [$h.$row(amount: '12.345'), ['line 2, Net Commission (ZAR)']],
            'M20 amount +1.00' => [$h.$row(amount: '+1.00'), ['line 2, Net Commission (ZAR)']],
            'M26 amount 17 digits' => [$h.$row(amount: '12345678901234567.00'), ['line 2, Net Commission (ZAR)']],
            'X2 amount 1e3' => [$h.$row(amount: '1e3'), ['line 2, Net Commission (ZAR)']],
            'X3 amount .50' => [$h.$row(amount: '.50'), ['line 2, Net Commission (ZAR)']],
            'M21 code empty' => [$h.$row(code: ''), ['line 2, Tracking ID']],
            'M27 code with a leading space' => [$h.$row(code: ' NB-A'), ['line 2, Tracking ID']],
            'M28 code with a trailing tab' => [$h.$row(code: "NB-A\t"), ['line 2, Tracking ID']],
            'X13 code of 256 bytes' => [$h.$row(code: str_repeat('K', 256)), [self::CODE_TEXT.str_repeat('K', 60).'..."']],
            'X14 code ending in a form feed' => [$h.$row(code: "NB-A\x0C"), [self::CODE_TEXT.'NB-A\x0C"']],
            'X15 code beginning with DEL' => [$h.$row(code: "\x7FNB-A"), [self::CODE_TEXT.'\x7FNB-A"']],
            'X10 ten large amounts on one day' => [
                $h.implode('', array_map(fn (int $i) => $row(code: "C{$i}", amount: '9999999999999999.99'), range(1, 10))),
                ['Malformed file: 1 problem(s)', 'line 3, Net Commission (ZAR): the amounts of 2026-06-02, added without their signs, exceed 9999999999999999.99'],
            ],
            'X11 both signs, another day does not count' => [
                $h.$row(code: 'P', amount: '9999999999999999.99').$row(date: '03/06/2026', code: 'Q', amount: '9999999999999999.99').$row(code: 'N', amount: '-0.01'),
                ['Malformed file: 1 problem(s)', 'line 4, Net Commission (ZAR): the amounts of 2026-06-02, added'],
            ],
            'X12 counts over the limit' => [
                $h.$row(code: 'A1', signUps: '2147483647').$row(code: 'A2', firstDeposits: '2147483647').$row(code: 'A3', signUps: '0', firstDeposits: '1').$row(code: 'A4', firstDeposits: '1'),
                ['Malformed file: 2 problem(s)', 'line 3, Sign Ups: the total of 2026-06-02 exceeds 2147483647', 'line 4, First Depositors: the total of 2026-06-02 exceeds 2147483647'],
            ],
            'M22 day and code twice' => [$h.$b."02/06/2026,NB-A,2,0,2.00\n", ['line 3, Tracking ID: day and code repeat line 2']],
            'M24 file cut inside an amount' => [substr(self::R, 0, -3), ['line 4, Net Commission (ZAR)']],
            'M29 unclosed quote' => [$h.$row(amount: '"1.00'), ['line 2: broken quoting']],
            'M30 text after a closing quote' => [$h.$row(amount: '"1.0"0'), ['line 2: broken quoting']],
            'M31 quote inside a code' => [$h.$row(code: 'N"B-A'), ['line 2: broken quoting']],
            'X16 line break inside quotes' => [$h."02/06/2026,\"NB\nA\",1,0,1.00\n", ['Malformed file: 2 problem(s)', 'line 2: broken quoting', 'line 3: broken quoting']],
            'X8 unclosed quote in the header' => ['"'.$h.$b, ['Malformed file: 1 problem(s)', 'line 1: broken quoting']],
            'M32 CR CR LF' => [str_replace("\n", "\r\r\n", self::R), ['Malformed file: 1 problem(s)', 'line 1: carriage return outside a CRLF line ending']],
            'M34 CR line ends' => [str_replace("\n", "\r", self::R), ['Malformed file: 1 problem(s)', 'line 1: carriage return outside a CRLF line ending']],
            'M33 CR inside a field' => [$h."02/06/2026,NB-A\r,1,0,1.00\n", ['line 2: carriage return outside a CRLF line ending']],
            'X6 five problems' => [
                $h."31/02/2026,NB-A,x,0,1\n"."02/06/2026,NB-A,1,0\n"."\n"."02/06/2026, NB-A,1,0,1.00\n",
                ['Malformed file: 5 problem(s)', 'line 2, Report Date', 'line 2, Sign Ups', 'line 2, Net Commission (ZAR)', 'line 3: expected 5 fields, got 4', 'line 5, Tracking ID'],
            ],
        ];

        return $cases;
    }

    /** @param list<string> $substrings */
    #[DataProvider('malformedFiles')]
    public function test_malformed_variants(string $bytes, array $substrings): void
    {
        $this->importBoth();

        $this->assertSame(1, $this->importBytes($bytes));
        $out = Artisan::output();
        foreach ($substrings as $substring) {
            $this->assertStringContainsString($substring, $out);
        }
        $this->assertStringContainsString('Nothing was changed.', $out);
        $this->assertStringNotContainsString('Imported.', $out);
        $this->assertCorrectedState();
    }

    /** @return array<string, array{0: string}> */
    public static function acceptedFiles(): array
    {
        $h = self::H;

        return [
            'T1 CRLF line ends' => [str_replace("\n", "\r\n", self::R)],
            'T2 byte order mark' => ["\xEF\xBB\xBF".self::R],
            'T3 no final newline' => [substr(self::R, 0, -1)],
            'T4 two empty lines at the end' => [self::R."\n\n"],
            'T5 rows in reverse order' => [$h."02/06/2026,NB-X,2,0,-0.75\n02/06/2026,NB-B,5,1,50.00\n02/06/2026,NB-A,11,2,120.45\n"],
            'T7 empty lines and quoted fields' => [$h."\n".'"02/06/2026","NB-A",11,2,120.45'."\n\n02/06/2026,NB-B,5,1,50.00\n02/06/2026,NB-X,2,0,-0.75\n"],
        ];
    }

    #[DataProvider('acceptedFiles')]
    public function test_accepted_variants(string $bytes): void
    {
        $this->importBoth();

        $this->assertSame(0, $this->importBytes($bytes));
        $this->assertStringContainsString('2026-06-02  18 / 3 / 169.70 -> 18 / 3 / 169.70', Artisan::output());
        $this->assertCorrectedState();
    }
}
