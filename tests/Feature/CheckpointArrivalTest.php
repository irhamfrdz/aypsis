<?php

namespace Tests\Feature;

use App\Http\Controllers\CheckpointArrivalController;
use App\Http\Controllers\GpsTrackingController;
use App\Models\Karyawan;
use App\Models\SuratJalanArrival;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CheckpointArrivalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 19)->setTime(12, 0));
        (require database_path('migrations/2026_12_19_000001_create_surat_jalan_arrivals_table.php'))->up();
        foreach (SuratJalanArrival::DOCUMENTS as $model) {
            $tableName = (new $model)->getTable();
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('supir');
                $table->string('no_plat');
                $table->string('status');
                $table->timestamps();
            });
            DB::table($tableName)->insert([
                'id' => 1, 'supir' => 'Supir Satu', 'no_plat' => 'B 1234 AB',
                'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function driver(string $name = 'Supir Satu', string $division = 'SUPIR'): User
    {
        return (new User)->forceFill(['id' => 7, 'username' => 'driver'])
            ->setRelation('karyawan', (new Karyawan)->forceFill(['nama_lengkap' => $name, 'divisi' => $division]));
    }

    private function request(array $data, ?User $user = null): Request
    {
        $request = Request::create('/supir/checkpoint-kedatangan/muatan/1', 'POST', $data);
        $request->setUserResolver(fn () => $user ?? $this->driver());

        return $request;
    }

    public function test_both_arrivals_are_recorded_once_with_time_and_recorder_without_completing_document(): void
    {
        $controller = new CheckpointArrivalController;
        $controller->store($this->request(['location' => 'gudang_customer', 'arrived_at' => '2026-12-19T09:30']), 'muatan', 1);
        $controller->store($this->request(['location' => 'gudang_customer', 'arrived_at' => '2026-12-19T10:30']), 'muatan', 1);
        $controller->store($this->request(['location' => 'pelabuhan', 'arrived_at' => '2026-12-19T11:30']), 'muatan', 1);
        $this->assertSame(2, SuratJalanArrival::count());
        $arrival = SuratJalanArrival::where('location', 'gudang_customer')->first();
        $this->assertSame('09:30', $arrival->arrived_at->format('H:i'));
        $this->assertSame(7, $arrival->recorded_by);
        $this->assertSame('Supir Satu', $arrival->recorder_name);
        $this->assertSame('draft', DB::table('surat_jalans')->value('status'));
    }

    public function test_gps_lookup_keeps_document_types_separate_when_ids_are_equal(): void
    {
        (new CheckpointArrivalController)->store($this->request(['location' => 'pelabuhan', 'arrived_at' => '2026-12-19T11:30']), 'bongkaran_batam', 1);
        $controller = (new \ReflectionClass(GpsTrackingController::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod($controller, 'getTrackingSuratJalans');
        foreach (SuratJalanArrival::DOCUMENTS as $type => $model) {
            $query = DB::table((new $model)->getTable())->selectRaw('*, 0 as completion_receipts');
            $document = $method->invoke($controller, $query, $type)->get('B 1234 AB')->first();
            $this->assertNull($document->arrival_gudang_customer);
            if ($type === 'bongkaran_batam') {
                $this->assertSame('2026-12-19 11:30:00', $document->arrival_pelabuhan);
            } else {
                $this->assertNull($document->arrival_pelabuhan);
            }
        }
    }

    public function test_other_drivers_and_non_drivers_cannot_record_arrivals(): void
    {
        foreach ([$this->driver('Supir Lain'), $this->driver('Supir Satu', 'STAFF')] as $user) {
            try {
                (new CheckpointArrivalController)->store($this->request(['location' => 'pelabuhan', 'arrived_at' => '2026-12-19T11:30'], $user), 'muatan', 1);
                $this->fail('Unauthorized driver must be rejected.');
            } catch (HttpException $exception) {
                $this->assertSame(403, $exception->getStatusCode());
            }
        }
        $this->assertSame(0, SuratJalanArrival::count());
    }

    public function test_invalid_location_and_future_arrival_are_rejected(): void
    {
        foreach ([['location' => 'lainnya', 'arrived_at' => '2026-12-19T11:30'], ['location' => 'pelabuhan', 'arrived_at' => '2026-12-20T11:30']] as $data) {
            try {
                (new CheckpointArrivalController)->store($this->request($data), 'muatan', 1);
                $this->fail('Invalid arrival must be rejected.');
            } catch (ValidationException $exception) {
                $this->assertNotEmpty($exception->errors());
            }
        }
        $this->assertSame(0, SuratJalanArrival::count());
    }

    public function test_arrival_form_renders_pending_and_recorded_states(): void
    {
        $this->actingAs($this->driver());
        $this->withoutVite();
        view()->share('errors', new \Illuminate\Support\ViewErrorBag);
        $controller = new CheckpointArrivalController;
        $html = $controller->create($this->request([]), 'muatan', 1)->render();
        $this->assertStringContainsString('Belum Tercatat', $html);
        $this->assertStringContainsString('Simpan Kedatangan', $html);
        $controller->store($this->request(['location' => 'pelabuhan', 'arrived_at' => '2026-12-19T11:30']), 'muatan', 1);
        $html = $controller->create($this->request([]), 'muatan', 1)->render();
        $this->assertStringContainsString('Sudah Sampai', $html);
        $this->assertStringContainsString('19/12/2026 11:30', $html);
        $this->assertStringNotContainsString('value="pelabuhan"', $html);
    }
}
