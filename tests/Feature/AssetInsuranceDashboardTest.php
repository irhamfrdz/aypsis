<?php

namespace Tests\Feature;

use App\Http\Controllers\AssetDashboardController;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AssetInsuranceDashboardTest extends TestCase
{
    public function test_buntut_is_excluded_from_all_insurance_statistics_and_lists(): void
    {
        Carbon::setTestNow('2026-12-03 12:00:00');

        try {
            Schema::create('mobils', function (Blueprint $table) {
                $table->id();
                $table->string('jenis')->nullable();
                $table->string('nomor_polisi')->nullable();
                $table->string('asuransi')->nullable();
                foreach (['tanggal_jatuh_tempo_asuransi', 'pajak_stnk', 'pajak_kir', 'pajak_plat'] as $field) {
                    $table->date($field)->nullable();
                }
            });

            foreach (['BUNTUT 20 FEET', ' buntut 40 feet ', 'TRACTOR HEAD', null] as $jenis) {
                foreach (['2026-12-02', '2026-12-10', null] as $date) {
                    DB::table('mobils')->insert([
                        'jenis' => $jenis,
                        'asuransi' => match ($date) {
                            '2026-12-02' => ' Tidak di asuransikan ',
                            '2026-12-10' => 'Asuransi Abda, PT',
                            default => null,
                        },
                        'tanggal_jatuh_tempo_asuransi' => $date,
                        'pajak_kir' => '2026-12-02',
                    ]);
                }
            }

            $data = app(AssetDashboardController::class)->index()->getData();

            $this->assertSame([
                'total_assets' => 2,
                'expiring_soon' => 2,
                'expired' => 2,
                'no_date' => 2,
                'insured' => 2,
                'uninsured' => 2,
                'unknown' => 2,
            ], $data['stats']['asuransi']);
            $this->assertSame([8, 11], $data['expiringAssets']['asuransi']->pluck('id')->all());
            $this->assertEqualsCanonicalizing([7, 10], $data['expiredAssets']['asuransi']->pluck('id')->all());
            $this->assertSame(12, $data['stats']['kir']['expired']);
            $this->assertEqualsCanonicalizing([8, 11], $data['insuranceVehicles']['insured']->pluck('id')->all());
            $this->assertEqualsCanonicalizing([7, 10], $data['insuranceVehicles']['uninsured']->pluck('id')->all());
            $this->assertEqualsCanonicalizing([9, 12], $data['insuranceVehicles']['unknown']->pluck('id')->all());
        } finally {
            Carbon::setTestNow();
        }
    }
}
