<?php

namespace Tests\Feature;

use App\Http\Controllers\TunjanganUmkmController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TunjanganUmkmTest extends TestCase
{
    public function test_employee_list_is_loaded_on_click_and_only_contains_truck_and_trailer_drivers(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $controller = app(TunjanganUmkmController::class);
        $initial = $controller->index(Request::create('/'))->getData();
        $this->assertFalse($initial['showKaryawan']);
        $this->assertNull($initial['karyawans']);
        Schema::create('karyawans', function (Blueprint $table) {
            $table->id();
            foreach (['nik', 'nama_lengkap', 'pekerjaan', 'cabang', 'departemen'] as $field) $table->string($field)->nullable();
        });
        foreach (['SUPIR TRUCK', ' supir truck ', 'SUPIR TRAILER', 'ADMIN', 'SUPIR TRUCK CADANGAN', null] as $index => $job) {
            DB::table('karyawans')->insert(['nama_lengkap' => 'Karyawan '.$index, 'pekerjaan' => $job]);
        }
        $data = $controller->index(Request::create('/', 'GET', ['hitung' => 1]))->getData();
        $this->assertTrue($data['showKaryawan']);
        $this->assertSame(3, $data['karyawans']->total());
        $this->assertSame(['Karyawan 0', 'Karyawan 1', 'Karyawan 2'], $data['karyawans']->pluck('nama_lengkap')->all());
        $this->assertStringContainsString('hitung=1', $data['karyawans']->url(2));
        DB::table('karyawans')->where('nama_lengkap', 'Karyawan 1')->update(['nik' => 'TRUCK-001']);
        DB::table('karyawans')->where('nama_lengkap', 'Karyawan 3')->update(['nik' => 'TRUCK-001']);
        $byName = $controller->index(Request::create('/', 'GET', ['hitung' => 1, 'search' => 'Karyawan 0']))->getData();
        $this->assertSame(['Karyawan 0'], $byName['karyawans']->pluck('nama_lengkap')->all());
        $byNik = $controller->index(Request::create('/', 'GET', ['hitung' => 1, 'search' => ' TRUCK-001 ']))->getData();
        $this->assertSame(['Karyawan 1'], $byNik['karyawans']->pluck('nama_lengkap')->all());
        $this->assertSame('TRUCK-001', $byNik['search']);
        $this->assertStringContainsString('search=TRUCK-001', $byNik['karyawans']->url(2));
        $empty = $controller->index(Request::create('/', 'GET', ['hitung' => 1, 'search' => 'Tidak Ada']))->getData();
        $this->assertSame(0, $empty['karyawans']->total());
        $ajaxRequest = Request::create('/', 'GET', ['hitung' => 1, 'search' => 'TRUCK-001']);
        $ajaxRequest->headers->set('X-Requested-With', 'XMLHttpRequest');
        $response = $controller->index($ajaxRequest);
        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $payload = $response->getData(true);
        $this->assertSame('1', $payload['total']);
        $this->assertStringContainsString('Karyawan 1', $payload['html']);
        $this->assertStringNotContainsString('Karyawan 3', $payload['html']);
        $this->assertStringContainsString('umkm-employee-checkbox', $payload['html']);
        $this->assertStringNotContainsString('<html', $payload['html']);
        $ajaxRequest = Request::create('/', 'GET', ['hitung' => 1, 'search' => 'Karyawan 2']);
        $ajaxRequest->headers->set('X-Requested-With', 'XMLHttpRequest');
        $trailer = $controller->index($ajaxRequest)->getData(true);
        $this->assertSame('1', $trailer['total']);
        $this->assertStringContainsString('SUPIR TRAILER', $trailer['html']);
        $this->assertStringContainsString('Karyawan 2', $trailer['html']);
        app('blade.compiler')->compile(view()->getFinder()->find('tunjangan-umkm.index'));
        $this->assertFileExists(app('blade.compiler')->getCompiledPath(view()->getFinder()->find('tunjangan-umkm.index')));
    }
}
