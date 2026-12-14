<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NorthbankImportTest extends TestCase
{
    use RefreshDatabase;

    private const H = "Report Date,Tracking ID,Sign Ups,First Depositors,Net Commission (ZAR)\n";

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
}
