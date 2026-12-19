<?php

namespace Tests\Feature;

use App\Http\Controllers\GpsTrackingController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GpsTrackingStatusTest extends TestCase
{
    public function test_completed_documents_have_labels_and_only_recent_completed_documents_are_returned(): void
    {
        Schema::create('tracking_status_test', function (Blueprint $table) {
            $table->id();
            $table->string('no_plat');
            $table->string('status');
            $table->integer('completion_receipts');
            $table->timestamps();
        });

        foreach ([
            [1, 'draft', 0, now()->subDays(30)],
            [2, 'draft', 1, now()],
            [3, 'completed', 0, now()],
            [4, 'draft', 1, now()->subDays(30)],
            [5, 'completed', 0, now()->subDays(30)],
        ] as [$id, $status, $receipts, $date]) {
            DB::table('tracking_status_test')->insert([
                'id' => $id, 'no_plat' => 'B 1234 AB', 'status' => $status,
                'completion_receipts' => $receipts, 'created_at' => $date, 'updated_at' => $date,
            ]);
        }

        $controller = (new \ReflectionClass(GpsTrackingController::class))->newInstanceWithoutConstructor();
        $documents = (new \ReflectionMethod($controller, 'getTrackingSuratJalans'))
            ->invoke($controller, DB::table('tracking_status_test'))->get('B 1234 AB');

        $this->assertEqualsCanonicalizing([1, 2, 3], $documents->pluck('id')->all());
        $statusMethod = new \ReflectionMethod($controller, 'isSuratJalanCompleted');
        $this->assertFalse($statusMethod->invoke($controller, $documents->firstWhere('id', 1)));
        $this->assertTrue($statusMethod->invoke($controller, $documents->firstWhere('id', 2)));
        $this->assertTrue($statusMethod->invoke($controller, $documents->firstWhere('id', 3)));
    }
}
