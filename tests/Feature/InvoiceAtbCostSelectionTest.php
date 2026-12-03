<?php

namespace Tests\Feature;

use App\Http\Controllers\InvoiceAtbController;
use App\Models\InvoiceAtb;
use App\Services\CoaTransactionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvoiceAtbCostSelectionTest extends TestCase
{
    public function test_create_starts_with_cost_cards_and_invalid_values_cannot_skip_selection(): void
    {
        $controller = new InvoiceAtbController(app(CoaTransactionService::class));
        foreach ([[], ['jenis_biaya' => 'unknown'], ['jenis_biaya' => ['pelindo']]] as $query) {
            $view = $controller->create(Request::create('/invoice-atb/create', 'GET', $query));
            $this->assertSame('invoice-atb.pilih-jenis', $view->name());
            $this->assertCount(10, $view->getData()['jenisBiayaOptions']);
        }
    }

    public function test_each_cost_card_opens_form_with_selected_cost(): void
    {
        Schema::create('akun_coa', function (Blueprint $table) {
            $table->id();
            $table->string('tipe_akun');
            $table->string('nama_akun');
            $table->string('nomor_akun');
        });

        try {
            $controller = new InvoiceAtbController(app(CoaTransactionService::class));
            foreach (array_keys(InvoiceAtb::JENIS_BIAYA) as $key) {
                $view = $controller->create(Request::create('/invoice-atb/create', 'GET', ['jenis_biaya' => $key]));
                $this->assertSame('invoice-atb.form', $view->name());
                $this->assertSame($key, $view->getData()['invoice']->jenis_biaya);
            }
        } finally {
            Schema::dropIfExists('akun_coa');
        }
    }
}
