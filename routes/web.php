<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AbsensiImportController;
use App\Http\Controllers\AktivitasLainnyaController;
use App\Http\Controllers\Api\ADMSController;
use App\Http\Controllers\AssetDashboardController;
use App\Http\Controllers\AsuransiTandaTerimaController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BiayaBensinController;
use App\Http\Controllers\BuruhController;
use App\Http\Controllers\CabangController;
use App\Http\Controllers\CheckpointController;
use App\Http\Controllers\CutiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartemenController;
use App\Http\Controllers\DivisiController;
use App\Http\Controllers\JenisBarangController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KontainerController;
use App\Http\Controllers\KontainerImportController;
use App\Http\Controllers\Master\KlasifikasiBiayaController;
use App\Http\Controllers\MasterBankController;
use App\Http\Controllers\MasterChasisBatamController;
use App\Http\Controllers\MasterGudangAmprahanController;
use App\Http\Controllers\MasterItemKwitansiController;
use App\Http\Controllers\MasterKegiatanController;
use App\Http\Controllers\MasterLwbpLamaController;
use App\Http\Controllers\MasterNamaBarangAmprahanController;
use App\Http\Controllers\MasterPelayananPelabuhanController;
use App\Http\Controllers\MasterPenerimaBuktiPotongPphController;
use App\Http\Controllers\MasterPengirimPenerimaController;
use App\Http\Controllers\MasterPricelistAirTawarController;
use App\Http\Controllers\MasterPricelistKanisirBanController;
use App\Http\Controllers\MasterPricelistObAntarGudangController;
use App\Http\Controllers\MasterPricelistObController;
use App\Http\Controllers\MasterTujuanKirimController;
use App\Http\Controllers\MasterTypeBonAmprahanController;
use App\Http\Controllers\MerkBanController;
use App\Http\Controllers\MesinController;
use App\Http\Controllers\MobilController;
use App\Http\Controllers\NaikKapalController;
use App\Http\Controllers\NamaStockBanController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDataManagementController;
use App\Http\Controllers\OutstandingController;
use App\Http\Controllers\PajakController;
use App\Http\Controllers\PekerjaanController;
use App\Http\Controllers\PelamarKaryawanController;
use App\Http\Controllers\PembayaranAktivitasLainController;
use App\Http\Controllers\PembayaranAktivitasAtbController;
use App\Http\Controllers\PembayaranAktivitasLainnyaController;
use App\Http\Controllers\PembayaranObController;
use App\Http\Controllers\PembayaranPranotaCatController;
use App\Http\Controllers\PembayaranPranotaObController;
use App\Http\Controllers\PembayaranPranotaOngkosTrukController;
use App\Http\Controllers\PembayaranPranotaRitController;
use App\Http\Controllers\PembayaranPranotaSuratJalanController;
use App\Http\Controllers\PembayaranPranotaUangJalanController;
use App\Http\Controllers\PembayaranUangMukaController;
use App\Http\Controllers\PenerimaController;
use App\Http\Controllers\PengirimController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PranotaBpjsController;
use App\Http\Controllers\PranotaOngkosTrukController;
use App\Http\Controllers\PricelistCatController;
use App\Http\Controllers\ProspekBatamController;
use App\Http\Controllers\ProspekController;
// use App\Http\Controllers\PranotaSuratJalanController; // Disabled - replaced with pranota uang jalan
// use App\Http\Controllers\PranotaRitKenekController; // Removed - not used
use App\Http\Controllers\RealisasiUangMukaController;
use App\Http\Controllers\ReportBuruhController;
use App\Http\Controllers\SertifikatKapalController;
use App\Http\Controllers\SupirDashboardController;
use App\Http\Controllers\TagihanCatController;
use App\Http\Controllers\TandaTerimaLclController;
use App\Http\Controllers\TermController;
use App\Http\Controllers\TipeAkunController;
use App\Http\Controllers\TipeBarangController;
use App\Http\Controllers\TipeStockBanController;
use App\Http\Controllers\TujuanController;
use App\Http\Controllers\TujuanKegiatanUtamaController;
use App\Http\Controllers\UangMakanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorAmprahanController;
use App\Http\Controllers\VendorAsuransiController;
use App\Http\Controllers\VendorBengkelController;
use Illuminate\Support\Facades\Auth;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/ /*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Di sini Anda dapat mendaftarkan rute web untuk aplikasi Anda. Rute ini
| dimuat oleh RouteServiceProvider dan semua rute tersebut akan
| ditetapkan ke grup middleware "web".
|
*/

// Rute untuk login dan logout
use Illuminate\Support\Facades\Route;

// ADMS ZKTeco Push Endpoint
Route::get('iclock/cdata', [ADMSController::class, 'handshake']);
Route::post('iclock/cdata', [ADMSController::class, 'receiveData']);
Route::get('iclock/getrequest', [ADMSController::class, 'getRequest']);
Route::post('iclock/devicecmd', [ADMSController::class, 'deviceCmd']);

Route::get('debug-adms', function () {
    $logPath = storage_path('logs/laravel.log');
    if (! file_exists($logPath)) {
        return 'Log file not found di: '.$logPath;
    }

    $lines = file($logPath);
    if (! $lines) {
        return 'Log file empty or unreadable';
    }

    $output = '';
    // Ambil 3000 baris terakhir agar pasti tertangkap
    $tail = array_slice($lines, -3000);
    foreach ($tail as $line) {
        if (stripos($line, 'ADMS') !== false) {
            $output .= htmlspecialchars($line);
        }
    }

    return response('<pre>'.($output ?: 'Belum ada log ADMS dalam 3000 baris terakhir. Pastikan mesin dalam keadaan menyala dan terhubung ke internet.').'</pre>');
});

// ADMS Command Queue Routes
Route::middleware(['auth'])->group(function () {
    Route::get('master/mesin-users', [\App\Http\Controllers\MesinUserController::class, 'index'])->name('mesin-users.index');
    Route::post('master/mesin-users/queue-sync', [\App\Http\Controllers\MesinUserController::class, 'queueSync'])->name('mesin-users.queue-sync');
    Route::get('master/mesin-users/export', [\App\Http\Controllers\MesinUserController::class, 'export'])->name('mesin-users.export');
});

// Public Landing Page (Company Profile)
Route::get('/', function () {
    return view('landing');
})->name('home');

// Public Pelabuhan Tujuan
Route::get('/pelabuhan-tujuan', function () {
    $pelabuhans = \App\Models\MasterPelabuhan::aktif()->orderBy('nama_pelabuhan', 'asc')->get();

    return view('pelabuhan-tujuan', compact('pelabuhans'));
})->name('public.pelabuhan');

// Public Layanan - Sea Freight
Route::get('/layanan/sea-freight', function () {
    return view('layanan.sea-freight');
})->name('public.layanan.sea-freight');

// Public Layanan - FCL
Route::get('/layanan/fcl', function () {
    return view('layanan.fcl');
})->name('public.layanan.fcl');

Route::get('/layanan/lcl', function () {
    return view('layanan.lcl');
})->name('public.layanan.lcl');

Route::get('/layanan/door-to-door', function () {
    return view('layanan.door-to-door');
})->name('public.layanan.door-to-door');

Route::get('/layanan/project-cargo', function () {
    return view('layanan.project-cargo');
})->name('public.layanan.project-cargo');

Route::get('/layanan/inland-transportation', function () {
    return view('layanan.inland-transportation');
})->name('public.layanan.inland-transportation');

Route::get('/layanan/customs-ftz', function () {
    return view('layanan.customs-ftz');
})->name('public.layanan.customs-ftz');

// Public Rute
Route::get('/rute/jakarta-jabodetabek', function () {
    return view('rute.jakarta-jabodetabek');
})->name('public.rute.jakarta-jabodetabek');

Route::get('/rute/batam', function () {
    return view('rute.batam'); // Placeholder for later
})->name('public.rute.batam');

Route::get('/rute/tanjung-pinang-bintan', function () {
    return view('rute.tanjung-pinang-bintan'); // Placeholder for later
})->name('public.rute.tanjung-pinang-bintan');

Route::get('/rute/karimun', function () {
    return view('rute.karimun'); // Placeholder for later
})->name('public.rute.karimun');

Route::get('/rute/lingga', function () {
    return view('rute.lingga'); // Placeholder for later
})->name('public.rute.lingga');

Route::get('/rute/anambas', function () {
    return view('rute.anambas'); // Placeholder for later
})->name('public.rute.anambas');

Route::get('/rute/natuna', function () {
    return view('rute.natuna'); // Placeholder for later
})->name('public.rute.natuna');

Route::get('/rute/other-destination', function () {
    return view('rute.other-destination'); // Placeholder for later
})->name('public.rute.other-destination');

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

// Public onboarding routes for karyawan (first-time self-registration / onboarding)
// Onboarding crew checklist khusus untuk karyawan baru (public, tanpa auth)
Route::get('karyawan/{karyawan}/onboarding-crew-checklist', [App\Http\Controllers\KaryawanController::class, 'onboardingCrewChecklist'])
    ->name('karyawan.onboarding-crew-checklist');
// Route edit khusus untuk onboarding (public, tanpa middleware permission)
Route::get('karyawan/{karyawan}/onboarding-edit', [App\Http\Controllers\KaryawanController::class, 'onboardingEdit'])
    ->name('karyawan.onboarding-edit');
// Route update khusus untuk onboarding (public, tanpa middleware permission)
Route::put('karyawan/{karyawan}/onboarding-update', [App\Http\Controllers\KaryawanController::class, 'onboardingUpdate'])
    ->name('karyawan.onboarding-update');
// Route update crew checklist khusus untuk onboarding (public, tanpa middleware permission)
Route::post('karyawan/{karyawan}/onboarding-crew-checklist', [App\Http\Controllers\KaryawanController::class, 'updateCrewChecklistOnboarding'])
    ->name('karyawan.onboarding-crew-checklist.update');
// Diletakkan di atas agar tidak tertimpa oleh group admin/master
Route::get('karyawan/create', [AuthController::class, 'showKaryawanRegisterForm'])->name('karyawan.create');
Route::post('karyawan', [AuthController::class, 'registerKaryawan'])->name('karyawan.store');

// Registration routes (admin only)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->group(function () {
    Route::get('register/karyawan', [AuthController::class, 'showKaryawanRegisterForm'])->name('register.karyawan');
    Route::post('register/karyawan', [AuthController::class, 'registerKaryawan'])->name('register.karyawan.store');
    Route::get('register/user', [AuthController::class, 'showUserRegisterForm'])->name('register.user');
    Route::post('register/user', [AuthController::class, 'registerUser'])->name('register.user.store');
});

// Recruitment routes (Public)
Route::get('recruitment', [App\Http\Controllers\PelamarKaryawanController::class, 'create'])->name('recruitment.create');
Route::post('recruitment', [App\Http\Controllers\PelamarKaryawanController::class, 'store'])->name('recruitment.store');

// Test Edit Payment Functionality
// Route untuk copy permission (di luar middleware auth agar bisa digunakan di form create)
Route::get('master/user/{user}/permissions-for-copy', [UserController::class, 'getUserPermissionsForCopy'])
    ->name('master.user.permissions-for-copy');

Route::get('master/permission-templates/{template}', [UserController::class, 'getTemplateMatrix'])
    ->name('master.permission-templates.matrix');

// Route untuk memperbaiki data nama kapal KM SUMBER ABADI - DELETED
// Route::get('/fix-kapal-sumber-abadi', ...);

// Chatbox API Routes
Route::get('api/chat/messages', [\App\Http\Controllers\ChatController::class, 'getMessages'])->name('api.chat.messages');
Route::get('api/chat/faqs', [\App\Http\Controllers\ChatController::class, 'getFaqs'])->name('api.chat.faqs');
Route::post('api/chat/send', [\App\Http\Controllers\ChatController::class, 'sendMessage'])->name('api.chat.send');

// Rute yang dilindungi middleware auth (tambahkan pemeriksaan karyawan, persetujuan, dan checklist ABK)
Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureKaryawanPresent::class,
    \App\Http\Middleware\EnsureUserApproved::class,
    \App\Http\Middleware\EnsureCrewChecklistComplete::class,
])->group(function () {

    Route::get('purchase-orders', [\App\Http\Controllers\PurchaseOrderController::class, 'index'])
        ->name('purchase-orders.index')->middleware('can:purchase-order-view');
    Route::get('purchase-orders/create', [\App\Http\Controllers\PurchaseOrderController::class, 'create'])
        ->name('purchase-orders.create')->middleware('can:purchase-order-create');
    Route::post('purchase-orders', [\App\Http\Controllers\PurchaseOrderController::class, 'store'])
        ->name('purchase-orders.store')->middleware('can:purchase-order-create');
    Route::get('purchase-orders/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderController::class, 'show'])
        ->name('purchase-orders.show')->middleware('can:purchase-order-view');
    Route::get('purchase-orders/{purchaseOrder}/print', [\App\Http\Controllers\PurchaseOrderController::class, 'print'])
        ->name('purchase-orders.print')->middleware('can:purchase-order-view');
    Route::get('purchase-orders/{purchaseOrder}/edit', [\App\Http\Controllers\PurchaseOrderController::class, 'edit'])
        ->name('purchase-orders.edit')->middleware('can:purchase-order-update');
    Route::put('purchase-orders/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderController::class, 'update'])
        ->name('purchase-orders.update')->middleware('can:purchase-order-update');
    Route::delete('purchase-orders/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderController::class, 'destroy'])
        ->name('purchase-orders.destroy')->middleware('can:purchase-order-delete');

    // Jurnal OPT/OPP berdiri sendiri dan tidak terhubung ke modul Biaya Kapal.
    Route::get('jurnal-opp-opt', [\App\Http\Controllers\JurnalOppOptController::class, 'index'])
        ->name('jurnal-opp-opt.index')
        ->middleware('can:jurnal-opp-opt-view');
    Route::get('jurnal-opp-opt/manifest-options', [\App\Http\Controllers\JurnalOppOptController::class, 'manifestOptions'])
        ->name('jurnal-opp-opt.manifest-options')
        ->middleware('can:jurnal-opp-opt-create');
    Route::get('jurnal-opp-opt/create', [\App\Http\Controllers\JurnalOppOptController::class, 'create'])
        ->name('jurnal-opp-opt.create')
        ->middleware('can:jurnal-opp-opt-create');
    Route::post('jurnal-opp-opt', [\App\Http\Controllers\JurnalOppOptController::class, 'store'])
        ->name('jurnal-opp-opt.store')
        ->middleware('can:jurnal-opp-opt-create');
    Route::get('jurnal-opp-opt/{jurnalOppOpt}/edit', [\App\Http\Controllers\JurnalOppOptController::class, 'edit'])
        ->name('jurnal-opp-opt.edit')
        ->middleware('can:jurnal-opp-opt-update');
    Route::match(['put', 'patch'], 'jurnal-opp-opt/{jurnalOppOpt}', [\App\Http\Controllers\JurnalOppOptController::class, 'update'])
        ->name('jurnal-opp-opt.update')
        ->middleware('can:jurnal-opp-opt-update');
    Route::delete('jurnal-opp-opt/{jurnalOppOpt}', [\App\Http\Controllers\JurnalOppOptController::class, 'destroy'])
        ->name('jurnal-opp-opt.destroy')
        ->middleware('can:jurnal-opp-opt-delete');

    // Denah gudang uses the existing warehouse view/edit permissions.
    Route::middleware('can:master-gudang-view')->group(function () {
        Route::get('/denah-gudang', [\App\Http\Controllers\GudangPlanController::class, 'index'])->name('denah-gudang.index');
        Route::get('/denah-gudang/{gudang}', [\App\Http\Controllers\GudangPlanController::class, 'show'])->name('denah-gudang.show');
        Route::get('/master-gudang/{master_gudang}/layout', [\App\Http\Controllers\GudangPlanController::class, 'layout'])->name('master-gudang.layout');
        Route::middleware('can:master-gudang-edit')->group(function () {
            Route::put('/master-gudang/{master_gudang}/layout', [\App\Http\Controllers\GudangPlanController::class, 'updateLayout'])->name('master-gudang.layout.update');
            Route::put('/denah-gudang/{gudang}/positions', [\App\Http\Controllers\GudangPlanController::class, 'store'])->name('denah-gudang.positions.store');
            Route::delete('/denah-gudang/{gudang}/positions/{position}', [\App\Http\Controllers\GudangPlanController::class, 'destroy'])->whereNumber('position')->name('denah-gudang.positions.destroy');
        });
    });

    // Stowage Plan Web View
    Route::get('/stowage-plan', [\App\Http\Controllers\StowagePlanWebController::class, 'index'])
        ->name('stowage-plan.index')
        ->middleware('can:stowage-plan-view');
    Route::get('/stowage-plan/{ship}', [\App\Http\Controllers\StowagePlanWebController::class, 'show'])
        ->name('stowage-plan.show')
        ->middleware('can:stowage-plan-view');

    // Chatbox Management Routes
    Route::get('/chat', [\App\Http\Controllers\ChatController::class, 'index'])
        ->name('chat.index')
        ->middleware('can:chatbox-view');
    Route::get('/chat/{sessionId}', [\App\Http\Controllers\ChatController::class, 'show'])
        ->name('chat.show')
        ->middleware('can:chatbox-view');
    Route::post('/chat/reply', [\App\Http\Controllers\ChatController::class, 'reply'])
        ->name('chat.reply')
        ->middleware('can:chatbox-view');
    Route::delete('/chat/{sessionId}', [\App\Http\Controllers\ChatController::class, 'destroy'])
        ->name('chat.destroy')
        ->middleware('can:chatbox-delete');

    // Chatbox FAQ Management Routes
    Route::get('/chat-faqs', [\App\Http\Controllers\ChatFaqController::class, 'index'])
        ->name('chat.faq.index')
        ->middleware('can:chatbox-view');
    Route::post('/chat-faqs', [\App\Http\Controllers\ChatFaqController::class, 'store'])
        ->name('chat.faq.store')
        ->middleware('can:chatbox-create');
    Route::put('/chat-faqs/{id}', [\App\Http\Controllers\ChatFaqController::class, 'update'])
        ->name('chat.faq.update')
        ->middleware('can:chatbox-edit');
    Route::delete('/chat-faqs/{id}', [\App\Http\Controllers\ChatFaqController::class, 'destroy'])
        ->name('chat.faq.destroy')
        ->middleware('can:chatbox-delete');

    // 📦 Surat Jalan Pengambilan/Pengembalian Kontainer Sewa

    Route::get('pranota-bpjs/riwayat', [PranotaBpjsController::class, 'index'])->name('pranota-bpjs.history');
    Route::get('pranota-bpjs/{pranota_bpj}/update-data', [PranotaBpjsController::class, 'refreshData'])->name('pranota-bpjs.refresh-data');
    Route::post('pranota-bpjs/{pranota_bpj}/update-data', [PranotaBpjsController::class, 'storeRefresh'])->name('pranota-bpjs.store-refresh');
    Route::get('pranota-bpjs/{pranota_bpj}/export-excel', [PranotaBpjsController::class, 'exportExcel'])->name('pranota-bpjs.export-excel');
    Route::get('pranota-bpjs-perubahan-karyawan', [PranotaBpjsController::class, 'employeeChanges'])->name('pranota-bpjs.employee-changes');
    Route::get('pranota-bpjs/print-multiple', [PranotaBpjsController::class, 'printMultiple'])->name('pranota-bpjs.print-multiple');
    Route::get('pranota-bpjs/{pranota_bpj}/print', [PranotaBpjsController::class, 'print'])->name('pranota-bpjs.print');
    Route::get('pranota-bpjs/gabung', [PranotaBpjsController::class, 'mergeSelection'])->name('pranota-bpjs.merge-selection');
    Route::post('pranota-bpjs/gabung', [PranotaBpjsController::class, 'merge'])->name('pranota-bpjs.merge');
    Route::resource('pranota-bpjs', PranotaBpjsController::class);
    Route::get('pembayaran-pranota-bpjs/{pembayaran_pranota_bpj}/print', [\App\Http\Controllers\PembayaranPranotaBpjsController::class, 'print'])->name('pembayaran-pranota-bpjs.print')->middleware('can:pembayaran-pranota-bpjs-view');
    Route::post('pembayaran-pranota-bpjs/{pembayaran_pranota_bpj}/sync-coa', [\App\Http\Controllers\PembayaranPranotaBpjsController::class, 'syncCoa'])->name('pembayaran-pranota-bpjs.sync-coa')->middleware('can:pembayaran-pranota-bpjs-create');
    Route::post('pembayaran-pranota-bpjs/{pembayaran_pranota_bpj}/refresh-employees', [\App\Http\Controllers\PembayaranPranotaBpjsController::class, 'refreshEmployees'])->name('pembayaran-pranota-bpjs.refresh-employees')->middleware('can:pembayaran-pranota-bpjs-create');
    Route::resource('pembayaran-pranota-bpjs', \App\Http\Controllers\PembayaranPranotaBpjsController::class)->only(['index', 'create', 'store', 'show', 'update', 'destroy']);

    Route::get('master-customer-buruh/download-template', [\App\Http\Controllers\MasterCustomerBuruhController::class, 'downloadTemplate'])->name('master-customer-buruh.download-template');
    Route::post('master-customer-buruh/import', [\App\Http\Controllers\MasterCustomerBuruhController::class, 'import'])->name('master-customer-buruh.import');
    Route::resource('master-customer-buruh', \App\Http\Controllers\MasterCustomerBuruhController::class);
    Route::resource('master-group-bp-jamsostek', \App\Http\Controllers\MasterGroupBpJamsostekController::class);

    Route::get('master-rumus-bpjs/{id}/discount-employees', [\App\Http\Controllers\MasterRumusBpjsController::class, 'discountEmployees'])->name('master-rumus-bpjs.discount-employees');
    Route::put('master-rumus-bpjs/{id}/discount-exclusions', [\App\Http\Controllers\MasterRumusBpjsController::class, 'saveDiscountExclusions'])->name('master-rumus-bpjs.discount-exclusions');
    Route::post('master-rumus-bpjs/bulk-update', [\App\Http\Controllers\MasterRumusBpjsController::class, 'bulkUpdate'])->name('master-rumus-bpjs.bulk-update');
    Route::resource('master-rumus-bpjs', \App\Http\Controllers\MasterRumusBpjsController::class)->except(['create', 'show', 'edit']);

    // The old routes and resource controller were deleted to allow a full rewrite.
    // If you want them restored later, use your backup or reintroduce new routes/controllers.

    // Vendor Kontainer Sewa (Master Vendor - existing CRUD)
    Route::resource('vendor-kontainer-sewa', \App\Http\Controllers\VendorKontainerSewaController::class);

    // Report History Cuti
    Route::get('report-history-cuti', [\App\Http\Controllers\Report\HistoryCutiController::class, 'selectKaryawan'])
        ->name('report-history-cuti.select-karyawan')
        ->middleware('can:report-history-cuti-view');
    Route::get('report-history-cuti/data', [\App\Http\Controllers\Report\HistoryCutiController::class, 'index'])
        ->name('report-history-cuti.index')
        ->middleware('can:report-history-cuti-view');

    /*
    |===========================================================================
    | 🏠 DASHBOARD & CORE SYSTEM ROUTES
    |===========================================================================
    */

    // Backup database route
    Route::get('/backup-database', [\App\Http\Controllers\BackupController::class, 'download'])
        ->name('backup.database')
        ->middleware(['auth']);

    Route::get('/dashboard/nomor-terakhir/excel', \App\Http\Controllers\LastDocumentNumbersDownloadController::class)
        ->name('dashboard.nomor-terakhir.download')
        ->middleware('only.kiky');

    // Dashboard utama untuk admin/staff - controller handles permission logic
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/dashboard-armada', [\App\Http\Controllers\DashboardArmadaController::class, 'index'])
        ->name('dashboard-armada.index')
        ->middleware('can:master-mobil-view');
    Route::post('/dashboard-armada/availability', [\App\Http\Controllers\ArmadaAvailabilityController::class, 'store'])
        ->name('dashboard-armada.availability.store')
        ->middleware('can:master-mobil-update');
    Route::delete('/dashboard-armada/availability/{availability}', [\App\Http\Controllers\ArmadaAvailabilityController::class, 'destroy'])
        ->name('dashboard-armada.availability.destroy')
        ->middleware('can:master-mobil-update');
    Route::patch('/dashboard-armada/availability/{availability}', [\App\Http\Controllers\ArmadaAvailabilityController::class, 'update'])
        ->name('dashboard-armada.availability.update')
        ->middleware('can:master-mobil-update');

    // Dashboard khusus divisi HRD
    Route::get('/hrd-dashboard', [\App\Http\Controllers\HrdDashboardController::class, 'index'])
        ->name('hrd.dashboard')
        ->middleware('can:hrd-dashboard-view');

    Route::get('/hrd-dashboard/export', [\App\Http\Controllers\HrdDashboardController::class, 'exportExcel'])
        ->name('hrd.dashboard.export')
        ->middleware('can:hrd-dashboard-export');

    Route::get('/hrd-dashboard/export-detail', [\App\Http\Controllers\HrdDashboardController::class, 'exportDetail'])
        ->name('hrd.dashboard.export-detail')
        ->middleware('can:hrd-dashboard-export');

    // Dashboard asuransi asset
    Route::get('/dashboard/asset-insurance', [AssetDashboardController::class, 'index'])
        ->middleware(['auth'])
        ->name('dashboard.asset-insurance');

    /*
        |===========================================================================
        | �👥 USER & PERMISSION MANAGEMENT - Granular Permission System
        |===========================================================================
        | User administration with matrix-based permission management
        */

    // ═══════════════════════════════════════════════════════════════════════
    // 👤 USER MANAGEMENT - Full CRUD + Permission Management
    // ═══════════════════════════════════════════════════════════════════════

    // ═══════════════════════════════════════════════════════════════════════
    // 👤 USER MANAGEMENT - Resource Routes with Granular Permissions
    // ═══════════════════════════════════════════════════════════════════════

    Route::prefix('master')->name('master.')->middleware(['auth'])->group(function () {
        Route::get('approval-lembur-hrd', [\App\Http\Controllers\ApprovalLemburHrdController::class, 'index'])
            ->name('approval-lembur-hrd.index')->middleware('can:approval-lembur-hrd-view');
        Route::post('approval-lembur-hrd/{approvalLemburHrd}/decision', [\App\Http\Controllers\ApprovalLemburHrdController::class, 'decide'])
            ->name('approval-lembur-hrd.decide')->middleware(['can:approval-lembur-hrd-view', 'can:approval-lembur-hrd-approve']);

        // Lokasi Absensi
        Route::get('lokasi-absensi', function () {
            return view('master-lokasi-absensi.index');
        })->name('lokasi-absensi.index')->middleware('can:master-lokasi-absensi-view');

        Route::prefix('perencanaan-lembur')->name('perencanaan-lembur.')
            ->controller(\App\Http\Controllers\MasterPerencanaanLemburController::class)->group(function () {
                Route::get('/', 'index')->name('index')->middleware('can:master-perencanaan-lembur-view');
                Route::get('/create', 'create')->name('create')->middleware('can:master-perencanaan-lembur-create');
                Route::post('/', 'store')->name('store')->middleware('can:master-perencanaan-lembur-create');
                Route::get('/{perencanaanLembur}/edit', 'edit')->name('edit')->middleware('can:master-perencanaan-lembur-update');
                Route::put('/{perencanaanLembur}', 'update')->name('update')->middleware('can:master-perencanaan-lembur-update');
                Route::delete('/{perencanaanLembur}', 'destroy')->name('destroy')->middleware('can:master-perencanaan-lembur-delete');
            });

        // Jam Kerja (Shift)
        Route::get('jam-kerja', function () {
            return view('master-jam-kerja.index');
        })->name('jam-kerja.index')->middleware('can:master-jam-kerja-view');

        // Persetujuan Absensi
        Route::get('persetujuan-absensi', function () {
            return view('master-persetujuan-absensi.index');
        })->name('persetujuan-absensi.index')->middleware('can:approval-absensi-view');

        Route::get('persetujuan-absensi/riwayat', function () {
            return view('master-persetujuan-absensi.riwayat');
        })->name('persetujuan-absensi.riwayat')->middleware('can:approval-absensi-view');

        Route::get('persetujuan-absensi/print-multiple', function (Illuminate\Http\Request $request) {
            $items = $request->input('items', []);
            $dataToPrint = [];

            foreach ($items as $item) {
                $type = $item['type'] ?? '';
                $id = $item['id'] ?? '';
                \App\Services\AttendanceApprovalAccess::authorizePermission(auth()->user(), $type, (int) $id, false);

                if ($type === 'cutis') {
                    $data = DB::table('cutis')
                        ->leftJoin('karyawans', 'cutis.karyawan_id', '=', 'karyawans.id')
                        ->select('cutis.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik', 'karyawans.nik_supervisor', 'karyawans.supervisor')
                        ->where('cutis.id', $id)
                        ->first();
                    if ($data) {
                        $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                        $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : ($data->supervisor ?? '');

                        $tanggal_mulai = \Carbon\Carbon::parse($data->tanggal_mulai);
                        $tanggal_selesai = \Carbon\Carbon::parse($data->tanggal_selesai);

                        $lama_cuti = 0;
                        $currentDate = $tanggal_mulai->copy();
                        while ($currentDate <= $tanggal_selesai) {
                            if (! $currentDate->isWeekend()) {
                                $lama_cuti++;
                            }
                            $currentDate->addDay();
                        }
                        $data->lama_cuti = $lama_cuti;

                        $tahun = $tanggal_mulai->format('Y');
                        $saldo = DB::table('saldo_cutis')
                            ->where('karyawan_id', $data->karyawan_id)
                            ->where('tahun', $tahun)
                            ->first();
                        $data->saldo = $saldo;

                        $data->nama_hrd = '';
                        if (! empty($data->approved_by_hrd)) {
                            $hrdUser = DB::table('users')->where('id', $data->approved_by_hrd)->first();
                            if ($hrdUser) {
                                $hrdKaryawan = DB::table('karyawans')->where('user_id', $hrdUser->id)->first();
                                $data->nama_hrd = $hrdKaryawan ? $hrdKaryawan->nama_lengkap : $hrdUser->username;
                            }
                        }

                        $dataToPrint[] = ['type' => 'cuti', 'data' => $data];
                    }
                } elseif ($type === 'permohonan_izins') {
                    $data = DB::table('permohonan_izins')
                        ->leftJoin('karyawans', 'permohonan_izins.nik', '=', 'karyawans.nik')
                        ->select('permohonan_izins.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik_supervisor')
                        ->where('permohonan_izins.id', $id)
                        ->first();
                    if ($data) {
                        $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                        $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : '';

                        $dataToPrint[] = ['type' => 'izin', 'data' => $data];
                    }
                } elseif ($type === 'persetujuan_absensi_lemburs') {
                    $data = DB::table('persetujuan_absensi_lemburs')
                        ->leftJoin('karyawans', 'persetujuan_absensi_lemburs.karyawan_id', '=', 'karyawans.id')
                        ->select('persetujuan_absensi_lemburs.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik', 'karyawans.nik_supervisor', 'karyawans.supervisor')
                        ->where('persetujuan_absensi_lemburs.id', $id)
                        ->first();
                    if ($data) {
                        $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                        $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : ($data->supervisor ?? '');
                        $data->lembur_id = $data->id;

                        $dataToPrint[] = ['type' => 'lembur', 'data' => $data];
                    }
                } elseif ($type === 'persetujuan_absensi_lupas') {
                    $data = DB::table('persetujuan_absensi_lupas')
                        ->leftJoin('karyawans', 'persetujuan_absensi_lupas.karyawan_id', '=', 'karyawans.id')
                        ->select('persetujuan_absensi_lupas.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik', 'karyawans.nik_supervisor', 'karyawans.supervisor')
                        ->where('persetujuan_absensi_lupas.id', $id)
                        ->first();
                    if ($data && stripos($data->tipe_absen, 'lembur') !== false) {
                        $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                        $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : ($data->supervisor ?? '');
                        $data->lembur_id = $data->id;

                        $data->jam_mulai = stripos($data->tipe_absen, 'mulai') !== false ? $data->waktu : null;
                        $data->jam_selesai = stripos($data->tipe_absen, 'selesai') !== false ? $data->waktu : null;
                        $data->keterangan = $data->alasan;

                        $dataToPrint[] = ['type' => 'lembur', 'data' => $data];
                    }
                }
            }

            if (empty($dataToPrint)) {
                abort(404);
            }

            return view('master-persetujuan-absensi.print-multiple', compact('dataToPrint'));
        })->name('persetujuan-absensi.print-multiple')->middleware('can:approval-absensi-view');

        Route::get('persetujuan-absensi/print/{type}/{id}', function ($type, $id) {
            \App\Services\AttendanceApprovalAccess::authorizePermission(auth()->user(), $type, (int) $id, false);
            if ($type === 'cutis') {
                $data = DB::table('cutis')
                    ->leftJoin('karyawans', 'cutis.karyawan_id', '=', 'karyawans.id')
                    ->select('cutis.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik', 'karyawans.nik_supervisor', 'karyawans.supervisor')
                    ->where('cutis.id', $id)
                    ->first();
                if (! $data) {
                    abort(404);
                }

                // Get supervisor name
                $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : ($data->supervisor ?? '');

                // Hitung Lama Cuti
                $tanggal_mulai = \Carbon\Carbon::parse($data->tanggal_mulai);
                $tanggal_selesai = \Carbon\Carbon::parse($data->tanggal_selesai);

                $lama_cuti = 0;
                $currentDate = $tanggal_mulai->copy();
                while ($currentDate <= $tanggal_selesai) {
                    if (! $currentDate->isWeekend()) {
                        $lama_cuti++;
                    }
                    $currentDate->addDay();
                }
                $data->lama_cuti = $lama_cuti;

                // Ambil Saldo Cuti
                $tahun = $tanggal_mulai->format('Y');
                $saldo = DB::table('saldo_cutis')
                    ->where('karyawan_id', $data->karyawan_id)
                    ->where('tahun', $tahun)
                    ->first();
                $data->saldo = $saldo;

                // HRD Name
                $data->nama_hrd = '';
                if (! empty($data->approved_by_hrd)) {
                    $hrdUser = DB::table('users')->where('id', $data->approved_by_hrd)->first();
                    if ($hrdUser) {
                        $hrdKaryawan = DB::table('karyawans')->where('user_id', $hrdUser->id)->first();
                        $data->nama_hrd = $hrdKaryawan ? $hrdKaryawan->nama_lengkap : $hrdUser->username;
                    }
                }

                return view('master-persetujuan-absensi.print-cuti', compact('data'));
            } elseif ($type === 'permohonan_izins') {
                $data = DB::table('permohonan_izins')
                    ->leftJoin('karyawans', 'permohonan_izins.nik', '=', 'karyawans.nik')
                    ->select('permohonan_izins.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik_supervisor')
                    ->where('permohonan_izins.id', $id)
                    ->first();
                if (! $data) {
                    abort(404);
                }

                // Get supervisor name
                $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : '';

                return view('master-persetujuan-absensi.print-izin', compact('data'));
            } elseif ($type === 'persetujuan_absensi_lemburs') {
                $data = DB::table('persetujuan_absensi_lemburs')
                    ->leftJoin('karyawans', 'persetujuan_absensi_lemburs.karyawan_id', '=', 'karyawans.id')
                    ->select('persetujuan_absensi_lemburs.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik', 'karyawans.nik_supervisor', 'karyawans.supervisor')
                    ->where('persetujuan_absensi_lemburs.id', $id)
                    ->first();
                if (! $data) {
                    abort(404);
                }

                // Get supervisor name
                $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : ($data->supervisor ?? '');

                // Assign id for consistency
                $data->lembur_id = $data->id;

                return view('master-persetujuan-absensi.print-lembur', compact('data'));
            } elseif ($type === 'persetujuan_absensi_lupas') {
                $data = DB::table('persetujuan_absensi_lupas')
                    ->leftJoin('karyawans', 'persetujuan_absensi_lupas.karyawan_id', '=', 'karyawans.id')
                    ->select('persetujuan_absensi_lupas.*', 'karyawans.nama_lengkap', 'karyawans.divisi', 'karyawans.nik', 'karyawans.nik_supervisor', 'karyawans.supervisor')
                    ->where('persetujuan_absensi_lupas.id', $id)
                    ->first();
                if (! $data) {
                    abort(404);
                }

                // Get supervisor name
                $supervisor = DB::table('karyawans')->where('nik', $data->nik_supervisor ?? '')->first();
                $data->nama_supervisor = $supervisor ? $supervisor->nama_lengkap : ($data->supervisor ?? '');

                $data->lembur_id = $data->id;

                // Adapt to lembur format
                if (stripos($data->tipe_absen, 'lembur') !== false) {
                    $data->jam_mulai = stripos($data->tipe_absen, 'mulai') !== false ? $data->waktu : null;
                    $data->jam_selesai = stripos($data->tipe_absen, 'selesai') !== false ? $data->waktu : null;
                    $data->keterangan = $data->alasan;

                    return view('master-persetujuan-absensi.print-lembur', compact('data'));
                }

                // Fallback for non-lembur lupa absen if forced to print
                abort(404, 'Cetak untuk Lupa Absen jenis ini belum didukung.');
            }
            abort(404);
        })->name('persetujuan-absensi.print')->middleware('can:approval-absensi-view');

        // Persetujuan Absensi Lupa
        Route::group(['prefix' => 'persetujuan-absensi-lupa', 'as' => 'persetujuan-absensi-lupa.'], function () {
            Route::get('/', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'index'])->name('index')->middleware('can:approval-absensi-lupa-view');
            Route::get('/create', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'create'])->name('create')->middleware('can:approval-absensi-lupa-create');
            Route::post('/', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'store'])->name('store')->middleware('can:approval-absensi-lupa-create');
            Route::get('/{persetujuanAbsensiLupa}/edit', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'edit'])->name('edit')->middleware('can:approval-absensi-lupa-edit');
            Route::put('/{persetujuanAbsensiLupa}', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'update'])->name('update')->middleware('can:approval-absensi-lupa-edit');
            Route::delete('/{persetujuanAbsensiLupa}', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'destroy'])->name('destroy')->middleware('can:approval-absensi-lupa-delete');
            Route::post('/{persetujuanAbsensiLupa}/approve', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'approve'])->name('approve')->middleware('can:approval-absensi-lupa-approve');
            Route::post('/{persetujuanAbsensiLupa}/reject', [\App\Http\Controllers\MasterPersetujuanAbsensiLupaController::class, 'reject'])->name('reject')->middleware('can:approval-absensi-lupa-approve');
        });

        // Persetujuan Absensi Lembur
        Route::group(['prefix' => 'persetujuan-absensi-lembur', 'as' => 'persetujuan-absensi-lembur.'], function () {
            Route::get('/', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'index'])->name('index')->middleware('can:approval-absensi-lembur-view');
            Route::get('/create', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'create'])->name('create')->middleware('can:approval-absensi-lembur-create');
            Route::post('/', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'store'])->name('store')->middleware('can:approval-absensi-lembur-create');
            Route::get('/{persetujuanAbsensiLembur}/edit', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'edit'])->name('edit')->middleware('can:approval-absensi-lembur-edit');
            Route::put('/{persetujuanAbsensiLembur}', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'update'])->name('update')->middleware('can:approval-absensi-lembur-edit');
            Route::delete('/{persetujuanAbsensiLembur}', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'destroy'])->name('destroy')->middleware('can:approval-absensi-lembur-delete');
            Route::post('/{persetujuanAbsensiLembur}/approve', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'approve'])->name('approve')->middleware('can:approval-absensi-lembur-approve');
            Route::post('/{persetujuanAbsensiLembur}/reject', [\App\Http\Controllers\MasterPersetujuanAbsensiLemburController::class, 'reject'])->name('reject')->middleware('can:approval-absensi-lembur-approve');
        });

        // User Management - Separate routes to avoid middleware conflicts
        Route::get('user', [UserController::class, 'index'])
            ->name('user.index')
            ->middleware('can:master-user-view');

        // Recruitment Management
        Route::get('pelamar-karyawan', [PelamarKaryawanController::class, 'index'])
            ->name('pelamar-karyawan.index')
            ->middleware('can:master-karyawan-view');

        Route::get('pelamar-karyawan/{pelamar}', [PelamarKaryawanController::class, 'show'])
            ->name('pelamar-karyawan.show')
            ->middleware('can:master-karyawan-view');

        Route::get('user-online', [\App\Http\Controllers\OnlineUserController::class, 'index'])
            ->name('user.online')
            ->middleware('only.kiky');

        Route::get('user/create', [UserController::class, 'create'])
            ->name('user.create')
            ->middleware('can:master-user-create');

        Route::post('user', [UserController::class, 'store'])
            ->name('user.store')
            ->middleware('can:master-user-create');

        Route::get('user/{user}', [UserController::class, 'show'])
            ->name('user.show')
            ->middleware('can:master-user-view');

        Route::post('user/reset-all-permissions', [UserController::class, 'resetAllPermissions'])
            ->name('user.reset-all-permissions')
            ->middleware('only.kiky');

        Route::get('user/{user}/edit', [UserController::class, 'edit'])
            ->name('user.edit')
            ->middleware('can:master-user-update');

        Route::put('user/{user}', [UserController::class, 'update'])
            ->name('user.update')
            ->middleware('can:master-user-update');

        Route::patch('user/{user}', [UserController::class, 'update'])
            ->name('user.update')
            ->middleware('can:master-user-update');

        Route::delete('user/{user}', [UserController::class, 'destroy'])
            ->name('user.destroy')
            ->middleware('can:master-user-delete');

        // Additional user management routes with specific permissions
        Route::prefix('user')->name('user.')->group(function () {
            Route::post('bulk-assign-permissions', [UserController::class, 'bulkAssignPermissions'])
                ->name('bulk-assign-permissions')
                ->middleware('can:master-user-bulk-manage');
            Route::get('bulk-manage', [UserController::class, 'bulkManage'])
                ->name('bulk-manage')
                ->middleware('can:master-user-bulk-manage');
            Route::get('{user}/permissions', [UserController::class, 'getUserPermissions'])
                ->name('get-permissions')
                ->middleware('can:master-user-view');
            Route::post('{user}/assign-template', [UserController::class, 'assignTemplate'])
                ->name('assign-template')
                ->middleware('can:master-user-update');
        });

        // API Endpoints for Persetujuan Absensi (Protected by Auth)
        Route::prefix('api')->group(function () {
            Route::get('/admin/pending-attendance', function () {
                abort_unless(auth()->user()->can('approval-absensi-view'), 403);
                $rows = \App\Services\AttendanceApprovalAccess::pendingQuery(auth()->user())
                    ->orderBy('a.waktu', 'desc')->get();

                return response()->json($rows);
            });

            Route::get('/admin/pending-permissions', function () {
                $user = auth()->user();
                abort_unless($user->can('approval-absensi-view'), 403);

                $cutis = DB::table('cutis')
                    ->leftJoin('karyawans', 'cutis.karyawan_id', '=', 'karyawans.id')
                    ->whereIn('cutis.status', ['PENDING', 'Pending', 'pending', 'Menunggu Persetujuan', 'Menunggu', 'menunggu', 'Pending SPV', 'PENDING SPV', 'Pending HRD', 'PENDING HRD'])
                    ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                    ->select(
                        'cutis.id',
                        'cutis.karyawan_id',
                        'karyawans.nik',
                        'karyawans.nama_lengkap as nama',
                        'karyawans.divisi',
                        'cutis.jenis_cuti as jenis_izin',
                        'cutis.tanggal_mulai',
                        'cutis.tanggal_selesai',
                        DB::raw('NULL as waktu'),
                        'cutis.keterangan as alasan',
                        DB::raw('NULL as lampiran'),
                        'cutis.status',
                        'cutis.created_at',
                        'cutis.updated_at',
                        DB::raw("'cutis' as tabel_sumber")
                    );

                $lupas = DB::table('persetujuan_absensi_lupas')
                    ->leftJoin('karyawans', 'persetujuan_absensi_lupas.karyawan_id', '=', 'karyawans.id')
                    ->whereIn('persetujuan_absensi_lupas.status', ['pending'])
                    ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                    ->select(
                        'persetujuan_absensi_lupas.id',
                        'persetujuan_absensi_lupas.karyawan_id',
                        'karyawans.nik',
                        'karyawans.nama_lengkap as nama',
                        'karyawans.divisi',
                        'persetujuan_absensi_lupas.tipe_absen as jenis_izin',
                        'persetujuan_absensi_lupas.tanggal as tanggal_mulai',
                        'persetujuan_absensi_lupas.tanggal as tanggal_selesai',
                        'persetujuan_absensi_lupas.waktu',
                        'persetujuan_absensi_lupas.alasan',
                        DB::raw('NULL as lampiran'),
                        'persetujuan_absensi_lupas.status',
                        'persetujuan_absensi_lupas.created_at',
                        'persetujuan_absensi_lupas.updated_at',
                        DB::raw("'persetujuan_absensi_lupas' as tabel_sumber")
                    );

                $rows = DB::table('permohonan_izins')
                    ->leftJoin('karyawans', function ($join) {
                        $join->on('permohonan_izins.karyawan_id', '=', 'karyawans.id')
                            ->orWhere(fn ($query) => $query->whereNull('permohonan_izins.karyawan_id')->whereColumn('permohonan_izins.nik', 'karyawans.nik'));
                    })
                    ->whereIn('permohonan_izins.status', ['PENDING', 'Pending', 'pending', 'Menunggu Persetujuan', 'Menunggu', 'menunggu', 'Pending SPV', 'PENDING SPV', 'Pending HRD', 'PENDING HRD'])
                    ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                    ->select(
                        'permohonan_izins.id',
                        'permohonan_izins.karyawan_id',
                        'permohonan_izins.nik',
                        'permohonan_izins.nama',
                        'permohonan_izins.divisi',
                        'permohonan_izins.jenis_izin',
                        'permohonan_izins.tanggal_mulai',
                        'permohonan_izins.tanggal_selesai',
                        'permohonan_izins.waktu',
                        'permohonan_izins.alasan',
                        'permohonan_izins.lampiran',
                        'permohonan_izins.status',
                        'permohonan_izins.created_at',
                        'permohonan_izins.updated_at',
                        DB::raw("'permohonan_izins' as tabel_sumber")
                    )
                    ->union($cutis)
                    ->union($lupas)
                    ->orderBy('created_at', 'desc')
                    ->get();

                foreach ($rows as $row) {
                    if (strtolower($row->jenis_izin) === 'tahunan') {
                        $tahun = date('Y', strtotime($row->tanggal_mulai));
                        $saldo = DB::table('saldo_cutis')
                            ->where('karyawan_id', $row->karyawan_id)
                            ->where('tahun', $tahun)
                            ->first();

                        $row->sisa_cuti = $saldo ? $saldo->sisa_cuti : 12;
                    }
                }

                return response()->json($rows);
            });

            Route::get('/admin/history-permissions', function () {
                $user = auth()->user();
                abort_unless($user->can('approval-absensi-view'), 403);

                $filter = request('filter_jenis');
                $queries = collect();

                if (! $filter || $filter === 'cuti') {
                    $queries->push(
                        DB::table('cutis')
                            ->leftJoin('karyawans', 'cutis.karyawan_id', '=', 'karyawans.id')
                            ->whereNotIn('cutis.status', ['PENDING', 'Pending', 'pending', 'Menunggu Persetujuan', 'Menunggu', 'menunggu', 'Pending SPV', 'PENDING SPV', 'Pending HRD', 'PENDING HRD'])
                            ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                            ->select(
                                'cutis.id',
                                'cutis.karyawan_id',
                                'karyawans.nik',
                                'karyawans.nama_lengkap as nama',
                                'karyawans.divisi',
                                'cutis.jenis_cuti as jenis_izin',
                                'cutis.tanggal_mulai',
                                'cutis.tanggal_selesai',
                                DB::raw('NULL as waktu'),
                                'cutis.keterangan as alasan',
                                DB::raw('NULL as lampiran'),
                                'cutis.status',
                                'cutis.created_at',
                                'cutis.updated_at',
                                DB::raw("'cutis' as tabel_sumber")
                            )
                    );
                }

                if (! $filter || $filter === 'lupa') {
                    $queries->push(
                        DB::table('persetujuan_absensi_lupas')
                            ->leftJoin('karyawans', 'persetujuan_absensi_lupas.karyawan_id', '=', 'karyawans.id')
                            ->whereNotIn('persetujuan_absensi_lupas.status', ['pending'])
                            ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                            ->select(
                                'persetujuan_absensi_lupas.id',
                                'persetujuan_absensi_lupas.karyawan_id',
                                'karyawans.nik',
                                'karyawans.nama_lengkap as nama',
                                'karyawans.divisi',
                                'persetujuan_absensi_lupas.tipe_absen as jenis_izin',
                                'persetujuan_absensi_lupas.tanggal as tanggal_mulai',
                                'persetujuan_absensi_lupas.tanggal as tanggal_selesai',
                                'persetujuan_absensi_lupas.waktu',
                                'persetujuan_absensi_lupas.alasan',
                                DB::raw('NULL as lampiran'),
                                'persetujuan_absensi_lupas.status',
                                'persetujuan_absensi_lupas.created_at',
                                'persetujuan_absensi_lupas.updated_at',
                                DB::raw("'persetujuan_absensi_lupas' as tabel_sumber")
                            )
                    );
                }

                if (! $filter || ! in_array($filter, ['cuti', 'lupa', 'lembur'])) {
                    $izinQuery = DB::table('permohonan_izins')
                        ->leftJoin('karyawans', function ($join) {
                        $join->on('permohonan_izins.karyawan_id', '=', 'karyawans.id')
                            ->orWhere(fn ($query) => $query->whereNull('permohonan_izins.karyawan_id')->whereColumn('permohonan_izins.nik', 'karyawans.nik'));
                    })
                        ->whereNotIn('permohonan_izins.status', ['PENDING', 'Pending', 'pending', 'Menunggu Persetujuan', 'Menunggu', 'menunggu', 'Pending SPV', 'PENDING SPV', 'Pending HRD', 'PENDING HRD'])
                        ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                        ->select(
                            'permohonan_izins.id',
                            'permohonan_izins.karyawan_id',
                            'permohonan_izins.nik',
                            'permohonan_izins.nama',
                            'permohonan_izins.divisi',
                            'permohonan_izins.jenis_izin',
                            'permohonan_izins.tanggal_mulai',
                            'permohonan_izins.tanggal_selesai',
                            'permohonan_izins.waktu',
                            'permohonan_izins.alasan',
                            'permohonan_izins.lampiran',
                            'permohonan_izins.status',
                            'permohonan_izins.created_at',
                            'permohonan_izins.updated_at',
                            DB::raw("'permohonan_izins' as tabel_sumber")
                        );

                    if ($filter) {
                        $izinQuery->where('permohonan_izins.jenis_izin', $filter);
                    }
                    $queries->push($izinQuery);
                }

                if (! $filter || $filter === 'lembur') {
                    $queries->push(
                        DB::table('persetujuan_absensi_lemburs')
                            ->leftJoin('karyawans', 'persetujuan_absensi_lemburs.karyawan_id', '=', 'karyawans.id')
                            ->whereNotIn('persetujuan_absensi_lemburs.status', ['pending'])
                            ->tap(fn ($query) => \App\Services\AttendanceApprovalAccess::scopeEmployee($query, $user))
                            ->select(
                                'persetujuan_absensi_lemburs.id',
                                'persetujuan_absensi_lemburs.karyawan_id',
                                'karyawans.nik',
                                'karyawans.nama_lengkap as nama',
                                'karyawans.divisi',
                                DB::raw("'lembur' as jenis_izin"),
                                'persetujuan_absensi_lemburs.tanggal as tanggal_mulai',
                                'persetujuan_absensi_lemburs.tanggal as tanggal_selesai',
                                DB::raw("CONCAT(persetujuan_absensi_lemburs.jam_mulai, ' - ', persetujuan_absensi_lemburs.jam_selesai) as waktu"),
                                'persetujuan_absensi_lemburs.keterangan as alasan',
                                'persetujuan_absensi_lemburs.foto as lampiran',
                                'persetujuan_absensi_lemburs.status',
                                'persetujuan_absensi_lemburs.created_at',
                                'persetujuan_absensi_lemburs.updated_at',
                                DB::raw("'persetujuan_absensi_lemburs' as tabel_sumber")
                            )
                    );
                }

                $mainQuery = $queries->shift();
                foreach ($queries as $q) {
                    $mainQuery->union($q);
                }

                $rows = $mainQuery->orderBy('created_at', 'desc')->limit(200)->get();

                foreach ($rows as $row) {
                    if (strtolower($row->jenis_izin) === 'tahunan') {
                        $tahun = date('Y', strtotime($row->tanggal_mulai));
                        $saldo = DB::table('saldo_cutis')
                            ->where('karyawan_id', $row->karyawan_id)
                            ->where('tahun', $tahun)
                            ->first();

                        $row->sisa_cuti = $saldo ? $saldo->sisa_cuti : 12;
                    }
                }

                return response()->json($rows);
            });

            Route::post('/attendance/approve', function (\Illuminate\Http\Request $request) {
                $data = $request->validate(['attendance_id' => 'required|integer']);
                \App\Services\AttendanceApprovalAccess::authorizePending(auth()->user(), (int) $data['attendance_id']);

                $updateData = [
                    'status' => 'HADIR',
                    'updated_at' => now(),
                ];

                if ($request->hasFile('admin_lampiran')) {
                    $file = $request->file('admin_lampiran');
                    $filename = time().'_approve_'.uniqid().'.'.$file->getClientOriginalExtension();
                    $file->move(public_path('uploads/admin_attachments'), $filename);
                    $updateData['admin_lampiran'] = '/uploads/admin_attachments/'.$filename;
                }

                abort_if(DB::table('absensis')->where('id', $data['attendance_id'])->where('status', 'PERSETUJUAN')->update($updateData) === 0, 409, 'Permintaan ini sudah diproses.');

                return response()->json(['message' => 'Absensi berhasil disetujui, status berubah menjadi HADIR.']);
            });

            Route::post('/attendance/reject', function (\Illuminate\Http\Request $request) {
                $data = $request->validate(['attendance_id' => 'required|integer']);
                \App\Services\AttendanceApprovalAccess::authorizePending(auth()->user(), (int) $data['attendance_id']);

                $updateData = [
                    'status' => 'DITOLAK',
                    'updated_at' => now(),
                ];

                if ($request->hasFile('admin_lampiran')) {
                    $file = $request->file('admin_lampiran');
                    $filename = time().'_reject_'.uniqid().'.'.$file->getClientOriginalExtension();
                    $file->move(public_path('uploads/admin_attachments'), $filename);
                    $updateData['admin_lampiran'] = '/uploads/admin_attachments/'.$filename;
                }

                abort_if(DB::table('absensis')->where('id', $data['attendance_id'])->where('status', 'PERSETUJUAN')->update($updateData) === 0, 409, 'Permintaan ini sudah diproses.');

                return response()->json(['message' => 'Absensi berhasil ditolak, status berubah menjadi DITOLAK.']);
            });

            Route::post('/admin/permissions/approve', function (\Illuminate\Http\Request $request) {
                return DB::transaction(function () use ($request) {
                    $data = $request->validate([
                        'permission_id' => 'required|integer',
                        'tabel_sumber' => ['nullable', \Illuminate\Validation\Rule::in(\App\Services\AttendanceApprovalAccess::PERMISSION_TABLES)],
                    ]);

                    $table = $data['tabel_sumber'] ?? 'permohonan_izins';
                    $permission = \App\Services\AttendanceApprovalAccess::authorizePermission(auth()->user(), $table, (int) $data['permission_id']);


                    // Jika permohonan sebelumnya belum APPROVED dan jenisnya adalah tahunan
                    $jenis = $table === 'cutis' ? $permission->jenis_cuti : ($table === 'persetujuan_absensi_lupas' ? $permission->tipe_absen : $permission->jenis_izin);
                    if (strtoupper($permission->status) !== 'APPROVED' && strtolower((string) $jenis) === 'tahunan') {
                        $karyawan_id = $permission->karyawan_id;
                        $tahun = date('Y', strtotime($permission->tanggal_mulai));

                        $start = \Carbon\Carbon::parse($permission->tanggal_mulai)->startOfDay();
                        $end = \Carbon\Carbon::parse($permission->tanggal_selesai)->startOfDay();
                        $diffDays = $start->diffInDays($end) + 1;

                        $saldo = \App\Models\SaldoCuti::where('karyawan_id', $karyawan_id)
                            ->where('tahun', $tahun)
                            ->first();

                        if ($saldo) {
                            $saldo->cuti_terpakai += $diffDays;
                            $saldo->sisa_cuti = $saldo->total_cuti - $saldo->cuti_terpakai;
                            $saldo->save();
                        } else {
                            \App\Models\SaldoCuti::create([
                                'karyawan_id' => $karyawan_id,
                                'tahun' => $tahun,
                                'total_cuti' => 12,
                                'cuti_terpakai' => $diffDays,
                                'sisa_cuti' => 12 - $diffDays,
                            ]);
                        }
                    }

                    $updateData = [
                        'status' => $table === 'persetujuan_absensi_lupas' ? 'approved' : 'APPROVED',
                        'updated_at' => now(),
                    ];

                    if ($request->hasFile('admin_lampiran')) {
                        $file = $request->file('admin_lampiran');
                        $filename = time().'_approve_izin_'.uniqid().'.'.$file->getClientOriginalExtension();
                        $file->move(public_path('uploads/admin_attachments'), $filename);
                        $updateData['admin_lampiran'] = '/uploads/admin_attachments/'.$filename;
                    }

                    DB::table($table)->where('id', $data['permission_id'])->update($updateData);

                    if ($table === 'permohonan_izins'
                        && strtolower(str_replace(' ', '_', trim((string) $permission->jenis_izin))) === 'pulang_cepat') {
                        app(\App\Services\EarlyLeaveAttendanceService::class)->record($permission);
                    }

                    // SYNC KE ABSENSI UNTUK LUPA ABSEN & LEMBUR
                    $karyawan = \App\Models\Karyawan::find($permission->karyawan_id);
                    if ($karyawan && strtoupper($permission->status) !== 'APPROVED' && $permission->status !== 'approved') {
                        if ($table === 'persetujuan_absensi_lupas') {
                            $waktuDateTime = \Carbon\Carbon::parse($permission->tanggal)->format('Y-m-d').' '.\Carbon\Carbon::parse($permission->waktu)->format('H:i:s');

                            $tanggalAbsen = \Carbon\Carbon::parse($permission->tanggal);
                            $startDateObj = $tanggalAbsen->copy()->setTime(6, 0, 0);
                            $endDateObj = $tanggalAbsen->copy()->addDays(1)->setTime(5, 59, 59);

                            // Mapping tipe absen ke format absensis yang standar
                            $mappedTipe = $permission->tipe_absen;
                            if (strtolower($mappedTipe) === 'mulai lembur') {
                                $mappedTipe = 'lembur_masuk';
                            } elseif (strtolower($mappedTipe) === 'selesai lembur') {
                                $mappedTipe = 'lembur_pulang';
                            } elseif (strtolower($mappedTipe) === 'check in') {
                                $mappedTipe = 'masuk';
                            } elseif (strtolower($mappedTipe) === 'pulang') {
                                $mappedTipe = 'pulang';
                            }

                            $existingLog = \App\Models\Absensi::where('nik', $karyawan->nik)
                                ->where('tipe', $mappedTipe)
                                ->whereBetween('waktu', [$startDateObj, $endDateObj])
                                ->first();

                            if ($existingLog) {
                                $existingLog->update([
                                    'waktu' => $waktuDateTime,
                                    'keterangan' => 'Lupa Absen: '.$permission->alasan,
                                    'status' => 'Valid',
                                    'device' => 'Manual Approval',
                                ]);
                            } else {
                                \App\Models\Absensi::create([
                                    'karyawan_id' => $karyawan->id,
                                    'nik' => $karyawan->nik,
                                    'waktu' => $waktuDateTime,
                                    'tipe' => $mappedTipe,
                                    'keterangan' => 'Lupa Absen: '.$permission->alasan,
                                    'status' => 'Valid',
                                    'device' => 'Manual Approval',
                                ]);
                            }
                        } elseif ($table === 'persetujuan_absensi_lemburs') {
                            $waktuMasuk = \Carbon\Carbon::parse($permission->tanggal)->setTimeFromTimeString($permission->jam_mulai);
                            $waktuPulang = \Carbon\Carbon::parse($permission->tanggal)->setTimeFromTimeString($permission->jam_selesai);

                            if ($waktuPulang->lt($waktuMasuk)) {
                                $waktuPulang->addDay();
                            }

                            \App\Models\Absensi::create([
                                'karyawan_id' => $karyawan->id,
                                'nik' => $karyawan->nik ?? '-',
                                'waktu' => $waktuMasuk,
                                'tipe' => 'lembur_masuk',
                                'keterangan' => "Disetujui dari form lembur: {$permission->keterangan}",
                            ]);

                            if ($permission->jam_selesai) {
                                \App\Models\Absensi::create([
                                    'karyawan_id' => $karyawan->id,
                                    'nik' => $karyawan->nik ?? '-',
                                    'waktu' => $waktuPulang,
                                    'tipe' => 'lembur_pulang',
                                    'keterangan' => "Disetujui dari form lembur: {$permission->keterangan}",
                                ]);
                            }
                        }
                    }

                    return response()->json(['message' => 'Permohonan berhasil disetujui.']);
                });
            });

            Route::post('/admin/permissions/reject', function (\Illuminate\Http\Request $request) {
                return DB::transaction(function () use ($request) {
                    $data = $request->validate([
                        'permission_id' => 'required|integer',
                        'tabel_sumber' => ['nullable', \Illuminate\Validation\Rule::in(\App\Services\AttendanceApprovalAccess::PERMISSION_TABLES)],
                    ]);

                    $table = $data['tabel_sumber'] ?? 'permohonan_izins';
                    $permission = \App\Services\AttendanceApprovalAccess::authorizePermission(auth()->user(), $table, (int) $data['permission_id']);

                    $updateData = [
                        'status' => $table === 'persetujuan_absensi_lupas' ? 'rejected' : 'REJECTED',
                        'updated_at' => now(),
                    ];

                    if ($request->hasFile('admin_lampiran')) {
                        $file = $request->file('admin_lampiran');
                        $filename = time().'_reject_izin_'.uniqid().'.'.$file->getClientOriginalExtension();
                        $file->move(public_path('uploads/admin_attachments'), $filename);
                        $updateData['admin_lampiran'] = '/uploads/admin_attachments/'.$filename;
                    }

                    DB::table($table)->where('id', $data['permission_id'])->update($updateData);

                    return response()->json(['message' => 'Permohonan ditolak.']);
                });
            });
        });

    });

    /*
    |===========================================================================
    | 📊 MASTER DATA MANAGEMENT ROUTES
    |===========================================================================
    | All master data CRUD operations organized alphabetically for easy navigation
    */

    Route::view('rekap', 'rekap.index')->name('rekap.index');
    Route::prefix('rekap-premi-abk')->name('rekap-premi-abk.')->middleware('can:rekap-premi-abk-view')->group(function () {
        Route::get('/', [\App\Http\Controllers\RekapPremiAbkController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\RekapPremiAbkController::class, 'create'])->name('create')->middleware('can:rekap-premi-abk-create');
        Route::get('/bpjs-preview', [\App\Http\Controllers\RekapPremiAbkController::class, 'bpjsPreview'])->name('bpjs-preview')->middleware('can:rekap-premi-abk-edit-detail');
        Route::post('/', [\App\Http\Controllers\RekapPremiAbkController::class, 'store'])->name('store')->middleware('can:rekap-premi-abk-create');
        Route::get('/{rekapPremiAbk}', [\App\Http\Controllers\RekapPremiAbkController::class, 'show'])->whereNumber('rekapPremiAbk')->name('show');
        Route::get('/{rekapPremiAbk}/export', [\App\Http\Controllers\RekapPremiAbkController::class, 'export'])->whereNumber('rekapPremiAbk')->name('export');
        Route::get('/{rekapPremiAbk}/print', [\App\Http\Controllers\RekapPremiAbkController::class, 'print'])->whereNumber('rekapPremiAbk')->name('print');
        Route::get('/{rekapPremiAbk}/premi/{premiAbk}/edit', [\App\Http\Controllers\RekapPremiAbkController::class, 'edit'])->name('edit')->middleware('can:rekap-premi-abk-edit-detail');
        Route::put('/{rekapPremiAbk}/premi/{premiAbk}', [\App\Http\Controllers\RekapPremiAbkController::class, 'update'])->name('update')->middleware('can:rekap-premi-abk-edit-detail');
    });

    Route::prefix('master')->name('master.')->group(function () {

        Route::view('data', 'master.data.index')->name('data.index');

        Route::get('tarif', function () {
            $user = auth()->user();
            $items = collect(config('master_tarif'))->filter(fn ($item) => $item['permission'] && ($user->can($item['permission']) || (! empty($item['admin']) && $user->hasRole('admin')))
            );

            abort_if($items->isEmpty(), 403);

            $items = collect(config('master_tarif'))->filter(fn ($item) => ! $item['permission'] || $user->can($item['permission']) || (! empty($item['admin']) && $user->hasRole('admin'))
            );

            return view('master.tarif.index', compact('items'));
        })->name('tarif.index');

        Route::post('pengirim-import', [App\Http\Controllers\PengirimController::class, 'import'])->name('pengirim.import.process')->middleware('can:master-pengirim-create');

        // Master Nama Barang Amprahan
        Route::get('nama-barang-amprahan/template', [MasterNamaBarangAmprahanController::class, 'downloadTemplate'])->name('nama-barang-amprahan.template');
        Route::post('nama-barang-amprahan/import', [MasterNamaBarangAmprahanController::class, 'import'])->name('nama-barang-amprahan.import');
        Route::get('nama-barang-amprahan/export', [MasterNamaBarangAmprahanController::class, 'export'])->name('nama-barang-amprahan.export');
        Route::resource('nama-barang-amprahan', MasterNamaBarangAmprahanController::class)
            ->middlewareFor(['create', 'store'], 'can:master-nama-barang-amprahan-create');

        // Master Gudang Amprahan
        Route::resource('gudang-amprahan', MasterGudangAmprahanController::class);

        // Master Type Bon Amprahan
        Route::resource('type-gaji-karyawan', \App\Http\Controllers\MasterTypeGajiKaryawanController::class)
            ->except('show')
            ->parameters(['type-gaji-karyawan' => 'typeGajiKaryawan']);

        Route::resource('type-bon-amprahan', MasterTypeBonAmprahanController::class)
            ->parameters(['type-bon-amprahan' => 'typeBonAmprahan'])
            ->middleware([
                'index' => 'can:master-type-bon-amprahan-view',
                'show' => 'can:master-type-bon-amprahan-view',
                'create' => 'can:master-type-bon-amprahan-create',
                'store' => 'can:master-type-bon-amprahan-create',
                'edit' => 'can:master-type-bon-amprahan-update',
                'update' => 'can:master-type-bon-amprahan-update',
                'destroy' => 'can:master-type-bon-amprahan-delete',
            ]);

        // Master Alat Berat
        Route::get('alat-berat/template', [\App\Http\Controllers\AlatBeratController::class, 'downloadTemplate'])->name('alat-berat.template');
        Route::post('alat-berat/import', [\App\Http\Controllers\AlatBeratController::class, 'import'])->name('alat-berat.import');
        Route::resource('alat-berat', \App\Http\Controllers\AlatBeratController::class);

        // Master LWBP Lama
        Route::resource('lwbp-lama', MasterLwbpLamaController::class)->middleware([
            'index' => 'can:master-lwbp-lama-view',
            'show' => 'can:master-lwbp-lama-view',
            'create' => 'can:master-lwbp-lama-create',
            'store' => 'can:master-lwbp-lama-create',
            'edit' => 'can:master-lwbp-lama-update',
            'update' => 'can:master-lwbp-lama-update',
            'destroy' => 'can:master-lwbp-lama-delete',
        ]);

        // Dedicated ABK Karyawan Page
        Route::get('karyawan-abk', [KaryawanController::class, 'abkIndex'])
            ->name('karyawan.abk-index')
            ->middleware('can:master-karyawan-abk-view');
        Route::post('karyawan-abk/kapal/{kapal}/abk', [KaryawanController::class, 'assignAbkKapal'])
            ->name('karyawan.abk-kapal.assign')->middleware(['can:master-karyawan-abk-update', 'can:master-kapal.view']);
        Route::delete('karyawan-abk/kapal/{kapal}/abk/{karyawan}', [KaryawanController::class, 'removeAbkKapal'])
            ->name('karyawan.abk-kapal.remove')->middleware(['can:master-karyawan-abk-update', 'can:master-kapal.view']);

        // Karyawan Approval Routes
        Route::get('karyawan-approval', [\App\Http\Controllers\KaryawanApprovalController::class, 'index'])
            ->name('karyawan.approval.index')
            ->middleware('can:master-karyawan-approval');
        Route::post('karyawan-approval/{approval}/approve', [\App\Http\Controllers\KaryawanApprovalController::class, 'approve'])
            ->name('karyawan.approval.approve')
            ->middleware('can:master-karyawan-approval');
        Route::post('karyawan-approval/{approval}/reject', [\App\Http\Controllers\KaryawanApprovalController::class, 'reject'])
            ->name('karyawan.approval.reject')
            ->middleware('can:master-karyawan-approval');

        // Print all karyawan (print-friendly)
        Route::get('karyawan/print', [KaryawanController::class, 'print'])
            ->name('karyawan.print')
            ->middleware('can:master-karyawan-print');

        // Print multiple forms based on filters
        Route::get('karyawan/print-forms', [KaryawanController::class, 'printForms'])
            ->name('karyawan.print.forms')
            ->middleware('can:master-karyawan-print');

        // Print empty form
        Route::get('karyawan/print-empty', [KaryawanController::class, 'printEmpty'])
            ->name('karyawan.print.empty')
            ->middleware('can:master-karyawan-print');

        // Print single karyawan (form layout)
        Route::get('karyawan/{karyawan}/print', [KaryawanController::class, 'printSingle'])
            ->name('karyawan.print.single')
            ->middleware('can:master-karyawan-print');

        // Download single karyawan PDF
        Route::get('karyawan/{karyawan}/download-pdf', [KaryawanController::class, 'downloadPdf'])
            ->name('karyawan.download-pdf')
            ->middleware('can:master-karyawan-print');

        // Import karyawan from CSV (simple uploader)
        Route::get('karyawan/import', [KaryawanController::class, 'importForm'])
            ->name('karyawan.import')
            ->middleware(['auth', 'can:master-karyawan-create']);

        Route::post('karyawan/import-dpp', [KaryawanController::class, 'importDpp'])
            ->name('karyawan.import-dpp')
            ->middleware(['auth', 'can:master-karyawan-update']);
        Route::post('karyawan/update-bpjs-text', [KaryawanController::class, 'updateBpjsText'])
            ->name('karyawan.update-bpjs-text')
            ->middleware(['auth', 'can:master-karyawan-update']);
        Route::post('karyawan/import-supervisor', [KaryawanController::class, 'importSupervisor'])
            ->name('karyawan.import-supervisor')
            ->middleware(['auth', 'can:master-karyawan-update']);
        Route::post('karyawan/import-group', [KaryawanController::class, 'importGroup'])
            ->name('karyawan.import-group')
            ->middleware(['auth', 'can:master-karyawan-update']);

        Route::post('karyawan/import', [KaryawanController::class, 'importStore'])
            ->name('karyawan.import.store')
            ->middleware(['auth', 'can:master-karyawan-create']);

        // Import Update Karyawan from CSV/Excel
        Route::get('karyawan/import-update', [KaryawanController::class, 'importUpdateForm'])
            ->name('karyawan.import-update')
            ->middleware(['auth', 'can:master-karyawan-update']);

        Route::post('karyawan/import-dpp', [KaryawanController::class, 'importDpp'])
            ->name('karyawan.import-dpp')
            ->middleware(['auth', 'can:master-karyawan-update']);
        Route::get('karyawan/import-update/template', [KaryawanController::class, 'downloadUpdateTemplate'])
            ->name('karyawan.import-update.template')
            ->middleware(['auth', 'can:master-karyawan-update']);

        Route::post('karyawan/import-update', [KaryawanController::class, 'importUpdateStore'])
            ->name('karyawan.import-update.store')
            ->middleware(['auth', 'can:master-karyawan-update']);

        // Export/download CSV of all karyawan
        Route::get('karyawan/export', [KaryawanController::class, 'export'])
            ->name('karyawan.export')
            ->middleware('can:master-karyawan-export');

        // Export Excel-formatted CSV to prevent scientific notation
        Route::get('karyawan/export-excel', [KaryawanController::class, 'exportExcel'])
            ->name('karyawan.export-excel')
            ->middleware('can:master-karyawan-export');

        Route::get('karyawan/export-simple', [KaryawanController::class, 'exportSimple'])
            ->name('karyawan.export-simple')
            ->middleware('can:master-karyawan-export');

        // Export untuk Excel Indonesia (comma delimiter dengan quotes untuk mengatasi koma dalam data)
        Route::get('karyawan/export-excel-indonesia', [KaryawanController::class, 'exportExcelIndonesia'])
            ->name('karyawan.export-excel-indonesia')
            ->middleware('can:master-karyawan-export');

        // Export Empty Form Data (Form Karyawan Kosong)
        Route::get('karyawan/export-empty', [KaryawanController::class, 'exportEmpty'])
            ->name('karyawan.export-empty')
            ->middleware('can:master-karyawan-export');

        // Export Single Data Karyawan
        Route::get('karyawan/{karyawan}/export-single', [KaryawanController::class, 'exportSingle'])
            ->name('karyawan.export-single')
            ->middleware('can:master-karyawan-export');

        // Download CSV template for import (no special permission needed)
        Route::get('karyawan/template', [KaryawanController::class, 'downloadTemplate'])
            ->name('karyawan.template');

        // Download Excel template for import (no special permission needed)
        Route::get('karyawan/excel-template', [KaryawanController::class, 'downloadExcelTemplate'])
            ->name('karyawan.excel-template');

        // Download simple Excel template for import (headers only, no special permission needed)
        Route::get('karyawan/simple-excel-template', [KaryawanController::class, 'downloadSimpleExcelTemplate'])
            ->name('karyawan.simple-excel-template');

        // Download DPP template
        Route::get('karyawan/dpp-template', [KaryawanController::class, 'downloadDppTemplate'])
            ->name('karyawan.dpp-template');
        Route::get('karyawan/dpp-data', [KaryawanController::class, 'exportDppData'])
            ->name('karyawan.dpp-data')->middleware('can:master-karyawan-update');
        Route::get('karyawan/supervisor-template', [KaryawanController::class, 'downloadSupervisorTemplate'])
            ->name('karyawan.supervisor-template');
        Route::get('karyawan/group-template', [KaryawanController::class, 'downloadGroupTemplate'])
            ->name('karyawan.group-template');

        // Crew checklist for ABK employees
        Route::get('karyawan/{karyawan}/crew-checklist', [KaryawanController::class, 'crewChecklist'])
            ->name('karyawan.crew-checklist')
            ->middleware('can:master-karyawan-view');

        // NEW: Simplified crew checklist page
        Route::get('karyawan/{karyawan}/crew-checklist-new', [KaryawanController::class, 'crewChecklistNew'])
            ->name('karyawan.crew-checklist-new')
            ->middleware('can:master-karyawan-view');

        Route::post('karyawan/{karyawan}/crew-checklist', [KaryawanController::class, 'updateCrewChecklist'])
            ->name('karyawan.crew-checklist.update')
            ->middleware('can:master-karyawan-update');

        Route::get('karyawan/{karyawan}/crew-checklist/print', [KaryawanController::class, 'printCrewChecklist'])
            ->name('karyawan.crew-checklist.print')
            ->middleware('can:master-karyawan-view');

        // Individual routes for karyawan with specific permissions (except index which is defined outside master group)
        Route::get('karyawan/create', [KaryawanController::class, 'create'])
            ->name('karyawan.create')
            ->middleware('can:master-karyawan-create');
        Route::post('karyawan', [KaryawanController::class, 'store'])
            ->name('karyawan.store')
            ->middleware('can:master-karyawan-create');
        Route::get('karyawan/get-next-nik', [KaryawanController::class, 'getNextNik'])
            ->name('karyawan.get-next-nik')
            ->middleware('can:master-karyawan-create');
        Route::get('karyawan/{karyawan}', [KaryawanController::class, 'show'])
            ->name('karyawan.show')
            ->middleware('can:master-karyawan-view');
        Route::post('karyawan/{karyawan}/print-asset-tanda-terima', [KaryawanController::class, 'printAssetTandaTerima'])
            ->name('karyawan.asset-tanda-terima.print')
            ->middleware('can:master-karyawan-view');
        Route::post('karyawan/{karyawan}/apd', [KaryawanController::class, 'storeApd'])
            ->name('karyawan.apd.store')
            ->middleware('can:master-karyawan-update');
        Route::get('karyawan/{karyawan}/edit', [KaryawanController::class, 'edit'])
            ->name('karyawan.edit')
            ->middleware('can:master-karyawan-update');
        Route::put('karyawan/{karyawan}', [KaryawanController::class, 'update'])
            ->name('karyawan.update')
            ->middleware('can:master-karyawan-update');
        Route::patch('karyawan/{karyawan}/update-catatan-pekerjaan', [KaryawanController::class, 'updateCatatanPekerjaan'])
            ->name('karyawan.update-catatan-pekerjaan')
            ->middleware('can:master-karyawan-update');
        Route::delete('karyawan/{karyawan}', [KaryawanController::class, 'destroy'])
            ->name('karyawan.destroy')
            ->middleware('can:master-karyawan-delete');

        // Saldo Cuti Routes
        Route::post('saldo-cuti', [\App\Http\Controllers\SaldoCutiController::class, 'store'])->name('saldo-cuti.store')->middleware('can:master-karyawan-update');
        Route::put('saldo-cuti/{saldoCuti}', [\App\Http\Controllers\SaldoCutiController::class, 'update'])->name('saldo-cuti.update')->middleware('can:master-karyawan-update');
        Route::delete('saldo-cuti/{saldoCuti}', [\App\Http\Controllers\SaldoCutiController::class, 'destroy'])->name('saldo-cuti.destroy')->middleware('can:master-karyawan-update');

        // Master kontainer routes (with master prefix) - granular permissions
        Route::get('kontainer', [KontainerController::class, 'index'])
            ->name('kontainer.index')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/create', [KontainerController::class, 'create'])
            ->name('kontainer.create')
            ->middleware('can:master-kontainer-create');
        Route::get('kontainer/stock-pergudang', [\App\Http\Controllers\StockKontainerPergudangController::class, 'index'])
            ->name('kontainer.stock-pergudang')
            ->middleware('can:master-kontainer-view');
        Route::post('kontainer/stock-pergudang/sync', [\App\Http\Controllers\StockKontainerPergudangController::class, 'syncManual'])
            ->name('kontainer.stock-pergudang.sync')
            ->middleware('can:master-kontainer-update');
        Route::get('kontainer/stock-pergudang/export-all', [\App\Http\Controllers\StockKontainerPergudangController::class, 'exportLaporan'])
            ->name('kontainer.stock-pergudang.export-all')
            ->middleware('can:master-kontainer-view');
        Route::post('kontainer/stock-pergudang/export-bulan', [\App\Http\Controllers\StockKontainerPergudangController::class, 'exportLaporanBulan'])
            ->name('kontainer.stock-pergudang.export-bulan')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/stock-pergudang/{id}', [\App\Http\Controllers\StockKontainerPergudangController::class, 'show'])
            ->name('kontainer.stock-pergudang.show')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/stock-pergudang/{id}/report-in-out', [\App\Http\Controllers\StockKontainerPergudangController::class, 'reportInOut'])
            ->name('kontainer.stock-pergudang.report-in-out')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/stock-pergudang/{id}/export', [\App\Http\Controllers\StockKontainerPergudangController::class, 'exportDetail'])
            ->name('kontainer.stock-pergudang.export')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/stock-pergudang-export/download-template', [\App\Http\Controllers\StockKontainerPergudangController::class, 'downloadTemplate'])
            ->name('kontainer.stock-pergudang.template')
            ->middleware('can:master-kontainer-view');
        Route::post('kontainer/stock-pergudang/{id}/upload', [\App\Http\Controllers\StockKontainerPergudangController::class, 'storeUpload'])
            ->name('kontainer.stock-pergudang.upload')
            ->middleware('can:master-kontainer-update');

        // Master kontainer import/export routes (MUST BE BEFORE {kontainer} routes)
        Route::get('kontainer/download-template', [KontainerImportController::class, 'downloadTemplate'])
            ->name('kontainer.download-template');
        Route::get('kontainer/download-template-nomor-gabungan', [KontainerImportController::class, 'downloadTemplateNomorGabungan'])
            ->name('kontainer.download-template-nomor-gabungan');
        Route::get('kontainer/download-template-gudang', [KontainerImportController::class, 'downloadTemplateGudang'])
            ->name('kontainer.download-template-gudang')
            ->middleware('only.kiky');
        Route::get('kontainer/download-template-tanggal-sewa', [KontainerImportController::class, 'downloadTemplateTanggalSewa'])
            ->name('kontainer.download-template-tanggal-sewa')
            ->middleware('only.kiky');
        Route::get('kontainer/export', [KontainerImportController::class, 'export'])
            ->name('kontainer.export')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/export-excel', [KontainerImportController::class, 'exportExcel'])
            ->name('kontainer.export-excel')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/export-tanpa-tanggal-sewa', [KontainerImportController::class, 'exportKontainerTanpaTanggalSewa'])
            ->name('kontainer.export-tanpa-tanggal-sewa')
            ->middleware(['can:master-kontainer-view', 'only.kiky']);
        Route::get('kontainer/export-tidak-tersedia', [KontainerImportController::class, 'exportKontainerTidakTersedia'])
            ->name('kontainer.export-tidak-tersedia')
            ->middleware(['can:master-kontainer-view', 'only.kiky']);
        Route::post('kontainer/import', [KontainerImportController::class, 'import'])
            ->name('kontainer.import')
            ->middleware(['can:master-kontainer-create', 'only.kiky']);
        Route::post('kontainer/import-master-unit', [KontainerImportController::class, 'importMasterUnit'])
            ->name('kontainer.import-master-unit')
            ->middleware('can:master-kontainer-create');
        Route::post('kontainer/import-nomor-gabungan', [KontainerImportController::class, 'importNomorGabungan'])
            ->name('kontainer.import-nomor-gabungan')
            ->middleware(['can:master-kontainer-create', 'only.kiky']);
        Route::post('kontainer/update-gudang', [KontainerImportController::class, 'updateGudang'])
            ->name('kontainer.update-gudang')
            ->middleware(['can:master-kontainer-update', 'only.kiky']);
        Route::post('kontainer/import-tanggal-sewa', [KontainerImportController::class, 'importTanggalSewa'])
            ->name('kontainer.import-tanggal-sewa')
            ->middleware('can:master-kontainer-update');

        Route::post('kontainer', [KontainerController::class, 'store'])
            ->name('kontainer.store')
            ->middleware('can:master-kontainer-create');
        Route::get('kontainer/{kontainer}', [KontainerController::class, 'show'])
            ->name('kontainer.show')
            ->middleware('can:master-kontainer-view');
        Route::get('kontainer/{kontainer}/edit', [KontainerController::class, 'edit'])
            ->name('kontainer.edit')
            ->middleware('can:master-kontainer-update');
        Route::put('kontainer/{kontainer}', [KontainerController::class, 'update'])
            ->name('kontainer.update')
            ->middleware('can:master-kontainer-update');
        Route::delete('kontainer/{kontainer}', [KontainerController::class, 'destroy'])
            ->name('kontainer.destroy')
            ->middleware('can:master-kontainer-delete');

        // Master tujuan routes - CONVERTED TO RESOURCE (7 routes → 1 line) with permissions
        // Import/Export routes (must be BEFORE resource routes)
        Route::get('tujuan/template', [App\Http\Controllers\MasterTujuanImportController::class, 'downloadTemplate'])
            ->name('tujuan.template');
        Route::post('tujuan/import', [App\Http\Controllers\MasterTujuanImportController::class, 'import'])
            ->name('tujuan.import')
            ->middleware('can:master-tujuan-create');

        Route::resource('tujuan', TujuanController::class)->middleware([
            'index' => 'can:master-tujuan-view',
            'show' => 'can:master-tujuan-view',
        ]);

        // Buruh management routes
        Route::get('buruh/export', [BuruhController::class, 'export'])
            ->name('buruh.export')
            ->middleware('can:master-buruh-view');
        Route::get('buruh/template', [BuruhController::class, 'downloadTemplate'])
            ->name('buruh.template')
            ->middleware('can:master-buruh-view');
        Route::post('buruh/import', [BuruhController::class, 'import'])
            ->name('buruh.import')
            ->middleware('can:master-buruh-create');

        Route::resource('buruh', BuruhController::class)->middleware([
            'index' => 'can:master-buruh-view',
            'show' => 'can:master-buruh-view',
            'create' => 'can:master-buruh-create',
            'store' => 'can:master-buruh-create',
            'edit' => 'can:master-buruh-update',
            'update' => 'can:master-buruh-update',
            'destroy' => 'can:master-buruh-delete',
        ]);

        Route::get('item-kwitansi/template', [MasterItemKwitansiController::class, 'downloadTemplate'])
            ->name('item-kwitansi.template')
            ->middleware('can:master-item-kwitansi-view');
        Route::post('item-kwitansi/import', [MasterItemKwitansiController::class, 'import'])
            ->name('item-kwitansi.import')
            ->middleware('can:master-item-kwitansi-create');

        Route::resource('item-kwitansi', MasterItemKwitansiController::class)->middleware([
            'index' => 'can:master-item-kwitansi-view',
            'show' => 'can:master-item-kwitansi-view',
            'create' => 'can:master-item-kwitansi-create',
            'store' => 'can:master-item-kwitansi-create',
            'edit' => 'can:master-item-kwitansi-update',
            'update' => 'can:master-item-kwitansi-update',
            'destroy' => 'can:master-item-kwitansi-delete',
        ]);

        // Report Biaya Buruh
        Route::get('reports/buruh', [ReportBuruhController::class, 'index'])
            ->name('reports.buruh.index')
            ->middleware('can:master-buruh-view');

        // Master kegiatan routes (with master prefix) - granular permissions
        Route::get('kegiatan', [MasterKegiatanController::class, 'index'])
            ->name('kegiatan.index')
            ->middleware('can:master-kegiatan-view');
        Route::get('kegiatan/create', [MasterKegiatanController::class, 'create'])
            ->name('kegiatan.create')
            ->middleware('can:master-kegiatan-create');
        Route::post('kegiatan', [MasterKegiatanController::class, 'store'])
            ->name('kegiatan.store')
            ->middleware('can:master-kegiatan-create');
        Route::get('kegiatan/{kegiatan}', [MasterKegiatanController::class, 'show'])
            ->name('kegiatan.show')
            ->middleware('can:master-kegiatan-view');
        Route::get('kegiatan/{kegiatan}/edit', [MasterKegiatanController::class, 'edit'])
            ->name('kegiatan.edit')
            ->middleware('can:master-kegiatan-update');
        Route::put('kegiatan/{kegiatan}', [MasterKegiatanController::class, 'update'])
            ->name('kegiatan.update')
            ->middleware('can:master-kegiatan-update');
        Route::delete('kegiatan/{kegiatan}', [MasterKegiatanController::class, 'destroy'])
            ->name('kegiatan.destroy')
            ->middleware('can:master-kegiatan-delete');
        // CSV import/export helpers for Master Kegiatan
        Route::get('kegiatan/template/csv', [MasterKegiatanController::class, 'downloadTemplate'])
            ->name('kegiatan.template')
            ->middleware('can:master-kegiatan-view');

        Route::post('kegiatan/import/csv', [MasterKegiatanController::class, 'importCsv'])
            ->name('kegiatan.import')
            ->middleware('can:master-kegiatan-view');

        Route::get('kegiatan/export/csv', [MasterKegiatanController::class, 'exportCsv'])
            ->name('kegiatan.export')
            ->middleware('can:master-kegiatan-view');

        // Master tujuan kegiatan utama routes
        Route::get('tujuan-kegiatan-utama', [TujuanKegiatanUtamaController::class, 'index'])
            ->name('tujuan-kegiatan-utama.index')
            ->middleware('can:master-tujuan-kirim-view');
        Route::get('tujuan-kegiatan-utama/create', [TujuanKegiatanUtamaController::class, 'create'])
            ->name('tujuan-kegiatan-utama.create')
            ->middleware('can:master-tujuan-kirim-create');

        // Export/Print routes for Master Tujuan Kegiatan Utama (HARUS SEBELUM RESOURCE ROUTES)
        Route::get('tujuan-kegiatan-utama/export', [TujuanKegiatanUtamaController::class, 'export'])
            ->name('tujuan-kegiatan-utama.export')
            ->middleware('can:master-tujuan-kirim-view');
        Route::get('tujuan-kegiatan-utama/export-excel', [TujuanKegiatanUtamaController::class, 'exportExcel'])
            ->name('tujuan-kegiatan-utama.export-excel')
            ->middleware('can:master-tujuan-kirim-view');
        Route::get('tujuan-kegiatan-utama/print', [TujuanKegiatanUtamaController::class, 'print'])
            ->name('tujuan-kegiatan-utama.print')
            ->middleware('can:master-tujuan-kirim-view');

        // Template dan Import routes for Master Tujuan Kegiatan Utama (HARUS SEBELUM RESOURCE ROUTES)
        Route::get('tujuan-kegiatan-utama/download-template', [TujuanKegiatanUtamaController::class, 'downloadTemplate'])
            ->name('tujuan-kegiatan-utama.download-template')
            ->middleware('can:master-tujuan-kirim-view');
        Route::get('tujuan-kegiatan-utama/import-form', [TujuanKegiatanUtamaController::class, 'showImportForm'])
            ->name('tujuan-kegiatan-utama.import-form')
            ->middleware('can:master-tujuan-kirim-create');
        Route::post('tujuan-kegiatan-utama/import', [TujuanKegiatanUtamaController::class, 'import'])
            ->name('tujuan-kegiatan-utama.import')
            ->middleware('can:master-tujuan-kirim-create');
        Route::post('tujuan-kegiatan-utama/sync-ongkos', [TujuanKegiatanUtamaController::class, 'syncOngkos'])
            ->name('tujuan-kegiatan-utama.sync-ongkos')
            ->middleware('can:master-tujuan-kirim-update');

        // Resource routes (HARUS SETELAH ROUTES SPESIFIK)
        Route::post('tujuan-kegiatan-utama', [TujuanKegiatanUtamaController::class, 'store'])
            ->name('tujuan-kegiatan-utama.store')
            ->middleware('can:master-tujuan-kirim-create');
        Route::get('tujuan-kegiatan-utama/{tujuan_kegiatan_utama}', [TujuanKegiatanUtamaController::class, 'show'])
            ->name('tujuan-kegiatan-utama.show')
            ->middleware('can:master-tujuan-kirim-view');
        Route::get('tujuan-kegiatan-utama/{tujuan_kegiatan_utama}/edit', [TujuanKegiatanUtamaController::class, 'edit'])
            ->name('tujuan-kegiatan-utama.edit')
            ->middleware('can:master-tujuan-kirim-update');
        Route::put('tujuan-kegiatan-utama/{tujuan_kegiatan_utama}', [TujuanKegiatanUtamaController::class, 'update'])
            ->name('tujuan-kegiatan-utama.update')
            ->middleware('can:master-tujuan-kirim-update');
        Route::delete('tujuan-kegiatan-utama/{tujuan_kegiatan_utama}', [TujuanKegiatanUtamaController::class, 'destroy'])
            ->name('tujuan-kegiatan-utama.destroy')
            ->middleware('can:master-tujuan-kirim-delete');

        // Master permission routes (with master prefix) - granular permissions
        Route::get('permission', [PermissionController::class, 'index'])
            ->name('permission.index')
            ->middleware('can:master-permission-view');
        Route::get('permission/create', [PermissionController::class, 'create'])
            ->name('permission.create')
            ->middleware('can:master-permission-create');
        Route::post('permission', [PermissionController::class, 'store'])
            ->name('permission.store')
            ->middleware('can:master-permission-create');
        Route::get('permission/{permission}', [PermissionController::class, 'show'])
            ->name('permission.show')
            ->middleware('can:master-permission-view');
        Route::get('permission/{permission}/edit', [PermissionController::class, 'edit'])
            ->name('permission.edit')
            ->middleware('can:master-permission-update');
        Route::put('permission/{permission}', [PermissionController::class, 'update'])
            ->name('permission.update')
            ->middleware('can:master-permission-update');
        Route::delete('permission/{permission}', [PermissionController::class, 'destroy'])
            ->name('permission.destroy')
            ->middleware('can:master-permission-delete');

        // Additional permission routes
        Route::post('permission/sync', [PermissionController::class, 'sync'])
            ->name('permission.sync')
            ->middleware('can:master-permission-view');

        Route::post('permission/bulk-delete', [PermissionController::class, 'bulkDelete'])
            ->name('permission.bulk-delete')
            ->middleware('can:master-permission-view');

        Route::post('permission/{permission}/assign-users', [PermissionController::class, 'assignUsers'])
            ->name('permission.assign-users')
            ->middleware('can:master-permission-view');

        Route::get('permission/{permission}/users', [PermissionController::class, 'getUsers'])
            ->name('permission.users')
            ->middleware('can:master-permission-view');

        Route::get('armada', [\App\Http\Controllers\MasterArmadaController::class, 'index'])
            ->name('armada.index')
            ->middleware('can:master-mobil-view');
        Route::patch('armada/{armada}/km', [\App\Http\Controllers\MasterArmadaController::class, 'updateKm'])
            ->name('armada.update-km')
            ->middleware('can:master-mobil-update');

        // Master mobil routes - CONVERTED TO RESOURCE (7 routes → 1 line) with permissions
        // Specific routes MUST come before resource routes to avoid conflicts
        Route::get('mobil/get-next-kode', [MobilController::class, 'getNextKode'])
            ->name('mobil.get-next-kode')
            ->middleware('can:master-mobil-create');
        Route::get('mobil/template', [App\Http\Controllers\MasterMobilImportController::class, 'downloadTemplate'])
            ->name('mobil.template')
            ->middleware('can:master-mobil-view');
        Route::post('mobil/import', [App\Http\Controllers\MasterMobilImportController::class, 'import'])
            ->name('mobil.import')
            ->middleware('can:master-mobil-create');
        Route::get('mobil/export', [App\Http\Controllers\MasterMobilImportController::class, 'export'])
            ->name('mobil.export')
            ->middleware('can:master-mobil-view');
        Route::get('mobil/template-asuransi', [MobilController::class, 'downloadTemplateAsuransi'])
            ->name('mobil.template-asuransi')
            ->middleware('can:master-mobil-view');
        Route::post('mobil/import-asuransi', [MobilController::class, 'importAsuransi'])
            ->name('mobil.import-asuransi')
            ->middleware('can:master-mobil-update');

        // Resource route with individual middleware per action
        Route::resource('mobil', MobilController::class)
            ->middleware('can:master-mobil-create')
            ->only(['create', 'store']);
        Route::resource('mobil', MobilController::class)
            ->middleware('can:master-mobil-view')
            ->only(['index', 'show']);
        Route::resource('mobil', MobilController::class)
            ->middleware('can:master-mobil-update')
            ->only(['edit', 'update']);
        Route::resource('mobil', MobilController::class)
            ->middleware('can:master-mobil-delete')
            ->only(['destroy']);

        // Master chasis batam routes
        Route::resource('chasis-batam', MasterChasisBatamController::class)
            ->middleware('can:master-chasis-batam-create')
            ->only(['create', 'store']);
        Route::resource('chasis-batam', MasterChasisBatamController::class)
            ->middleware('can:master-chasis-batam-view')
            ->only(['index', 'show']);
        Route::resource('chasis-batam', MasterChasisBatamController::class)
            ->middleware('can:master-chasis-batam-update')
            ->only(['edit', 'update']);
        Route::resource('chasis-batam', MasterChasisBatamController::class)
            ->middleware('can:master-chasis-batam-delete')
            ->only(['destroy']);

        // Ongkos Truck routes
        Route::get('ongkos-truck', [\App\Http\Controllers\OngkosTruckController::class, 'index'])
            ->name('ongkos-truck.index')
            ->middleware('can:ongkos-truck-view');
        Route::get('ongkos-truck/show-data', [\App\Http\Controllers\OngkosTruckController::class, 'showData'])
            ->name('ongkos-truck.show-data')
            ->middleware('can:ongkos-truck-view');
        Route::get('ongkos-truck/export-excel', [\App\Http\Controllers\OngkosTruckController::class, 'exportExcel'])
            ->name('ongkos-truck.export-excel')
            ->middleware('can:ongkos-truck-view');
        Route::get('ongkos-truck/{id}', [\App\Http\Controllers\OngkosTruckController::class, 'show'])
            ->name('ongkos-truck.show')
            ->middleware('can:ongkos-truck-view');
        Route::get('ongkos-truck/{id}/edit', [\App\Http\Controllers\OngkosTruckController::class, 'edit'])
            ->name('ongkos-truck.edit')
            ->middleware('can:ongkos-truck-update');
        Route::put('ongkos-truck/{id}', [\App\Http\Controllers\OngkosTruckController::class, 'update'])
            ->name('ongkos-truck.update')
            ->middleware('can:ongkos-truck-update');
        Route::delete('ongkos-truck/{id}', [\App\Http\Controllers\OngkosTruckController::class, 'destroy'])
            ->name('ongkos-truck.destroy')
            ->middleware('can:ongkos-truck-delete');

        // Master pricelist sewa kontainer routes (with master prefix) - granular permissions
        Route::get('pricelist-sewa-kontainer', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'index'])
            ->name('master.pricelist-sewa-kontainer.index')
            ->middleware('can:master-pricelist-sewa-kontainer-view');
        Route::get('pricelist-sewa-kontainer/create', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'create'])
            ->name('master.pricelist-sewa-kontainer.create')
            ->middleware('can:master-pricelist-sewa-kontainer-create');
        Route::post('pricelist-sewa-kontainer', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'store'])
            ->name('master.pricelist-sewa-kontainer.store')
            ->middleware('can:master-pricelist-sewa-kontainer-create');

        // Import/Export routes for pricelist sewa kontainer (must come before parameterized routes)
        Route::get('pricelist-sewa-kontainer/export-template', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'exportTemplate'])
            ->name('master.pricelist-sewa-kontainer.export-template')
            ->middleware('can:master-pricelist-sewa-kontainer-view');
        Route::post('pricelist-sewa-kontainer/import', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'import'])
            ->name('master.pricelist-sewa-kontainer.import')
            ->middleware('can:master-pricelist-sewa-kontainer-create');

        // Parameterized routes (must come after specific routes)
        Route::get('pricelist-sewa-kontainer/{pricelist_sewa_kontainer}', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'show'])
            ->name('master.pricelist-sewa-kontainer.show')
            ->middleware('can:master-pricelist-sewa-kontainer-view');
        Route::get('pricelist-sewa-kontainer/{pricelist_sewa_kontainer}/edit', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'edit'])
            ->name('master.pricelist-sewa-kontainer.edit')
            ->middleware('can:master-pricelist-sewa-kontainer-update');
        Route::put('pricelist-sewa-kontainer/{pricelist_sewa_kontainer}', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'update'])
            ->name('master.pricelist-sewa-kontainer.update')
            ->middleware('can:master-pricelist-sewa-kontainer-update');
        Route::delete('pricelist-sewa-kontainer/{pricelist_sewa_kontainer}', [\App\Http\Controllers\MasterPricelistSewaKontainerController::class, 'destroy'])
            ->name('master.pricelist-sewa-kontainer.destroy')
            ->middleware('can:master-pricelist-sewa-kontainer-delete');

        // Master pricelist cat routes - CONVERTED TO RESOURCE (7 routes → 1 line) with permissions
        // Import/Export routes (must be BEFORE resource routes)
        Route::get('pricelist-cat/template', [App\Http\Controllers\MasterPricelistCatImportController::class, 'downloadTemplate'])
            ->name('pricelist-cat.template');
        Route::post('pricelist-cat/import', [App\Http\Controllers\MasterPricelistCatImportController::class, 'import'])
            ->name('pricelist-cat.import')
            ->middleware('can:master-pricelist-cat-create');

        // Pricelist CAT Management - Separate routes to avoid middleware conflicts
        Route::get('pricelist-cat', [PricelistCatController::class, 'index'])
            ->name('pricelist-cat.index')
            ->middleware('can:master-pricelist-cat-view');

        Route::get('pricelist-cat/create', [PricelistCatController::class, 'create'])
            ->name('pricelist-cat.create')
            ->middleware('can:master-pricelist-cat-create');

        Route::post('pricelist-cat', [PricelistCatController::class, 'store'])
            ->name('pricelist-cat.store')
            ->middleware('can:master-pricelist-cat-create');

        Route::get('pricelist-cat/{pricelistCat}', [PricelistCatController::class, 'show'])
            ->name('pricelist-cat.show')
            ->middleware('can:master-pricelist-cat-view');

        Route::get('pricelist-cat/{pricelistCat}/edit', [PricelistCatController::class, 'edit'])
            ->name('pricelist-cat.edit')
            ->middleware('can:master-pricelist-cat-update');

        Route::put('pricelist-cat/{pricelistCat}', [PricelistCatController::class, 'update'])
            ->name('pricelist-cat.update')
            ->middleware('can:master-pricelist-cat-update');

        Route::patch('pricelist-cat/{pricelistCat}', [PricelistCatController::class, 'update'])
            ->name('pricelist-cat.update')
            ->middleware('can:master-pricelist-cat-update');

        Route::delete('pricelist-cat/{pricelistCat}', [PricelistCatController::class, 'destroy'])
            ->name('pricelist-cat.destroy')
            ->middleware('can:master-pricelist-cat-delete');

        // Pricelist Rit Import/Export routes
        Route::get('pricelist-rit/template', [App\Http\Controllers\MasterPricelistRitImportController::class, 'downloadTemplate'])
            ->name('pricelist-rit.template');
        Route::post('pricelist-rit/import', [App\Http\Controllers\MasterPricelistRitImportController::class, 'import'])
            ->name('pricelist-rit.import')
            ->middleware('can:master-pricelist-rit-create');

        // Pricelist Rit Management - Separate routes to avoid middleware conflicts
        Route::get('pricelist-rit', [\App\Http\Controllers\PricelistRitController::class, 'index'])
            ->name('pricelist-rit.index')
            ->middleware('can:master-pricelist-rit-view');

        Route::get('pricelist-rit/create', [\App\Http\Controllers\PricelistRitController::class, 'create'])
            ->name('pricelist-rit.create')
            ->middleware('can:master-pricelist-rit-create');

        Route::post('pricelist-rit', [\App\Http\Controllers\PricelistRitController::class, 'store'])
            ->name('pricelist-rit.store')
            ->middleware('can:master-pricelist-rit-create');

        Route::get('pricelist-rit/{pricelistRit}', [\App\Http\Controllers\PricelistRitController::class, 'show'])
            ->name('pricelist-rit.show')
            ->middleware('can:master-pricelist-rit-view');

        Route::get('pricelist-rit/{pricelistRit}/edit', [\App\Http\Controllers\PricelistRitController::class, 'edit'])
            ->name('pricelist-rit.edit')
            ->middleware('can:master-pricelist-rit-update');

        Route::put('pricelist-rit/{pricelistRit}', [\App\Http\Controllers\PricelistRitController::class, 'update'])
            ->name('pricelist-rit.update')
            ->middleware('can:master-pricelist-rit-update');

        Route::patch('pricelist-rit/{pricelistRit}', [\App\Http\Controllers\PricelistRitController::class, 'update'])
            ->name('pricelist-rit.update')
            ->middleware('can:master-pricelist-rit-update');

        Route::delete('pricelist-rit/{pricelistRit}', [\App\Http\Controllers\PricelistRitController::class, 'destroy'])
            ->name('pricelist-rit.destroy')
            ->middleware('can:master-pricelist-rit-delete');

        // Master Pricelist Vendor Supir routes
        Route::resource('pricelist-vendor-supir', \App\Http\Controllers\MasterPricelistVendorSupirController::class)
            ->middleware('can:master-pricelist-vendor-supir-create')
            ->only(['create', 'store']);
        Route::resource('pricelist-vendor-supir', \App\Http\Controllers\MasterPricelistVendorSupirController::class)
            ->middleware('can:master-pricelist-vendor-supir-view')
            ->only(['index', 'show']);
        Route::resource('pricelist-vendor-supir', \App\Http\Controllers\MasterPricelistVendorSupirController::class)
            ->middleware('can:master-pricelist-vendor-supir-update')
            ->only(['edit', 'update']);
        Route::resource('pricelist-vendor-supir', \App\Http\Controllers\MasterPricelistVendorSupirController::class)
            ->middleware('can:master-pricelist-vendor-supir-delete')
            ->only(['destroy']);

        // Master Pricelist Labuh Tambat
        Route::get('master-pricelist-labuh-tambat/export-template', [\App\Http\Controllers\MasterPricelistLabuhTambatController::class, 'exportTemplate'])
            ->name('master-pricelist-labuh-tambat.export-template')
            ->middleware('can:master-pricelist-labuh-tambat-view');
        Route::post('master-pricelist-labuh-tambat/import', [\App\Http\Controllers\MasterPricelistLabuhTambatController::class, 'import'])
            ->name('master-pricelist-labuh-tambat.import')
            ->middleware('can:master-pricelist-labuh-tambat-create');
        Route::resource('master-pricelist-labuh-tambat', \App\Http\Controllers\MasterPricelistLabuhTambatController::class)
            ->middleware('can:master-pricelist-labuh-tambat-create')
            ->only(['create', 'store']);
        Route::resource('master-pricelist-labuh-tambat', \App\Http\Controllers\MasterPricelistLabuhTambatController::class)
            ->middleware('can:master-pricelist-labuh-tambat-view')
            ->only(['index', 'show']);
        Route::resource('master-pricelist-labuh-tambat', \App\Http\Controllers\MasterPricelistLabuhTambatController::class)
            ->middleware('can:master-pricelist-labuh-tambat-update')
            ->only(['edit', 'update']);
        Route::resource('master-pricelist-labuh-tambat', \App\Http\Controllers\MasterPricelistLabuhTambatController::class)
            ->middleware('can:master-pricelist-labuh-tambat-delete')
            ->only(['destroy']);

        // Master Pricelist Freight - route didefinisikan di luar group ini (lihat bawah) agar nama route tidak dapat prefix 'master.'

        // Pricelist Buruh Import/Export routes (must be BEFORE resource routes)
        Route::get('pricelist-buruh/export', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'export'])
            ->name('pricelist-buruh.export')
            ->middleware('can:master-pricelist-buruh-view');

        Route::get('pricelist-buruh/template', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'downloadTemplate'])
            ->name('pricelist-buruh.template');

        Route::post('pricelist-buruh/import', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'import'])
            ->name('pricelist-buruh.import')
            ->middleware('can:master-pricelist-buruh-create');

        // Pricelist Buruh Management - Separate routes to avoid middleware conflicts
        Route::get('pricelist-buruh', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'index'])
            ->name('pricelist-buruh.index')
            ->middleware('can:master-pricelist-buruh-view');

        Route::get('pricelist-buruh/create', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'create'])
            ->name('pricelist-buruh.create')
            ->middleware('can:master-pricelist-buruh-create');

        Route::post('pricelist-buruh', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'store'])
            ->name('pricelist-buruh.store')
            ->middleware('can:master-pricelist-buruh-create');

        Route::get('pricelist-buruh/{pricelistBuruh}', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'show'])
            ->name('pricelist-buruh.show')
            ->middleware('can:master-pricelist-buruh-view');

        Route::get('pricelist-buruh/{pricelistBuruh}/edit', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'edit'])
            ->name('pricelist-buruh.edit')
            ->middleware('can:master-pricelist-buruh-update');

        Route::put('pricelist-buruh/{pricelistBuruh}', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'update'])
            ->name('pricelist-buruh.update')
            ->middleware('can:master-pricelist-buruh-update');

        Route::patch('pricelist-buruh/{pricelistBuruh}', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'update'])
            ->name('pricelist-buruh.update')
            ->middleware('can:master-pricelist-buruh-update');

        Route::delete('pricelist-buruh/{pricelistBuruh}', [\App\Http\Controllers\Master\PricelistBuruhController::class, 'destroy'])
            ->name('pricelist-buruh.destroy')
            ->middleware('can:master-pricelist-buruh-delete');

        // Pricelist Buruh Bongkar Management
        Route::get('pricelist-buruh-bongkar', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'index'])
            ->name('pricelist-buruh-bongkar.index')
            ->middleware('can:master-pricelist-buruh-bongkar-view');

        Route::get('pricelist-buruh-bongkar/create', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'create'])
            ->name('pricelist-buruh-bongkar.create')
            ->middleware('can:master-pricelist-buruh-bongkar-create');

        Route::post('pricelist-buruh-bongkar', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'store'])
            ->name('pricelist-buruh-bongkar.store')
            ->middleware('can:master-pricelist-buruh-bongkar-create');

        Route::get('pricelist-buruh-bongkar/{pricelistBuruhBongkar}', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'show'])
            ->name('pricelist-buruh-bongkar.show')
            ->middleware('can:master-pricelist-buruh-bongkar-view');

        Route::get('pricelist-buruh-bongkar/{pricelistBuruhBongkar}/edit', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'edit'])
            ->name('pricelist-buruh-bongkar.edit')
            ->middleware('can:master-pricelist-buruh-bongkar-update');

        Route::put('pricelist-buruh-bongkar/{pricelistBuruhBongkar}', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'update'])
            ->name('pricelist-buruh-bongkar.update')
            ->middleware('can:master-pricelist-buruh-bongkar-update');

        Route::patch('pricelist-buruh-bongkar/{pricelistBuruhBongkar}', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'update'])
            ->name('pricelist-buruh-bongkar.update')
            ->middleware('can:master-pricelist-buruh-bongkar-update');

        Route::delete('pricelist-buruh-bongkar/{pricelistBuruhBongkar}', [\App\Http\Controllers\Master\PricelistBuruhBongkarController::class, 'destroy'])
            ->name('pricelist-buruh-bongkar.destroy')
            ->middleware('can:master-pricelist-buruh-bongkar-delete');

        // Pricelist TKBM Routes
        Route::get('pricelist-tkbm', [\App\Http\Controllers\PricelistTkbmController::class, 'index'])->name('pricelist-tkbm.index');
        Route::get('pricelist-tkbm/create', [\App\Http\Controllers\PricelistTkbmController::class, 'create'])->name('pricelist-tkbm.create');
        Route::post('pricelist-tkbm', [\App\Http\Controllers\PricelistTkbmController::class, 'store'])->name('pricelist-tkbm.store');
        Route::get('pricelist-tkbm/{id}/edit', [\App\Http\Controllers\PricelistTkbmController::class, 'edit'])->name('pricelist-tkbm.edit');
        Route::put('pricelist-tkbm/{id}', [\App\Http\Controllers\PricelistTkbmController::class, 'update'])->name('pricelist-tkbm.update');
        Route::delete('pricelist-tkbm/{id}', [\App\Http\Controllers\PricelistTkbmController::class, 'destroy'])->name('pricelist-tkbm.destroy');

        // Pricelist OPP/OPT Routes
        Route::get('pricelist-opp-opt', [\App\Http\Controllers\PricelistOppOptController::class, 'index'])
            ->name('pricelist-opp-opt.index')
            ->middleware('can:master-pricelist-opp-opt-view');
        Route::get('pricelist-opp-opt/create', [\App\Http\Controllers\PricelistOppOptController::class, 'create'])
            ->name('pricelist-opp-opt.create')
            ->middleware('can:master-pricelist-opp-opt-create');
        Route::post('pricelist-opp-opt', [\App\Http\Controllers\PricelistOppOptController::class, 'store'])
            ->name('pricelist-opp-opt.store')
            ->middleware('can:master-pricelist-opp-opt-create');
        Route::get('pricelist-opp-opt/{id}/edit', [\App\Http\Controllers\PricelistOppOptController::class, 'edit'])
            ->name('pricelist-opp-opt.edit')
            ->middleware('can:master-pricelist-opp-opt-update');
        Route::put('pricelist-opp-opt/{id}', [\App\Http\Controllers\PricelistOppOptController::class, 'update'])
            ->name('pricelist-opp-opt.update')
            ->middleware('can:master-pricelist-opp-opt-update');
        Route::delete('pricelist-opp-opt/{id}', [\App\Http\Controllers\PricelistOppOptController::class, 'destroy'])
            ->name('pricelist-opp-opt.destroy')
            ->middleware('can:master-pricelist-opp-opt-delete');

        // Pricelist THC Routes
        Route::get('pricelist-thc', [\App\Http\Controllers\PricelistThcController::class, 'index'])
            ->name('pricelist-thc.index')
            ->middleware('can:master-pricelist-thc-view');
        Route::get('pricelist-thc/export', [\App\Http\Controllers\PricelistThcController::class, 'export'])
            ->name('pricelist-thc.export')
            ->middleware('can:master-pricelist-thc-view');
        Route::get('pricelist-thc/create', [\App\Http\Controllers\PricelistThcController::class, 'create'])
            ->name('pricelist-thc.create')
            ->middleware('can:master-pricelist-thc-create');
        Route::post('pricelist-thc', [\App\Http\Controllers\PricelistThcController::class, 'store'])
            ->name('pricelist-thc.store')
            ->middleware('can:master-pricelist-thc-create');
        Route::get('pricelist-thc/{id}/edit', [\App\Http\Controllers\PricelistThcController::class, 'edit'])
            ->name('pricelist-thc.edit')
            ->middleware('can:master-pricelist-thc-update');
        Route::put('pricelist-thc/{id}', [\App\Http\Controllers\PricelistThcController::class, 'update'])
            ->name('pricelist-thc.update')
            ->middleware('can:master-pricelist-thc-update');
        Route::delete('pricelist-thc/{id}', [\App\Http\Controllers\PricelistThcController::class, 'destroy'])
            ->name('pricelist-thc.destroy')
            ->middleware('can:master-pricelist-thc-delete');

        // Pricelist Meratus Routes
        Route::get('pricelist-meratus', [\App\Http\Controllers\PricelistMeratusController::class, 'index'])
            ->name('pricelist-meratus.index')
            ->middleware('can:master-pricelist-meratus-view');
        Route::get('pricelist-meratus/create', [\App\Http\Controllers\PricelistMeratusController::class, 'create'])
            ->name('pricelist-meratus.create')
            ->middleware('can:master-pricelist-meratus-create');
        Route::post('pricelist-meratus', [\App\Http\Controllers\PricelistMeratusController::class, 'store'])
            ->name('pricelist-meratus.store')
            ->middleware('can:master-pricelist-meratus-create');
        Route::get('pricelist-meratus/{id}/edit', [\App\Http\Controllers\PricelistMeratusController::class, 'edit'])
            ->name('pricelist-meratus.edit')
            ->middleware('can:master-pricelist-meratus-update');
        Route::put('pricelist-meratus/{id}', [\App\Http\Controllers\PricelistMeratusController::class, 'update'])
            ->name('pricelist-meratus.update')
            ->middleware('can:master-pricelist-meratus-update');
        Route::delete('pricelist-meratus/{id}', [\App\Http\Controllers\PricelistMeratusController::class, 'destroy'])
            ->name('pricelist-meratus.destroy')
            ->middleware('can:master-pricelist-meratus-delete');

        // Pricelist Tanto Routes
        Route::get('pricelist-tanto', [\App\Http\Controllers\PricelistTantoController::class, 'index'])
            ->name('pricelist-tanto.index')
            ->middleware('can:master-pricelist-tanto-view');
        Route::get('pricelist-tanto/create', [\App\Http\Controllers\PricelistTantoController::class, 'create'])
            ->name('pricelist-tanto.create')
            ->middleware('can:master-pricelist-tanto-create');
        Route::post('pricelist-tanto', [\App\Http\Controllers\PricelistTantoController::class, 'store'])
            ->name('pricelist-tanto.store')
            ->middleware('can:master-pricelist-tanto-create');
        Route::get('pricelist-tanto/{id}/edit', [\App\Http\Controllers\PricelistTantoController::class, 'edit'])
            ->name('pricelist-tanto.edit')
            ->middleware('can:master-pricelist-tanto-update');
        Route::put('pricelist-tanto/{id}', [\App\Http\Controllers\PricelistTantoController::class, 'update'])
            ->name('pricelist-tanto.update')
            ->middleware('can:master-pricelist-tanto-update');
        Route::delete('pricelist-tanto/{id}', [\App\Http\Controllers\PricelistTantoController::class, 'destroy'])
            ->name('pricelist-tanto.destroy')
            ->middleware('can:master-pricelist-tanto-delete');

        // Pricelist Temas
        Route::get('pricelist-temas', [\App\Http\Controllers\PricelistTemasController::class, 'index'])
            ->name('pricelist-temas.index')
            ->middleware('can:master-pricelist-temas-view');
        Route::get('pricelist-temas/create', [\App\Http\Controllers\PricelistTemasController::class, 'create'])
            ->name('pricelist-temas.create')
            ->middleware('can:master-pricelist-temas-create');
        Route::post('pricelist-temas', [\App\Http\Controllers\PricelistTemasController::class, 'store'])
            ->name('pricelist-temas.store')
            ->middleware('can:master-pricelist-temas-create');
        Route::get('pricelist-temas/{id}/edit', [\App\Http\Controllers\PricelistTemasController::class, 'edit'])
            ->name('pricelist-temas.edit')
            ->middleware('can:master-pricelist-temas-update');
        Route::put('pricelist-temas/{id}', [\App\Http\Controllers\PricelistTemasController::class, 'update'])
            ->name('pricelist-temas.update')
            ->middleware('can:master-pricelist-temas-update');
        Route::delete('pricelist-temas/{id}', [\App\Http\Controllers\PricelistTemasController::class, 'destroy'])
            ->name('pricelist-temas.destroy')
            ->middleware('can:master-pricelist-temas-delete');

        // Master Pricelist LOLO
        Route::get('pricelist-lolo', [\App\Http\Controllers\MasterPricelistLoloController::class, 'index'])
            ->name('pricelist-lolo.index')
            ->middleware('can:master-pricelist-lolo-view');
        Route::get('pricelist-lolo/create', [\App\Http\Controllers\MasterPricelistLoloController::class, 'create'])
            ->name('pricelist-lolo.create')
            ->middleware('can:master-pricelist-lolo-create');
        Route::post('pricelist-lolo', [\App\Http\Controllers\MasterPricelistLoloController::class, 'store'])
            ->name('pricelist-lolo.store')
            ->middleware('can:master-pricelist-lolo-create');
        Route::get('pricelist-lolo/{pricelistLolo}/edit', [\App\Http\Controllers\MasterPricelistLoloController::class, 'edit'])
            ->name('pricelist-lolo.edit')
            ->middleware('can:master-pricelist-lolo-update');
        Route::put('pricelist-lolo/{pricelistLolo}', [\App\Http\Controllers\MasterPricelistLoloController::class, 'update'])
            ->name('pricelist-lolo.update')
            ->middleware('can:master-pricelist-lolo-update');
        Route::delete('pricelist-lolo/{pricelistLolo}', [\App\Http\Controllers\MasterPricelistLoloController::class, 'destroy'])
            ->name('pricelist-lolo.destroy')
            ->middleware('can:master-pricelist-lolo-delete');

        // Master Pricelist Langsir Batam
        Route::resource('pricelist-langsir-batam', \App\Http\Controllers\MasterPricelistLangsirBatamController::class)
            ->except('show')
            ->parameters(['pricelist-langsir-batam' => 'pricelistLangsirBatam'])
            ->middlewareFor('index', 'can:master-pricelist-langsir-batam-view')
            ->middlewareFor(['create', 'store'], 'can:master-pricelist-langsir-batam-create')
            ->middlewareFor(['edit', 'update'], 'can:master-pricelist-langsir-batam-update')
            ->middlewareFor('destroy', 'can:master-pricelist-langsir-batam-delete');

        // Master Pricelist LOLO Batam
        Route::get('pricelist-lolo-batam', [\App\Http\Controllers\MasterPricelistLoloBatamController::class, 'index'])
            ->name('pricelist-lolo-batam.index')
            ->middleware('can:master-pricelist-lolo-batam-view');
        Route::get('pricelist-lolo-batam/create', [\App\Http\Controllers\MasterPricelistLoloBatamController::class, 'create'])
            ->name('pricelist-lolo-batam.create')
            ->middleware('can:master-pricelist-lolo-batam-create');
        Route::post('pricelist-lolo-batam', [\App\Http\Controllers\MasterPricelistLoloBatamController::class, 'store'])
            ->name('pricelist-lolo-batam.store')
            ->middleware('can:master-pricelist-lolo-batam-create');
        Route::get('pricelist-lolo-batam/{pricelistLoloBatam}/edit', [\App\Http\Controllers\MasterPricelistLoloBatamController::class, 'edit'])
            ->name('pricelist-lolo-batam.edit')
            ->middleware('can:master-pricelist-lolo-batam-update');
        Route::put('pricelist-lolo-batam/{pricelistLoloBatam}', [\App\Http\Controllers\MasterPricelistLoloBatamController::class, 'update'])
            ->name('pricelist-lolo-batam.update')
            ->middleware('can:master-pricelist-lolo-batam-update');
        Route::delete('pricelist-lolo-batam/{pricelistLoloBatam}', [\App\Http\Controllers\MasterPricelistLoloBatamController::class, 'destroy'])
            ->name('pricelist-lolo-batam.destroy')
            ->middleware('can:master-pricelist-lolo-batam-delete');

        // Master pricelist biaya dokumen routes - granular permissions
        Route::get('pricelist-biaya-dokumen', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'index'])
            ->name('pricelist-biaya-dokumen.index')
            ->middleware('can:master-pricelist-biaya-dokumen-view');

        Route::get('pricelist-biaya-dokumen/create', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'create'])
            ->name('pricelist-biaya-dokumen.create')
            ->middleware('can:master-pricelist-biaya-dokumen-create');

        Route::post('pricelist-biaya-dokumen', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'store'])
            ->name('pricelist-biaya-dokumen.store')
            ->middleware('can:master-pricelist-biaya-dokumen-create');

        Route::get('pricelist-biaya-dokumen/{pricelistBiayaDokumen}', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'show'])
            ->name('pricelist-biaya-dokumen.show')
            ->middleware('can:master-pricelist-biaya-dokumen-view');

        Route::get('pricelist-biaya-dokumen/{pricelistBiayaDokumen}/edit', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'edit'])
            ->name('pricelist-biaya-dokumen.edit')
            ->middleware('can:master-pricelist-biaya-dokumen-edit');

        Route::put('pricelist-biaya-dokumen/{pricelistBiayaDokumen}', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'update'])
            ->name('pricelist-biaya-dokumen.update')
            ->middleware('can:master-pricelist-biaya-dokumen-edit');

        Route::patch('pricelist-biaya-dokumen/{pricelistBiayaDokumen}', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'update'])
            ->name('pricelist-biaya-dokumen.update')
            ->middleware('can:master-pricelist-biaya-dokumen-edit');

        Route::delete('pricelist-biaya-dokumen/{pricelistBiayaDokumen}', [\App\Http\Controllers\PricelistBiayaDokumenController::class, 'destroy'])
            ->name('pricelist-biaya-dokumen.destroy')
            ->middleware('can:master-pricelist-biaya-dokumen-delete');

        // Master pricelist gate in routes - granular permissions
        // Import/Export routes (must be BEFORE resource routes)
        Route::get('pricelist-gate-in/import', [\App\Http\Controllers\PricelistGateInController::class, 'import'])
            ->name('pricelist-gate-in.import')
            ->middleware('can:master-pricelist-gate-in-create');
        Route::post('pricelist-gate-in/import/process', [\App\Http\Controllers\PricelistGateInController::class, 'importProcess'])
            ->name('pricelist-gate-in.import.process')
            ->middleware('can:master-pricelist-gate-in-create');
        Route::get('pricelist-gate-in/download-template', [\App\Http\Controllers\PricelistGateInController::class, 'downloadTemplate'])
            ->name('pricelist-gate-in.download-template')
            ->middleware('can:master-pricelist-gate-in-view');

        // Pricelist Gate In Management - Separate routes to avoid middleware conflicts
        Route::get('pricelist-gate-in', [\App\Http\Controllers\PricelistGateInController::class, 'index'])
            ->name('pricelist-gate-in.index')
            ->middleware('can:master-pricelist-gate-in-view');

        Route::get('pricelist-gate-in/create', [\App\Http\Controllers\PricelistGateInController::class, 'create'])
            ->name('pricelist-gate-in.create')
            ->middleware('can:master-pricelist-gate-in-create');

        Route::post('pricelist-gate-in', [\App\Http\Controllers\PricelistGateInController::class, 'store'])
            ->name('pricelist-gate-in.store')
            ->middleware('can:master-pricelist-gate-in-create');

        Route::get('pricelist-gate-in/{pricelistGateIn}', [\App\Http\Controllers\PricelistGateInController::class, 'show'])
            ->name('pricelist-gate-in.show')
            ->middleware('can:master-pricelist-gate-in-view');

        Route::get('pricelist-gate-in/{pricelistGateIn}/edit', [\App\Http\Controllers\PricelistGateInController::class, 'edit'])
            ->name('pricelist-gate-in.edit')
            ->middleware('can:master-pricelist-gate-in-update');

        Route::put('pricelist-gate-in/{pricelistGateIn}', [\App\Http\Controllers\PricelistGateInController::class, 'update'])
            ->name('pricelist-gate-in.update')
            ->middleware('can:master-pricelist-gate-in-update');

        Route::patch('pricelist-gate-in/{pricelistGateIn}', [\App\Http\Controllers\PricelistGateInController::class, 'update'])
            ->name('pricelist-gate-in.update')
            ->middleware('can:master-pricelist-gate-in-update');

        Route::delete('pricelist-gate-in/{pricelistGateIn}', [\App\Http\Controllers\PricelistGateInController::class, 'destroy'])
            ->name('pricelist-gate-in.destroy')
            ->middleware('can:master-pricelist-gate-in-delete');

        // Pricelist OB Management - Separate routes to avoid middleware conflicts
        Route::get('pricelist-ob', [MasterPricelistObController::class, 'index'])
            ->name('pricelist-ob.index')
            ->middleware('can:master-pricelist-ob-view');

        Route::get('pricelist-ob/create', [MasterPricelistObController::class, 'create'])
            ->name('pricelist-ob.create')
            ->middleware('can:master-pricelist-ob-create');

        Route::post('pricelist-ob', [MasterPricelistObController::class, 'store'])
            ->name('pricelist-ob.store')
            ->middleware('can:master-pricelist-ob-create');

        // Import/Export routes for pricelist OB (must come before parameterized routes)
        Route::get('pricelist-ob/export-template', [MasterPricelistObController::class, 'exportTemplate'])
            ->name('pricelist-ob.export-template')
            ->middleware('can:master-pricelist-ob-view');
        Route::post('pricelist-ob/import', [MasterPricelistObController::class, 'import'])
            ->name('pricelist-ob.import')
            ->middleware('can:master-pricelist-ob-create');

        Route::get('pricelist-ob/{pricelistOb}', [MasterPricelistObController::class, 'show'])
            ->name('pricelist-ob.show')
            ->middleware('can:master-pricelist-ob-view');

        Route::get('pricelist-ob/{pricelistOb}/edit', [MasterPricelistObController::class, 'edit'])
            ->name('pricelist-ob.edit')
            ->middleware('can:master-pricelist-ob-update');

        Route::put('pricelist-ob/{pricelistOb}', [MasterPricelistObController::class, 'update'])
            ->name('pricelist-ob.update')
            ->middleware('can:master-pricelist-ob-update');

        Route::patch('pricelist-ob/{pricelistOb}', [MasterPricelistObController::class, 'update'])
            ->name('pricelist-ob.update')
            ->middleware('can:master-pricelist-ob-update');

        Route::delete('pricelist-ob/{pricelistOb}', [MasterPricelistObController::class, 'destroy'])
            ->name('pricelist-ob.destroy')
            ->middleware('can:master-pricelist-ob-delete');

        // Pricelist OB Antar Gudang
        Route::get('pricelist-ob-antar-gudang', [MasterPricelistObAntarGudangController::class, 'index'])
            ->name('pricelist-ob-antar-gudang.index')
            ->middleware('can:master-pricelist-ob-antar-gudang-view');
        Route::get('pricelist-ob-antar-gudang/create', [MasterPricelistObAntarGudangController::class, 'create'])
            ->name('pricelist-ob-antar-gudang.create')
            ->middleware('can:master-pricelist-ob-antar-gudang-create');
        Route::post('pricelist-ob-antar-gudang', [MasterPricelistObAntarGudangController::class, 'store'])
            ->name('pricelist-ob-antar-gudang.store')
            ->middleware('can:master-pricelist-ob-antar-gudang-create');
        Route::get('pricelist-ob-antar-gudang/{pricelistObAntarGudang}/edit', [MasterPricelistObAntarGudangController::class, 'edit'])
            ->name('pricelist-ob-antar-gudang.edit')
            ->middleware('can:master-pricelist-ob-antar-gudang-update');
        Route::put('pricelist-ob-antar-gudang/{pricelistObAntarGudang}', [MasterPricelistObAntarGudangController::class, 'update'])
            ->name('pricelist-ob-antar-gudang.update')
            ->middleware('can:master-pricelist-ob-antar-gudang-update');
        Route::delete('pricelist-ob-antar-gudang/{pricelistObAntarGudang}', [MasterPricelistObAntarGudangController::class, 'destroy'])
            ->name('pricelist-ob-antar-gudang.destroy')
            ->middleware('can:master-pricelist-ob-antar-gudang-delete');

        // Pricelist Air Tawar Management - Separate routes to avoid middleware conflicts
        Route::get('pricelist-air-tawar', [MasterPricelistAirTawarController::class, 'index'])
            ->name('pricelist-air-tawar.index')
            ->middleware('can:master-pricelist-air-tawar-view');

        Route::get('pricelist-air-tawar/create', [MasterPricelistAirTawarController::class, 'create'])
            ->name('pricelist-air-tawar.create')
            ->middleware('can:master-pricelist-air-tawar-create');

        Route::post('pricelist-air-tawar', [MasterPricelistAirTawarController::class, 'store'])
            ->name('pricelist-air-tawar.store')
            ->middleware('can:master-pricelist-air-tawar-create');

        // Import/Export routes for pricelist air tawar (must come before parameterized routes)
        Route::get('pricelist-air-tawar/export-template', [MasterPricelistAirTawarController::class, 'exportTemplate'])
            ->name('pricelist-air-tawar.export-template')
            ->middleware('can:master-pricelist-air-tawar-view');
        Route::post('pricelist-air-tawar/import', [MasterPricelistAirTawarController::class, 'import'])
            ->name('pricelist-air-tawar.import')
            ->middleware('can:master-pricelist-air-tawar-create');

        Route::get('pricelist-air-tawar/{pricelistAirTawar}', [MasterPricelistAirTawarController::class, 'show'])
            ->name('pricelist-air-tawar.show')
            ->middleware('can:master-pricelist-air-tawar-view');

        Route::get('pricelist-air-tawar/{pricelistAirTawar}/edit', [MasterPricelistAirTawarController::class, 'edit'])
            ->name('pricelist-air-tawar.edit')
            ->middleware('can:master-pricelist-air-tawar-update');

        Route::put('pricelist-air-tawar/{pricelistAirTawar}', [MasterPricelistAirTawarController::class, 'update'])
            ->name('pricelist-air-tawar.update')
            ->middleware('can:master-pricelist-air-tawar-update');

        Route::patch('pricelist-air-tawar/{pricelistAirTawar}', [MasterPricelistAirTawarController::class, 'update'])
            ->name('pricelist-air-tawar.update')
            ->middleware('can:master-pricelist-air-tawar-update');

        Route::delete('pricelist-air-tawar/{pricelistAirTawar}', [MasterPricelistAirTawarController::class, 'destroy'])
            ->name('pricelist-air-tawar.destroy')
            ->middleware('can:master-pricelist-air-tawar-delete');

        // Pricelist Kanisir Ban Management
        Route::get('pricelist-kanisir-ban', [MasterPricelistKanisirBanController::class, 'index'])
            ->name('pricelist-kanisir-ban.index')
            ->middleware('can:master-pricelist-kanisir-ban-view');

        Route::get('pricelist-kanisir-ban/create', [MasterPricelistKanisirBanController::class, 'create'])
            ->name('pricelist-kanisir-ban.create')
            ->middleware('can:master-pricelist-kanisir-ban-create');

        Route::post('pricelist-kanisir-ban', [MasterPricelistKanisirBanController::class, 'store'])
            ->name('pricelist-kanisir-ban.store')
            ->middleware('can:master-pricelist-kanisir-ban-create');

        Route::get('pricelist-kanisir-ban/{id}/edit', [MasterPricelistKanisirBanController::class, 'edit'])
            ->name('pricelist-kanisir-ban.edit')
            ->middleware('can:master-pricelist-kanisir-ban-update');

        Route::put('pricelist-kanisir-ban/{id}', [MasterPricelistKanisirBanController::class, 'update'])
            ->name('pricelist-kanisir-ban.update')
            ->middleware('can:master-pricelist-kanisir-ban-update');

        Route::delete('pricelist-kanisir-ban/{id}', [MasterPricelistKanisirBanController::class, 'destroy'])
            ->name('pricelist-kanisir-ban.destroy')
            ->middleware('can:master-pricelist-kanisir-ban-delete');

        // Download template for divisi import
        Route::get('divisi/download-template', [DivisiController::class, 'downloadTemplate'])
            ->name('divisi.download-template')
            ->middleware('can:master-divisi-view');

        // Download template for pajak import
        Route::get('pajak/download-template', [PajakController::class, 'downloadTemplate'])
            ->name('pajak.download-template')
            ->middleware(['auth', 'can:master-pajak-view']);

        // Download template for bank import
        Route::get('bank/download-template', [MasterBankController::class, 'downloadTemplate'])
            ->name('bank.download-template')
            ->middleware('can:master-bank-view');

        // Download template for coa import
        Route::get('coa/download-template', [\App\Http\Controllers\MasterCoaController::class, 'downloadTemplate'])
            ->name('coa.download-template')
            ->middleware('can:master-coa-view');

        // ═══════════════════════════════════════════════════════════════════════
        // 🏭 MASTER PELAYANAN PELABUHAN MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════
        Route::get('master-pelayanan-pelabuhan', [MasterPelayananPelabuhanController::class, 'index'])
            ->name('master-pelayanan-pelabuhan.index')
            ->middleware('can:master-pelayanan-pelabuhan-view');

        Route::get('master-pelayanan-pelabuhan/create', [MasterPelayananPelabuhanController::class, 'create'])
            ->name('master-pelayanan-pelabuhan.create')
            ->middleware('can:master-pelayanan-pelabuhan-create');

        Route::post('master-pelayanan-pelabuhan', [MasterPelayananPelabuhanController::class, 'store'])
            ->name('master-pelayanan-pelabuhan.store')
            ->middleware('can:master-pelayanan-pelabuhan-create');

        Route::get('master-pelayanan-pelabuhan/{masterPelayananPelabuhan}/edit', [MasterPelayananPelabuhanController::class, 'edit'])
            ->name('master-pelayanan-pelabuhan.edit')
            ->middleware('can:master-pelayanan-pelabuhan-edit');

        Route::put('master-pelayanan-pelabuhan/{masterPelayananPelabuhan}', [MasterPelayananPelabuhanController::class, 'update'])
            ->name('master-pelayanan-pelabuhan.update')
            ->middleware('can:master-pelayanan-pelabuhan-edit');

        Route::delete('master-pelayanan-pelabuhan/{masterPelayananPelabuhan}', [MasterPelayananPelabuhanController::class, 'destroy'])
            ->name('master-pelayanan-pelabuhan.destroy')
            ->middleware('can:master-pelayanan-pelabuhan-delete');

    });

    // ⚡ Master Bank Routes - Clean implementation without middleware duplication
    Route::middleware([
        'auth',
        \App\Http\Middleware\EnsureKaryawanPresent::class,
        \App\Http\Middleware\EnsureUserApproved::class,
        \App\Http\Middleware\EnsureCrewChecklistComplete::class,
    ])->group(function () {
        // Bank resource routes with exact names expected by views
        Route::get('master/bank', [MasterBankController::class, 'index'])
            ->name('master-bank-index')
            ->middleware('can:master-bank-view');
        Route::get('master/bank/create', [MasterBankController::class, 'create'])
            ->name('master-bank-create')
            ->middleware('can:master-bank-create');
        Route::post('master/bank', [MasterBankController::class, 'store'])
            ->name('master-bank-store')
            ->middleware('can:master-bank-create');
        Route::get('master/bank/{bank}', [MasterBankController::class, 'show'])
            ->name('master-bank-show')
            ->middleware('can:master-bank-view');
        Route::get('master/bank/{bank}/edit', [MasterBankController::class, 'edit'])
            ->name('master-bank-edit')
            ->middleware('can:master-bank-update');
        Route::put('master/bank/{bank}', [MasterBankController::class, 'update'])
            ->name('master-bank-update')
            ->middleware('can:master-bank-update');
        Route::delete('master/bank/{bank}', [MasterBankController::class, 'destroy'])
            ->name('master-bank-destroy')
            ->middleware('can:master-bank-destroy');
        Route::post('master/bank/import', [MasterBankController::class, 'import'])
            ->name('master-bank-import')
            ->middleware('can:master-bank-create');
    });

    // Master divisi routes with required middleware - HYBRID: Resource + additional routes with permissions
    Route::middleware([
        'auth',
        \App\Http\Middleware\EnsureKaryawanPresent::class,
        \App\Http\Middleware\EnsureUserApproved::class,
        \App\Http\Middleware\EnsureCrewChecklistComplete::class,
    ])->group(function () {
        // Master Divisi Management - Separate routes to avoid middleware conflicts
        Route::get('master/divisi/export', [DivisiController::class, 'export'])
            ->name('master.divisi.export')
            ->middleware('can:master-divisi-export');

        Route::get('master/divisi', [DivisiController::class, 'index'])
            ->name('master.divisi.index')
            ->middleware('can:master-divisi-view');

        Route::get('master/divisi/create', [DivisiController::class, 'create'])
            ->name('master.divisi.create')
            ->middleware('can:master-divisi-create');

        Route::post('master/divisi', [DivisiController::class, 'store'])
            ->name('master.divisi.store')
            ->middleware('can:master-divisi-create');

        Route::get('master/divisi/{divisi}', [DivisiController::class, 'show'])
            ->name('master.divisi.show')
            ->middleware('can:master-divisi-view');

        Route::get('master/divisi/{divisi}/edit', [DivisiController::class, 'edit'])
            ->name('master.divisi.edit')
            ->middleware('can:master-divisi-update');

        Route::put('master/divisi/{divisi}', [DivisiController::class, 'update'])
            ->name('master.divisi.update')
            ->middleware('can:master-divisi-update');

        Route::patch('master/divisi/{divisi}', [DivisiController::class, 'update'])
            ->name('master.divisi.update')
            ->middleware('can:master-divisi-update');

        Route::delete('master/divisi/{divisi}', [DivisiController::class, 'destroy'])
            ->name('master.divisi.destroy')
            ->middleware('can:master-divisi-delete');
        Route::post('master/divisi/import', [DivisiController::class, 'import'])
            ->name('master.divisi.import')
            ->middleware('can:master-divisi-create');

        Route::get('master/departemen', [DepartemenController::class, 'index'])
            ->name('master.departemen.index')->middleware('can:master-divisi-view');
        Route::post('master/departemen', [DepartemenController::class, 'store'])
            ->name('master.departemen.store')->middleware('can:master-divisi-create');
        Route::put('master/departemen/{departemen}', [DepartemenController::class, 'update'])
            ->name('master.departemen.update')->middleware('can:master-divisi-update');
        Route::delete('master/departemen/{departemen}', [DepartemenController::class, 'destroy'])
            ->name('master.departemen.destroy')->middleware('can:master-divisi-delete');

        // Master Mesin Management
        Route::get('master/mesin', [MesinController::class, 'index'])
            ->name('master.mesin.index')
            ->middleware('can:mesin-view');

        Route::get('master/mesin/create', [MesinController::class, 'create'])
            ->name('master.mesin.create')
            ->middleware('can:mesin-create');

        Route::post('master/mesin', [MesinController::class, 'store'])
            ->name('master.mesin.store')
            ->middleware('can:mesin-create');

        Route::get('master/mesin/{mesin}/edit', [MesinController::class, 'edit'])
            ->name('master.mesin.edit')
            ->middleware('can:mesin-update');

        Route::put('master/mesin/{mesin}', [MesinController::class, 'update'])
            ->name('master.mesin.update')
            ->middleware('can:mesin-update');

        Route::delete('master/mesin/{mesin}', [MesinController::class, 'destroy'])
            ->name('master.mesin.destroy')
            ->middleware('can:mesin-delete');

        Route::post('master/mesin/test-connection-raw', [MesinController::class, 'testConnectionRaw'])
            ->name('master.mesin.test-connection-raw')
            ->middleware('can:mesin-create');

        Route::post('master/mesin/{mesin}/test-connection', [MesinController::class, 'testConnection'])
            ->name('master.mesin.test-connection')
            ->middleware('can:mesin-update');

        Route::post('master/mesin/{mesin}/sync-logs', [MesinController::class, 'syncLogs'])
            ->name('master.mesin.sync-logs')
            ->middleware('can:mesin-update');

        Route::post('master/mesin/{mesin}/sync-users', [MesinController::class, 'syncUsers'])
            ->name('master.mesin.sync-users')
            ->middleware('can:mesin-update');

        // Kelola Absensi Management
        Route::get('absensi', [AbsensiController::class, 'index'])
            ->name('absensi.index')
            ->middleware('can:absensi-view');

        Route::post('absensi/import', [AbsensiImportController::class, 'import'])
            ->name('absensi.import')
            ->middleware('can:absensi-view'); // Gunakan permission yang ada

        Route::get('absensi/template-import', [AbsensiImportController::class, 'downloadTemplate'])
            ->name('absensi.template_import')
            ->middleware('can:absensi-view');

        Route::post('absensi/import-excel-koreksi', [AbsensiImportController::class, 'importKoreksi'])
            ->name('absensi.import_excel_koreksi')
            ->middleware('can:absensi-view');

        Route::get('absensi/export-dat', [AbsensiController::class, 'exportDat'])
            ->name('absensi.export_dat')
            ->middleware('can:absensi-view');

        Route::get('absensi/export-machine-users', [AbsensiController::class, 'exportMachineUsers'])
            ->name('absensi.export_machine_users')
            ->middleware('can:absensi-view');

        Route::get('absensi/export-excel', [AbsensiController::class, 'exportExcel'])
            ->name('absensi.export_excel')
            ->middleware('can:absensi-view');

        Route::get('absensi/export-pdf', [AbsensiController::class, 'exportPdf'])
            ->name('absensi.export_pdf')
            ->middleware('can:absensi-view');

        Route::delete('absensi/delete-log', [AbsensiController::class, 'deleteLog'])
            ->name('absensi.delete_log')
            ->middleware('can:absensi-delete');

        Route::delete('absensi/log/{absensi}', [AbsensiController::class, 'destroyLog'])
            ->name('absensi.destroy_log')
            ->middleware('can:absensi-delete');

        Route::post('absensi/store', [AbsensiController::class, 'store'])
            ->name('absensi.store')
            ->middleware('can:absensi-create');

        Route::put('absensi/update', [AbsensiController::class, 'update'])
            ->name('absensi.update')
            ->middleware('can:absensi-edit');

        Route::delete('absensi/destroy-day', [AbsensiController::class, 'destroyDay'])
            ->name('absensi.destroy_day')
            ->middleware('can:absensi-delete');

        Route::get('absensi/get-data', [AbsensiController::class, 'getData'])
            ->name('absensi.get_data')
            ->middleware('can:absensi-view');

        Route::get('absensi/rekap', [AbsensiController::class, 'rekap'])
            ->name('absensi.rekap')
            ->middleware('can:absensi-rekap');

        Route::get('absensi/rekap/export', [AbsensiController::class, 'exportRekap'])
            ->name('absensi.rekap.export')
            ->middleware('can:absensi-rekap');

        Route::get('absensi/laporan-izin/export', [AbsensiController::class, 'exportLaporanIzin'])
            ->name('absensi.laporan-izin.export')
            ->middleware('can:absensi-rekap');

        Route::get('absensi/laporan-terlambat/export', [AbsensiController::class, 'exportTerlambat'])
            ->name('absensi.laporan-terlambat.export')
            ->middleware('can:absensi-rekap');

        Route::get('absensi/{nik}/{tanggal}', [AbsensiController::class, 'show'])
            ->name('absensi.show')
            ->middleware('can:absensi-view');

        Route::post('absensi/izin', [AbsensiController::class, 'storeIzin'])
            ->name('absensi.izin.store')
            ->middleware('can:absensi-rekap');

        Route::delete('absensi/rekap/cuti/{karyawan}/{sumber}/{id}', [AbsensiController::class, 'destroyRekapCuti'])
            ->name('absensi.rekap.cuti.destroy')
            ->whereNumber(['karyawan', 'id'])
            ->where('sumber', 'cuti|izin')
            ->middleware(['can:absensi-rekap', 'can:data-cuti-delete']);

        Route::post('absensi/hari-libur', [AbsensiController::class, 'storeHariLibur'])
            ->name('absensi.hari_libur.store')
            ->middleware('can:absensi-rekap');

        Route::delete('absensi/hari-libur/{id}', [AbsensiController::class, 'destroyHariLibur'])
            ->name('absensi.hari_libur.destroy')
            ->middleware('can:absensi-rekap');
    });

    // Additional Master Data Routes with required middleware
    Route::middleware([
        'auth',
        \App\Http\Middleware\EnsureKaryawanPresent::class,
        \App\Http\Middleware\EnsureUserApproved::class,
        \App\Http\Middleware\EnsureCrewChecklistComplete::class,
    ])->group(function () {

        // Master Pajak Management - Separate routes to avoid middleware conflicts
        Route::get('master/pajak', [PajakController::class, 'index'])
            ->name('master.pajak.index')
            ->middleware('can:master-pajak-view');

        Route::get('master/pajak/create', [PajakController::class, 'create'])
            ->name('master.pajak.create')
            ->middleware('can:master-pajak-create');

        Route::post('master/pajak', [PajakController::class, 'store'])
            ->name('master.pajak.store')
            ->middleware('can:master-pajak-create');

        Route::get('master/pajak/{pajak}', [PajakController::class, 'show'])
            ->name('master.pajak.show')
            ->middleware('can:master-pajak-view');

        Route::get('master/pajak/{pajak}/edit', [PajakController::class, 'edit'])
            ->name('master.pajak.edit')
            ->middleware('can:master-pajak-update');

        Route::put('master/pajak/{pajak}', [PajakController::class, 'update'])
            ->name('master.pajak.update')
            ->middleware('can:master-pajak-update');

        Route::patch('master/pajak/{pajak}', [PajakController::class, 'update'])
            ->name('master.pajak.update')
            ->middleware('can:master-pajak-update');

        Route::delete('master/pajak/{pajak}', [PajakController::class, 'destroy'])
            ->name('master.pajak.destroy')
            ->middleware('can:master-pajak-destroy');
        Route::post('master/pajak/import', [PajakController::class, 'import'])
            ->name('master.pajak.import')
            ->middleware('can:master-pajak-create');

        Route::prefix('master/penerima-bukti-potong-pph')->name('master.penerima-bukti-potong-pph.')->group(function () {
            Route::get('/', [MasterPenerimaBuktiPotongPphController::class, 'index'])->name('index')->middleware('can:master-penerima-bukti-potong-pph-view');
            Route::get('/template', [MasterPenerimaBuktiPotongPphController::class, 'downloadTemplate'])->name('template')->middleware('can:master-penerima-bukti-potong-pph-create');
            Route::post('/import', [MasterPenerimaBuktiPotongPphController::class, 'import'])->name('import')->middleware('can:master-penerima-bukti-potong-pph-create');
            Route::get('/create', [MasterPenerimaBuktiPotongPphController::class, 'create'])->name('create')->middleware('can:master-penerima-bukti-potong-pph-create');
            Route::post('/', [MasterPenerimaBuktiPotongPphController::class, 'store'])->name('store')->middleware('can:master-penerima-bukti-potong-pph-create');
            Route::get('/{penerimaBuktiPotongPph}/edit', [MasterPenerimaBuktiPotongPphController::class, 'edit'])->name('edit')->middleware('can:master-penerima-bukti-potong-pph-update');
            Route::put('/{penerimaBuktiPotongPph}', [MasterPenerimaBuktiPotongPphController::class, 'update'])->name('update')->middleware('can:master-penerima-bukti-potong-pph-update');
            Route::delete('/{penerimaBuktiPotongPph}', [MasterPenerimaBuktiPotongPphController::class, 'destroy'])->name('destroy')->middleware('can:master-penerima-bukti-potong-pph-delete');
        });

        // ═══════════════════════════════════════════════════════════════════════
        // 🏗️ CORE MASTER DATA (SIMPLE RESOURCES) - Alphabetical Order
        // ═══════════════════════════════════════════════════════════════════════

        // 📱 WA Templates & Gateway Management
        Route::get('master/wa-gateway', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewayIndex'])->name('master.wa-gateway.index');
        Route::get('master/wa-gateway/qr-data', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewayQrData'])->name('master.wa-broadcast.gateway-qr-data');
        Route::post('master/wa-gateway/logout', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewayLogout'])->name('master.wa-broadcast.gateway-logout');
        Route::post('master/wa-gateway/reset', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewayReset'])->name('master.wa-broadcast.gateway-reset');
        Route::post('master/wa-gateway/test-send', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewayTestSend'])->name('master.wa-broadcast.gateway-test-send');
        Route::get('master/wa-broadcast/get-voyages', [\App\Http\Controllers\Master\WaBroadcastController::class, 'getVoyages'])->name('master.wa-broadcast.get-voyages');
        Route::get('master/wa-broadcast/get-schedules-by-port', [\App\Http\Controllers\Master\WaBroadcastController::class, 'getSchedulesByPort'])->name('master.wa-broadcast.get-schedules-by-port');
        Route::get('master/wa-broadcast/get-recipients', [\App\Http\Controllers\Master\WaBroadcastController::class, 'getRecipients'])->name('master.wa-broadcast.get-recipients');
        Route::get('master/wa-broadcast/gateway-status', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewayStatus'])->name('master.wa-broadcast.gateway-status');
        Route::post('master/wa-broadcast/gateway-send-single', [\App\Http\Controllers\Master\WaBroadcastController::class, 'gatewaySendSingle'])->name('master.wa-broadcast.gateway-send-single');
        Route::post('master/wa-broadcast/save-phone', [\App\Http\Controllers\Master\WaBroadcastController::class, 'savePhone'])->name('master.wa-broadcast.save-phone');
        Route::get('master/wa-broadcast/get-phone-overrides', [\App\Http\Controllers\Master\WaBroadcastController::class, 'getPhoneOverrides'])->name('master.wa-broadcast.get-phone-overrides');
        Route::resource('master/wa-templates', \App\Http\Controllers\Master\WaTemplateController::class)->names('master.wa-templates');
        Route::resource('master/wa-broadcast', \App\Http\Controllers\Master\WaBroadcastController::class)->names('master.wa-broadcast');

        // 🏢 Shipper Consignee Management with permissions
        Route::get('master/shipper-consignee/export', [\App\Http\Controllers\ShipperConsigneeController::class, 'export'])
            ->name('master.shipper-consignee.export')
            ->middleware('can:master-shipper-consignee-view');
        Route::get('master/shipper-consignee/template', [\App\Http\Controllers\ShipperConsigneeController::class, 'template'])->name('master.shipper-consignee.template');
        Route::post('master/shipper-consignee/import', [\App\Http\Controllers\ShipperConsigneeController::class, 'import'])->name('master.shipper-consignee.import');
        Route::get('master/shipper-consignee/template-contact', [\App\Http\Controllers\ShipperConsigneeController::class, 'templateContact'])->name('master.shipper-consignee.template-contact');
        Route::post('master/shipper-consignee/import-contact', [\App\Http\Controllers\ShipperConsigneeController::class, 'importContact'])->name('master.shipper-consignee.import-contact');
        Route::delete('master/shipper-consignee/bulk-delete', [\App\Http\Controllers\ShipperConsigneeController::class, 'bulkDelete'])
            ->name('master.shipper-consignee.bulk-delete')
            ->middleware('can:master-shipper-consignee-delete');

        Route::resource('master/shipper-consignee', \App\Http\Controllers\ShipperConsigneeController::class)
            ->names('master.shipper-consignee')
            ->middleware([
                'index' => 'can:master-shipper-consignee-view',
                'show' => 'can:master-shipper-consignee-view',
            ]);

        // 🏢 Cabang (Branch) Management with permissions
        Route::resource('master/cabang', CabangController::class)
            ->names('master.cabang')
            ->middleware([
                'index' => 'can:master-cabang-view',
                'show' => 'can:master-cabang-view',
            ]);

        // Master COA routes - HYBRID: Resource + constraints + additional routes with permissions
        Route::resource('master/coa', \App\Http\Controllers\MasterCoaController::class)
            ->names([
                'index' => 'master-coa-index',
                'create' => 'master-coa-create',
                'store' => 'master-coa-store',
                'show' => 'master-coa-show',
                'edit' => 'master-coa-edit',
                'update' => 'master-coa-update',
                'destroy' => 'master-coa-destroy',
            ])
            ->middleware([
                'index' => 'can:master-coa-view',
                'show' => 'can:master-coa-view',
            ])
            ->where(['coa' => '[0-9]+']);
        Route::post('master/coa/import', [\App\Http\Controllers\MasterCoaController::class, 'import'])
            ->name('master-coa-import')
            ->middleware('can:master-coa-create');
        Route::get('master/coa/export', [\App\Http\Controllers\MasterCoaController::class, 'export'])
            ->name('master-coa-export')
            ->middleware('can:master-coa-view');
        Route::get('master/coa/{coa}/ledger', [\App\Http\Controllers\MasterCoaController::class, 'ledger'])
            ->name('master-coa-ledger')
            ->middleware('can:master-coa-view')
            ->where(['coa' => '[0-9]+']);
        Route::get('master/coa/{coa}/ledger/print', [\App\Http\Controllers\MasterCoaController::class, 'ledgerPrint'])
            ->name('master-coa-ledger-print')
            ->middleware('can:master-coa-view')
            ->where(['coa' => '[0-9]+']);

        // Master Pekerjaan Management - Separate routes to avoid middleware conflicts
        Route::get('master/pekerjaan', [PekerjaanController::class, 'index'])
            ->name('master.pekerjaan.index')
            ->middleware('can:master-pekerjaan-view');

        Route::get('master/pekerjaan/create', [PekerjaanController::class, 'create'])
            ->name('master.pekerjaan.create')
            ->middleware('can:master-pekerjaan-create');

        Route::post('master/pekerjaan', [PekerjaanController::class, 'store'])
            ->name('master.pekerjaan.store')
            ->middleware('can:master-pekerjaan-create');

        Route::get('master/pekerjaan/export', [PekerjaanController::class, 'export'])
            ->name('master.pekerjaan.export')
            ->middleware('can:master-pekerjaan-view');

        Route::get('master/pekerjaan/{pekerjaan}', [PekerjaanController::class, 'show'])
            ->name('master.pekerjaan.show')
            ->middleware('can:master-pekerjaan-view');

        Route::get('master/pekerjaan/{pekerjaan}/edit', [PekerjaanController::class, 'edit'])
            ->name('master.pekerjaan.edit')
            ->middleware('can:master-pekerjaan-update');

        Route::put('master/pekerjaan/{pekerjaan}', [PekerjaanController::class, 'update'])
            ->name('master.pekerjaan.update')
            ->middleware('can:master-pekerjaan-update');

        Route::patch('master/pekerjaan/{pekerjaan}', [PekerjaanController::class, 'update'])
            ->name('master.pekerjaan.update')
            ->middleware('can:master-pekerjaan-update');

        Route::delete('master/pekerjaan/{pekerjaan}', [PekerjaanController::class, 'destroy'])
            ->name('master.pekerjaan.destroy')
            ->middleware('can:master-pekerjaan-destroy');
        Route::get('master/pekerjaan/export-template', [PekerjaanController::class, 'exportTemplate'])
            ->name('master.pekerjaan.export-template')
            ->middleware('can:master-pekerjaan-view');
        Route::post('master/pekerjaan/import', [PekerjaanController::class, 'import'])
            ->name('master.pekerjaan.import')
            ->middleware('can:master-pekerjaan-create');

        // 🔧 Master Vendor Bengkel (Workshop Vendor) - HYBRID: Resource + additional routes with permissions
        // Specific routes MUST come before resource routes to avoid conflicts
        Route::get('master/vendor-bengkel/export-template', [VendorBengkelController::class, 'exportTemplate'])
            ->name('master.vendor-bengkel.export-template')
            ->middleware('can:master-vendor-bengkel-view');
        Route::post('master/vendor-bengkel/import', [VendorBengkelController::class, 'import'])
            ->name('master.vendor-bengkel.import')
            ->middleware('can:master-vendor-bengkel-create');

        Route::resource('master/vendor-bengkel', VendorBengkelController::class)
            ->names('master.vendor-bengkel')
            ->middleware([
                'index' => 'can:master-vendor-bengkel-view',
                'show' => 'can:master-vendor-bengkel-view',
                'create' => 'can:master-vendor-bengkel-create',
                'store' => 'can:master-vendor-bengkel-create',
                'edit' => 'can:master-vendor-bengkel-update',
                'update' => 'can:master-vendor-bengkel-update',
                'destroy' => 'can:master-vendor-bengkel-delete',
            ]);

        // 🛡️ Master Vendor Asuransi (Insurance Vendor)
        Route::get('master/vendor-asuransi/export-template', [VendorAsuransiController::class, 'exportTemplate'])
            ->name('master.vendor-asuransi.export-template')
            ->middleware('can:master-vendor-asuransi-view');
        Route::post('master/vendor-asuransi/import', [VendorAsuransiController::class, 'import'])
            ->name('master.vendor-asuransi.import')
            ->middleware('can:master-vendor-asuransi-create');

        Route::resource('master/vendor-asuransi', VendorAsuransiController::class)
            ->names('master.vendor-asuransi')
            ->middleware([
                'index' => 'can:master-vendor-asuransi-view',
                'show' => 'can:master-vendor-asuransi-view',
                'create' => 'can:master-vendor-asuransi-create',
                'store' => 'can:master-vendor-asuransi-create',
                'edit' => 'can:master-vendor-asuransi-update',
                'update' => 'can:master-vendor-asuransi-update',
                'destroy' => 'can:master-vendor-asuransi-delete',
            ]);

        // 🏬 Master Vendor Amprahan
        Route::resource('master/vendor-amprahan', VendorAmprahanController::class)
            ->names('master.vendor-amprahan')
            ->middleware([
                'index' => 'can:master-vendor-amprahan-view',
                'show' => 'can:master-vendor-amprahan-view',
                'create' => 'can:master-vendor-amprahan-create',
                'store' => 'can:master-vendor-amprahan-create',
                'edit' => 'can:master-vendor-amprahan-update',
                'update' => 'can:master-vendor-amprahan-update',
                'destroy' => 'can:master-vendor-amprahan-delete',
            ]);

        Route::get('asuransi-tanda-terima/get-receipt-details/{type}/{id}', [\App\Http\Controllers\AsuransiTandaTerimaController::class, 'getReceiptDetails'])
            ->name('asuransi-tanda-terima.get-receipt-details')
            ->middleware('can:asuransi-tanda-terima-view');

        Route::match(['get', 'post'], 'asuransi-tanda-terima/export', [AsuransiTandaTerimaController::class, 'exportExcel'])
            ->name('asuransi-tanda-terima.export')
            ->middleware('can:asuransi-tanda-terima-view');

        Route::post('asuransi-tanda-terima/export-request', [AsuransiTandaTerimaController::class, 'exportRequest'])
            ->name('asuransi-tanda-terima.export-request')
            ->middleware('can:asuransi-tanda-terima-view');

        Route::resource('asuransi-tanda-terima', AsuransiTandaTerimaController::class)
            ->middleware([
                'index' => 'can:asuransi-tanda-terima-view',
                'show' => 'can:asuransi-tanda-terima-view',
                'create' => 'can:asuransi-tanda-terima-create',
                'store' => 'can:asuransi-tanda-terima-create',
                'edit' => 'can:asuransi-tanda-terima-update',
                'update' => 'can:asuransi-tanda-terima-update',
                'destroy' => 'can:asuransi-tanda-terima-delete',
            ]);

        // 🚐 Master Vendor Supir
        Route::resource('master/vendor-supir', \App\Http\Controllers\VendorSupirController::class)
            ->names('master.vendor-supir')
            ->middleware([
                'index' => 'can:master-vendor-supir-view',
                'show' => 'can:master-vendor-supir-view',
                'create' => 'can:master-vendor-supir-create',
                'store' => 'can:master-vendor-supir-create',
                'edit' => 'can:master-vendor-supir-update',
                'update' => 'can:master-vendor-supir-update',
                'destroy' => 'can:master-vendor-supir-delete',
            ]);

        // 🔢 Kode Nomor (Number Code) Management with permissions
        Route::get('master/kode-nomor/export/excel', [\App\Http\Controllers\KodeNomorController::class, 'export'])
            ->name('master.kode-nomor.export')
            ->middleware('can:master-kode-nomor-view');

        Route::resource('master/kode-nomor', \App\Http\Controllers\KodeNomorController::class)
            ->names('master.kode-nomor')
            ->middleware([
                'index' => 'can:master-kode-nomor-view',
                'show' => 'can:master-kode-nomor-view',
            ]);

        // Stock Kontainer Import/Export routes (must be BEFORE resource routes)
        Route::get('master/stock-kontainer/template', [App\Http\Controllers\StockKontainerImportController::class, 'downloadTemplate'])
            ->name('master.stock-kontainer.template');

        Route::get('master/stock-kontainer/export', [\App\Http\Controllers\StockKontainerController::class, 'export'])
            ->name('master.stock-kontainer.export')
            ->middleware('can:master-stock-kontainer-view');

        Route::post('master/stock-kontainer/import', [App\Http\Controllers\StockKontainerImportController::class, 'import'])
            ->name('master.stock-kontainer.import')
            ->middleware('can:master-stock-kontainer-create');

        // Stock Kontainer Update Gudang routes
        Route::get('master/stock-kontainer/template-gudang', [\App\Http\Controllers\StockKontainerController::class, 'downloadTemplateGudang'])
            ->name('master.stock-kontainer.template-gudang');

        Route::post('master/stock-kontainer/update-gudang', [\App\Http\Controllers\StockKontainerController::class, 'updateGudang'])
            ->name('master.stock-kontainer.update-gudang')
            ->middleware('can:master-stock-kontainer-update');

        // 📊 Stock Kontainer (Container Stock) Management with permissions
        Route::get('master/stock-kontainer', [\App\Http\Controllers\StockKontainerController::class, 'index'])
            ->name('master.stock-kontainer.index')
            ->middleware('can:master-stock-kontainer-view');
        Route::get('master/stock-kontainer/create', [\App\Http\Controllers\StockKontainerController::class, 'create'])
            ->name('master.stock-kontainer.create')
            ->middleware('can:master-stock-kontainer-create');
        Route::post('master/stock-kontainer', [\App\Http\Controllers\StockKontainerController::class, 'store'])
            ->name('master.stock-kontainer.store')
            ->middleware('can:master-stock-kontainer-create');
        Route::get('master/stock-kontainer/{stock_kontainer}', [\App\Http\Controllers\StockKontainerController::class, 'show'])
            ->name('master.stock-kontainer.show')
            ->middleware('can:master-stock-kontainer-view');
        Route::get('master/stock-kontainer/{stock_kontainer}/edit', [\App\Http\Controllers\StockKontainerController::class, 'edit'])
            ->name('master.stock-kontainer.edit')
            ->middleware('can:master-stock-kontainer-update');
        Route::put('master/stock-kontainer/{stock_kontainer}', [\App\Http\Controllers\StockKontainerController::class, 'update'])
            ->name('master.stock-kontainer.update')
            ->middleware('can:master-stock-kontainer-update');
        Route::delete('master/stock-kontainer/{stock_kontainer}', [\App\Http\Controllers\StockKontainerController::class, 'destroy'])
            ->name('master.stock-kontainer.destroy')
            ->middleware('can:master-stock-kontainer-delete');

        // 🚢 Master Kapal - Download Template & Import (must be BEFORE resource routes)
        Route::get('master-kapal/download-template', [\App\Http\Controllers\MasterKapalController::class, 'downloadTemplate'])
            ->name('master-kapal.download-template')
            ->middleware('can:master-kapal.view');

        Route::get('master-kapal/import', [\App\Http\Controllers\MasterKapalController::class, 'importForm'])
            ->name('master-kapal.import-form')
            ->middleware('can:master-kapal.create');

        Route::post('master-kapal/import', [\App\Http\Controllers\MasterKapalController::class, 'import'])
            ->name('master-kapal.import')
            ->middleware('can:master-kapal.create');

        Route::get('master-kapal/export', [\App\Http\Controllers\MasterKapalController::class, 'export'])
            ->name('master-kapal.export')
            ->middleware('can:master-kapal.view');

        Route::post('master-kapal/{master_kapal}/print-spkbm', [\App\Http\Controllers\MasterKapalController::class, 'printSpkbm'])
            ->name('master-kapal.print-spkbm')
            ->middleware('can:master-kapal.view');

        Route::get('master-kapal/{master_kapal}/voyages', [\App\Http\Controllers\MasterKapalController::class, 'getVoyages'])
            ->name('master-kapal.voyages');

        // 🚢 Master Kapal (Ship Master) Management with permissions
        Route::resource('master-kapal', \App\Http\Controllers\MasterKapalController::class)
            ->names('master-kapal')
            ->middleware([
                'index' => 'can:master-kapal.view',
                'show' => 'can:master-kapal.view',
                'create' => 'can:master-kapal.create',
                'store' => 'can:master-kapal.create',
                'edit' => 'can:master-kapal.edit',
                'update' => 'can:master-kapal.edit',
                'destroy' => 'can:master-kapal.delete',
            ]);

        Route::resource('master-dokumen-kapal-alexindo', \App\Http\Controllers\MasterDokumenKapalAlexindoController::class);
        Route::get('dashboard-dokumen-kapal-alexindo', [\App\Http\Controllers\DokumenKapalAlexindoDashboardController::class, 'index'])
            ->name('dashboard-dokumen-kapal-alexindo');

        // 💰 Biaya Kapal (Ship Costs) Management with permissions
        Route::get('biaya-kapal/get-next-invoice-number', [\App\Http\Controllers\BiayaKapalController::class, 'getNextInvoiceNumber'])
            ->name('biaya-kapal.get-next-invoice-number')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/pelindo-jumlah', [\App\Http\Controllers\BiayaKapalController::class, 'getPelindoJumlah'])
            ->name('biaya-kapal.pelindo-jumlah')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/pelindo-penumpukan', [\App\Http\Controllers\BiayaKapalController::class, 'getPelindoPenumpukan'])
            ->name('biaya-kapal.pelindo-penumpukan')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/pelindo-rc', [\App\Http\Controllers\BiayaKapalController::class, 'getPelindoRc'])
            ->name('biaya-kapal.pelindo-rc')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/get-voyages/{namaKapal}', [\App\Http\Controllers\BiayaKapalController::class, 'getVoyagesByShip'])
            ->name('biaya-kapal.get-voyages');
        Route::get('biaya-kapal/get-voyages-by-date', [\App\Http\Controllers\BiayaKapalController::class, 'getVoyagesByDateRange'])
            ->name('biaya-kapal.get-voyages-by-date');
        Route::get('biaya-kapal/get-manifest-containers-by-voyage', [\App\Http\Controllers\BiayaKapalController::class, 'getManifestContainersByVoyage']);
        Route::get('biaya-kapal/get-containers-by-voyage', [\App\Http\Controllers\BiayaKapalController::class, 'getContainersByVoyage'])
            ->name('biaya-kapal.get-containers-by-voyage');
        Route::get('biaya-kapal/storage-dp-candidates', [\App\Http\Controllers\BiayaKapalController::class, 'getOutstandingStorageDps'])
            ->name('biaya-kapal.storage-dp-candidates')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/temas-dp-candidates', [\App\Http\Controllers\BiayaKapalController::class, 'getOutstandingTemasDps'])
            ->name('biaya-kapal.temas-dp-candidates')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/meratus-dp-candidates', [\App\Http\Controllers\BiayaKapalController::class, 'getOutstandingMeratusDps'])
            ->name('biaya-kapal.meratus-dp-candidates')
            ->middleware('can:biaya-kapal-create');
        Route::post('biaya-kapal/get-bls-by-voyages', [\App\Http\Controllers\BiayaKapalController::class, 'getBlsByVoyages'])
            ->name('biaya-kapal.get-bls-by-voyages');
        Route::post('biaya-kapal/get-container-counts', [\App\Http\Controllers\BiayaKapalController::class, 'getContainerCounts'])
            ->name('biaya-kapal.get-container-counts');
        Route::post('biaya-kapal/get-manifests-by-kapal-voyage', [\App\Http\Controllers\BiayaKapalController::class, 'getManifestsByKapalVoyage'])
            ->name('biaya-kapal.get-manifests-by-kapal-voyage');
        Route::get('biaya-kapal/search-tanda-terima', [\App\Http\Controllers\BiayaKapalController::class, 'searchTandaTerima'])
            ->name('biaya-kapal.search-tanda-terima');
        Route::get('biaya-kapal/search-pengirim', [\App\Http\Controllers\BiayaKapalController::class, 'searchPengirim'])
            ->name('biaya-kapal.search-pengirim');
        Route::post('biaya-kapal/get-manifest-buruh-bongkar', [\App\Http\Controllers\BiayaKapalController::class, 'getManifestBuruhBongkar'])
            ->name('biaya-kapal.get-manifest-buruh-bongkar');
        Route::get('biaya-kapal/get-containers-by-voyage', [\App\Http\Controllers\BiayaKapalController::class, 'getContainersByVoyage'])
            ->name('biaya-kapal.get-containers-by-voyage');
        Route::get('biaya-kapal/get-containers', [\App\Http\Controllers\BiayaKapalController::class, 'getContainersByVoyage'])
            ->name('biaya-kapal.get-containers');
        Route::get('biaya-kapal/get-tanda-terima-details/{id}', [\App\Http\Controllers\BiayaKapalController::class, 'getTandaTerimaDetails'])
            ->name('biaya-kapal.get-tanda-terima-details');
        Route::get('biaya-kapal/{biayaKapal}/print', [\App\Http\Controllers\BiayaKapalController::class, 'print'])
            ->name('biaya-kapal.print')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-dokumen', [\App\Http\Controllers\BiayaKapalController::class, 'printDokumen'])
            ->name('biaya-kapal.print-dokumen')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-trucking', [\App\Http\Controllers\BiayaKapalController::class, 'printTrucking'])
            ->name('biaya-kapal.print-trucking')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-perlengkapan', [\App\Http\Controllers\BiayaKapalController::class, 'printPerlengkapan'])
            ->name('biaya-kapal.print-perlengkapan')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-stuffing', [\App\Http\Controllers\BiayaKapalController::class, 'printStuffing'])
            ->name('biaya-kapal.print-stuffing')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-lolo', [\App\Http\Controllers\BiayaKapalController::class, 'printLolo'])
            ->name('biaya-kapal.print-lolo')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-storage', [\App\Http\Controllers\BiayaKapalController::class, 'printStorage'])
            ->name('biaya-kapal.print-storage')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-thc', [\App\Http\Controllers\BiayaKapalController::class, 'printThc'])
            ->name('biaya-kapal.print-thc')
            ->middleware('can:biaya-kapal-view');

        Route::get('biaya-kapal/{biayaKapal}/print-air', [\App\Http\Controllers\BiayaKapalController::class, 'printAir'])
            ->name('biaya-kapal.print-air')
            ->middleware('can:biaya-kapal-view');

        // ⛽ Biaya Bensin Routes
        Route::get('biaya-bensin/print/{id}', [BiayaBensinController::class, 'print'])
            ->name('biaya-bensin.print')
            ->middleware('can:biaya-bensin-view');

        Route::get('biaya-bensin/approval', [BiayaBensinController::class, 'approvalList'])
            ->name('biaya-bensin.approval')
            ->middleware('can:biaya-bensin-view');
        Route::get('biaya-bensin/export-excel', [BiayaBensinController::class, 'exportExcel'])
            ->name('biaya-bensin.export-excel')
            ->middleware('can:biaya-bensin-view');
        Route::post('biaya-bensin/{id}/approve', [BiayaBensinController::class, 'approve'])
            ->name('biaya-bensin.approve')
            ->middleware('can:biaya-bensin-update');
        Route::post('biaya-bensin/{id}/reject', [BiayaBensinController::class, 'reject'])
            ->name('biaya-bensin.reject')
            ->middleware('can:biaya-bensin-update');

        Route::resource('biaya-bensin', BiayaBensinController::class)->middleware([
            'index' => 'can:biaya-bensin-view',
            'show' => 'can:biaya-bensin-view',
            'create' => 'can:biaya-bensin-create',
            'store' => 'can:biaya-bensin-create',
            'edit' => 'can:biaya-bensin-update',
            'update' => 'can:biaya-bensin-update',
            'destroy' => 'can:biaya-bensin-delete',
        ]);

        // 📝 Pranota Biaya Bensin Routes
        Route::get('pranota-biaya-bensin/print/{id}', [\App\Http\Controllers\PranotaBiayaBensinController::class, 'print'])
            ->name('pranota-biaya-bensin.print')
            ->middleware('can:pranota-biaya-bensin-view');

        Route::resource('pranota-biaya-bensin', \App\Http\Controllers\PranotaBiayaBensinController::class)->middleware([
            'index' => 'can:pranota-biaya-bensin-view',
            'show' => 'can:pranota-biaya-bensin-view',
            'create' => 'can:pranota-biaya-bensin-create',
            'store' => 'can:pranota-biaya-bensin-create',
            'edit' => 'can:pranota-biaya-bensin-update',
            'update' => 'can:pranota-biaya-bensin-update',
            'destroy' => 'can:pranota-biaya-bensin-delete',
        ]);
        Route::get('biaya-kapal/{biayaKapal}/print-tkbm', [\App\Http\Controllers\BiayaKapalController::class, 'printTkbm'])
            ->name('biaya-kapal.print-tkbm')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-buruh-batam', [\App\Http\Controllers\BiayaKapalController::class, 'printBuruhBatam'])
            ->name('biaya-kapal.print-buruh-batam')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-operasional', [\App\Http\Controllers\BiayaKapalController::class, 'printOperasional'])
            ->name('biaya-kapal.print-operasional')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-labuh-tambat', [\App\Http\Controllers\BiayaKapalController::class, 'printLabuhTambat'])
            ->name('biaya-kapal.print-labuh-tambat')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-meratus', [\App\Http\Controllers\BiayaKapalController::class, 'printMeratus'])
            ->name('biaya-kapal.print-meratus')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-temas', [\App\Http\Controllers\BiayaKapalController::class, 'printTemas'])
            ->name('biaya-kapal.print-temas')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/temas-dp/{stage}/print', [\App\Http\Controllers\BiayaKapalController::class, 'printTemasDp'])
            ->name('biaya-kapal.print-temas-dp')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/meratus-dp/{stage}/print', [\App\Http\Controllers\BiayaKapalController::class, 'printMeratusDp'])
            ->name('biaya-kapal.print-meratus-dp')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/print-tanto', [\App\Http\Controllers\BiayaKapalController::class, 'printTanto'])
            ->name('biaya-kapal.print-tanto')
            ->middleware('can:biaya-kapal-view');

        Route::post('biaya-kapal/export-buruh-range', [\App\Http\Controllers\BiayaKapalController::class, 'exportBuruhRange'])
            ->name('biaya-kapal.export-buruh-range')
            ->middleware('can:biaya-kapal-view');

        Route::post('biaya-kapal/export-valuasi', [\App\Http\Controllers\BiayaKapalController::class, 'exportValuasi'])
            ->name('biaya-kapal.export-valuasi')
            ->middleware('can:biaya-kapal-view');

        Route::get('biaya-kapal/{biayaKapal}/export-buruh', [\App\Http\Controllers\BiayaKapalController::class, 'exportBuruh'])
            ->name('biaya-kapal.export-buruh')
            ->middleware('can:biaya-kapal-view');

        Route::get('biaya-kapal', [\App\Http\Controllers\BiayaKapalController::class, 'index'])
            ->name('biaya-kapal.index')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/create', [\App\Http\Controllers\BiayaKapalController::class, 'create'])
            ->name('biaya-kapal.create')
            ->middleware('can:biaya-kapal-create');
        Route::post('biaya-kapal', [\App\Http\Controllers\BiayaKapalController::class, 'store'])
            ->name('biaya-kapal.store')
            ->middleware('can:biaya-kapal-create');
        Route::get('biaya-kapal/{biayaKapal}', [\App\Http\Controllers\BiayaKapalController::class, 'show'])
            ->name('biaya-kapal.show')
            ->middleware('can:biaya-kapal-view');
        Route::get('biaya-kapal/{biayaKapal}/edit', [\App\Http\Controllers\BiayaKapalController::class, 'edit'])
            ->name('biaya-kapal.edit')
            ->middleware('can:biaya-kapal-update');
        Route::put('biaya-kapal/{biayaKapal}', [\App\Http\Controllers\BiayaKapalController::class, 'update'])
            ->name('biaya-kapal.update')
            ->middleware('can:biaya-kapal-update');
        Route::delete('biaya-kapal/{biayaKapal}', [\App\Http\Controllers\BiayaKapalController::class, 'destroy'])
            ->name('biaya-kapal.destroy')
            ->middleware('can:biaya-kapal-delete');

        Route::post('pembayaran-biaya-kapal/{pembayaran}/sync-coa', [\App\Http\Controllers\PembayaranBiayaKapalController::class, 'syncCoa'])
            ->name('pembayaran-biaya-kapal.sync-coa')
            ->middleware('can:pembayaran-biaya-kapal-edit');

        Route::get('pembayaran-biaya-kapal/temas/{biayaKapal}/saldo', [\App\Http\Controllers\PembayaranBiayaKapalController::class, 'temasSummary'])
            ->name('pembayaran-biaya-kapal.temas-saldo');
        Route::resource('pembayaran-biaya-kapal', \App\Http\Controllers\PembayaranBiayaKapalController::class);

        // Rekap Biaya Kapal Routes
        Route::get('rekap-biaya-kapal', [\App\Http\Controllers\RekapBiayaKapalController::class, 'index'])
            ->name('rekap-biaya-kapal.index')
            ->middleware('can:biaya-kapal-view');
        Route::get('rekap-biaya-kapal/show', [\App\Http\Controllers\RekapBiayaKapalController::class, 'show'])
            ->name('rekap-biaya-kapal.show')
            ->middleware('can:biaya-kapal-view');
        Route::get('rekap-biaya-kapal/get-voyages', [\App\Http\Controllers\RekapBiayaKapalController::class, 'getVoyages'])
            ->name('rekap-biaya-kapal.get-voyages')
            ->middleware('can:biaya-kapal-view');
        Route::get('rekap-biaya-kapal/get-bls', [\App\Http\Controllers\RekapBiayaKapalController::class, 'getBls'])
            ->name('rekap-biaya-kapal.get-bls')
            ->middleware('can:biaya-kapal-view');

        Route::get('report-biaya-agen', [\App\Http\Controllers\Report\BiayaAgenController::class, 'index'])
            ->name('report.biaya-agen.index')
            ->middleware('can:biaya-kapal-view');
        Route::get('report-biaya-agen/show', [\App\Http\Controllers\Report\BiayaAgenController::class, 'show'])
            ->name('report.biaya-agen.show')
            ->middleware('can:biaya-kapal-view');
        Route::get('report-biaya-agen/print', [\App\Http\Controllers\Report\BiayaAgenController::class, 'print'])
            ->name('report.biaya-agen.print')
            ->middleware('can:biaya-kapal-view');
        Route::get('report-biaya-agen/export', [\App\Http\Controllers\Report\BiayaAgenController::class, 'export'])
            ->name('report.biaya-agen.export')
            ->middleware('can:biaya-kapal-view');

        Route::get('rekap-biaya-asset', [\App\Http\Controllers\RekapBiayaAssetController::class, 'index'])
            ->name('rekap-biaya-asset.index')
            ->middleware('can:rekap-biaya-asset-view');

        Route::get('rekap-biaya-asset/show', [\App\Http\Controllers\RekapBiayaAssetController::class, 'show'])
            ->name('rekap-biaya-asset.show')
            ->middleware('can:rekap-biaya-asset-view');

        Route::get('rekap-pemakaian-barang', [\App\Http\Controllers\RekapPemakaianBarangController::class, 'index'])
            ->name('rekap-pemakaian-barang.index')
            ->middleware('can:rekap-pemakaian-barang-view');

        Route::get('stock-ban/pemakaian/print', [\App\Http\Controllers\StockBanController::class, 'hasilPemakaian'])
            ->name('stock-ban.pemakaian.print')
            ->middleware('can:stock-ban-view');

        Route::get('stock-ban/pemakaian/hasil', [\App\Http\Controllers\StockBanController::class, 'hasilPemakaian'])
            ->name('stock-ban.pemakaian.hasil')
            ->middleware('can:stock-ban-view');

        Route::get('stock-ban/pemakaian', [\App\Http\Controllers\StockBanController::class, 'pemakaian'])
            ->name('stock-ban.pemakaian')
            ->middleware('can:stock-ban-view');

        Route::get('rekap-pemakaian-ban', [\App\Http\Controllers\RekapPemakaianBanController::class, 'index'])
            ->name('rekap-pemakaian-ban.index')
            ->middleware('can:stock-ban-view');

        // 🏢 Master Asset Management
        Route::get('master-asset/export', [\App\Http\Controllers\AssetController::class, 'export'])->name('asset.export');
        Route::get('master-asset/template', [\App\Http\Controllers\AssetController::class, 'downloadTemplate'])->name('asset.template');
        Route::post('master-asset/import', [\App\Http\Controllers\AssetController::class, 'import'])->name('asset.import');
        Route::get('master-asset/template-kapal', [\App\Http\Controllers\AssetController::class, 'downloadKapalTemplate'])->name('asset.kapal.template');
        Route::post('master-asset/import-kapal', [\App\Http\Controllers\AssetController::class, 'importKapal'])->name('asset.kapal.import');
        Route::get('master-asset/{asset}/print-tanda-terima', [\App\Http\Controllers\AssetController::class, 'printTandaTerima'])->name('asset.print-tanda-terima');
        Route::get('master-asset/{asset}/download-tanda-terima', [\App\Http\Controllers\AssetController::class, 'downloadTandaTerima'])->name('asset.download-tanda-terima');
        Route::get('master-asset/{asset}/foto-tanda-terima', [\App\Http\Controllers\AssetController::class, 'fotoTandaTerima'])->name('asset.foto-tanda-terima');
        Route::get('master-asset/{asset}/riwayat-karyawan', [\App\Http\Controllers\AssetController::class, 'employeeHistory'])->name('asset.employee-history');
        Route::post('master-asset/{asset}/riwayat-karyawan/{transaction}/kembalikan', [\App\Http\Controllers\AssetController::class, 'returnEmployeeApd'])->name('asset.employee-return');
        Route::delete('master-asset/{asset}/riwayat-karyawan/{transaction}', [\App\Http\Controllers\AssetController::class, 'deleteEmployeeApd'])->name('asset.employee-history.destroy');
        Route::post('master-asset/{asset}/tanda-terima', [\App\Http\Controllers\AssetController::class, 'updateTandaTerima'])->name('asset.update-tanda-terima');
        Route::resource('master-asset', \App\Http\Controllers\AssetController::class)
            ->names('asset')
            ->parameters(['master-asset' => 'asset']);
        Route::get('master/asset', fn () => redirect()->route('asset.index'))->name('master.asset.index');

        // 🏢 Master Gudang (Warehouse Master) Management with permissions
        // Import & Template routes (must be before resource routes)
        Route::get('master-gudang/template/download', [\App\Http\Controllers\MasterGudangController::class, 'template'])
            ->name('master-gudang.template')
            ->middleware('can:master-gudang-view');

        Route::post('master-gudang/import', [\App\Http\Controllers\MasterGudangController::class, 'import'])
            ->name('master-gudang.import')
            ->middleware('can:master-gudang-create');

        Route::get('master-gudang', [\App\Http\Controllers\MasterGudangController::class, 'index'])
            ->name('master-gudang.index')
            ->middleware('can:master-gudang-view');
        Route::get('master-gudang/create', [\App\Http\Controllers\MasterGudangController::class, 'create'])
            ->name('master-gudang.create')
            ->middleware('can:master-gudang-create');
        Route::post('master-gudang', [\App\Http\Controllers\MasterGudangController::class, 'store'])
            ->name('master-gudang.store')
            ->middleware('can:master-gudang-create');
        Route::get('master-gudang/{master_gudang}', [\App\Http\Controllers\MasterGudangController::class, 'show'])
            ->name('master-gudang.show')
            ->middleware('can:master-gudang-view');
        Route::get('master-gudang/{master_gudang}/edit', [\App\Http\Controllers\MasterGudangController::class, 'edit'])
            ->name('master-gudang.edit')
            ->middleware('can:master-gudang-edit');
        Route::put('master-gudang/{master_gudang}', [\App\Http\Controllers\MasterGudangController::class, 'update'])
            ->name('master-gudang.update')
            ->middleware('can:master-gudang-edit');
        Route::delete('master-gudang/{master_gudang}', [\App\Http\Controllers\MasterGudangController::class, 'destroy'])
            ->name('master-gudang.destroy')
            ->middleware('can:master-gudang-delete');

        // 🏢 Master Gudang Ban Management
        Route::get('master-gudang-ban/template/download', [\App\Http\Controllers\MasterGudangBanController::class, 'template'])
            ->name('master-gudang-ban.template')
            ->middleware('can:master-gudang-ban-view');

        Route::post('master-gudang-ban/import', [\App\Http\Controllers\MasterGudangBanController::class, 'import'])
            ->name('master-gudang-ban.import')
            ->middleware('can:master-gudang-ban-create');

        Route::get('master-gudang-ban', [\App\Http\Controllers\MasterGudangBanController::class, 'index'])
            ->name('master-gudang-ban.index')
            ->middleware('can:master-gudang-ban-view');
        Route::get('master-gudang-ban/create', [\App\Http\Controllers\MasterGudangBanController::class, 'create'])
            ->name('master-gudang-ban.create')
            ->middleware('can:master-gudang-ban-create');
        Route::post('master-gudang-ban', [\App\Http\Controllers\MasterGudangBanController::class, 'store'])
            ->name('master-gudang-ban.store')
            ->middleware('can:master-gudang-ban-create');
        Route::get('master-gudang-ban/{id}', [\App\Http\Controllers\MasterGudangBanController::class, 'show'])
            ->name('master-gudang-ban.show')
            ->middleware('can:master-gudang-ban-view');
        Route::get('master-gudang-ban/{id}/edit', [\App\Http\Controllers\MasterGudangBanController::class, 'edit'])
            ->name('master-gudang-ban.edit')
            ->middleware('can:master-gudang-ban-edit');
        Route::put('master-gudang-ban/{id}', [\App\Http\Controllers\MasterGudangBanController::class, 'update'])
            ->name('master-gudang-ban.update')
            ->middleware('can:master-gudang-ban-edit');
        Route::delete('master-gudang-ban/{id}', [\App\Http\Controllers\MasterGudangBanController::class, 'destroy'])
            ->name('master-gudang-ban.destroy')
            ->middleware('can:master-gudang-ban-delete');

        //  Stock Ban (Tire Stock) Management with permissions
        Route::get('stock-ban-dalam/{id}/use', [\App\Http\Controllers\StockBanController::class, 'useBanDalam'])->name('stock-ban-dalam.use')->middleware('can:stock-ban-update');
        Route::post('stock-ban-dalam/{id}/use', [\App\Http\Controllers\StockBanController::class, 'storeUsageBanDalam'])->name('stock-ban-dalam.store-usage')->middleware('can:stock-ban-update');
        Route::get('stock-ban-dalam/{id}', [\App\Http\Controllers\StockBanController::class, 'showBanDalam'])->name('stock-ban-dalam.show')->middleware('can:stock-ban-view');
        // Custom Actions for Quantity-based Stock
        Route::post('stock-ban/store-quantity-usage', [\App\Http\Controllers\StockBanController::class, 'storeStockUsage'])
            ->name('stock-ban.store-quantity-usage')
            ->middleware('can:stock-ban-update');
        Route::post('stock-ban/update-history-date', [\App\Http\Controllers\StockBanController::class, 'updateHistoryDate'])
            ->name('stock-ban.update-history-date')
            ->middleware('can:stock-ban-update');
        Route::get('stock-ban/all-usage-history', [\App\Http\Controllers\StockBanController::class, 'allUsageHistory'])
            ->name('stock-ban.all-usage-history')
            ->middleware('can:stock-ban-view');
        Route::get('stock-ban', [\App\Http\Controllers\StockBanController::class, 'index'])
            ->name('stock-ban.index')
            ->middleware('can:stock-ban-view');
        Route::get('stock-ban/export-opname', [\App\Http\Controllers\StockBanController::class, 'exportOpname'])
            ->name('stock-ban.export-opname')
            ->middleware('can:stock-ban-view');
        Route::get('stock-ban/input-harian', [\App\Http\Controllers\StockBanController::class, 'inputHarian'])
            ->name('stock-ban.input-harian')
            ->middleware('can:stock-ban-view');
        Route::get('stock-ban/create', [\App\Http\Controllers\StockBanController::class, 'create'])
            ->name('stock-ban.create')
            ->middleware('can:stock-ban-create');
        Route::post('stock-ban', [\App\Http\Controllers\StockBanController::class, 'store'])
            ->name('stock-ban.store')
            ->middleware('can:stock-ban-create');
        Route::post('stock-ban/{id}/use', [\App\Http\Controllers\StockBanController::class, 'storeUsage'])
            ->name('stock-ban.store-usage')
            ->middleware('can:stock-ban-update');
        Route::get('stock-ban/{stock_ban}', [\App\Http\Controllers\StockBanController::class, 'show'])
            ->name('stock-ban.show')
            ->middleware('can:stock-ban-view');
        Route::get('stock-ban/{stock_ban}/edit', [\App\Http\Controllers\StockBanController::class, 'edit'])
            ->name('stock-ban.edit')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban/{stock_ban}', [\App\Http\Controllers\StockBanController::class, 'update'])
            ->name('stock-ban.update')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban/{stock_ban}/masak', [\App\Http\Controllers\StockBanController::class, 'masak'])
            ->name('stock-ban.masak')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban/{stock_ban}/jual', [\App\Http\Controllers\StockBanController::class, 'jual'])
            ->name('stock-ban.jual')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban/{stock_ban}/hilang', [\App\Http\Controllers\StockBanController::class, 'hilang'])
            ->name('stock-ban.hilang')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban/{stock_ban}/return', [\App\Http\Controllers\StockBanController::class, 'returnToWarehouse'])
            ->name('stock-ban.return')
            ->middleware('can:stock-ban-update');
        Route::delete('stock-ban/{stock_ban}', [\App\Http\Controllers\StockBanController::class, 'destroy'])
            ->name('stock-ban.destroy')
            ->middleware('can:stock-ban-delete');

        // 🔄 Riwayat Pasang Ban
        Route::get('riwayat-pasang-ban', [\App\Http\Controllers\RiwayatPasangBanController::class, 'index'])
            ->name('riwayat-pasang-ban.index')
            ->middleware('can:riwayat-pasang-ban-view');

        // 💰 Stock Ban Luar Batam Management with permissions
        Route::get('stock-ban-luar-batam/create', [\App\Http\Controllers\StockBanLuarBatamController::class, 'create'])
            ->name('stock-ban-luar-batam.create')
            ->middleware('can:stock-ban-create');
        Route::post('stock-ban-luar-batam', [\App\Http\Controllers\StockBanLuarBatamController::class, 'store'])
            ->name('stock-ban-luar-batam.store')
            ->middleware('can:stock-ban-create');
        Route::get('stock-ban-luar-batam/{id}/edit', [\App\Http\Controllers\StockBanLuarBatamController::class, 'edit'])
            ->name('stock-ban-luar-batam.edit')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban-luar-batam/{id}', [\App\Http\Controllers\StockBanLuarBatamController::class, 'update'])
            ->name('stock-ban-luar-batam.update')
            ->middleware('can:stock-ban-update');
        Route::delete('stock-ban-luar-batam/{id}', [\App\Http\Controllers\StockBanLuarBatamController::class, 'destroy'])
            ->name('stock-ban-luar-batam.destroy')
            ->middleware('can:stock-ban-delete');
        Route::get('stock-ban-luar-batam/{id}', [\App\Http\Controllers\StockBanLuarBatamController::class, 'show'])
            ->name('stock-ban-luar-batam.show')
            ->middleware('can:stock-ban-view');
        Route::put('stock-ban-luar-batam/{id}/hilang', [\App\Http\Controllers\StockBanLuarBatamController::class, 'hilang'])
            ->name('stock-ban-luar-batam.hilang')
            ->middleware('can:stock-ban-update');
        Route::post('stock-ban-luar-batam/{id}/use', [\App\Http\Controllers\StockBanLuarBatamController::class, 'storeUsage'])
            ->name('stock-ban-luar-batam.use')
            ->middleware('can:stock-ban-update');
        Route::put('stock-ban-luar-batam/{id}/return', [\App\Http\Controllers\StockBanLuarBatamController::class, 'returnToStock'])
            ->name('stock-ban-luar-batam.return')
            ->middleware('can:stock-ban-update');

        // 💰 Pricelist Uang Jalan Batam Management with permissions
        // Download Template & Import (must be before resource routes)
        Route::get('pricelist-uang-jalan-batam/download-template', [\App\Http\Controllers\PricelistUangJalanBatamController::class, 'downloadTemplate'])
            ->name('pricelist-uang-jalan-batam.download-template')
            ->middleware('can:master-pricelist-uang-jalan-batam-view');

        Route::post('pricelist-uang-jalan-batam/import', [\App\Http\Controllers\PricelistUangJalanBatamController::class, 'import'])
            ->name('pricelist-uang-jalan-batam.import')
            ->middleware('can:master-pricelist-uang-jalan-batam-create');

        Route::get('pricelist-uang-jalan-batam/export', [\App\Http\Controllers\PricelistUangJalanBatamController::class, 'export'])
            ->name('pricelist-uang-jalan-batam.export')
            ->middleware('can:master-pricelist-uang-jalan-batam-view');

        Route::post('pricelist-uang-jalan-batam/{id}/copy', [\App\Http\Controllers\PricelistUangJalanBatamController::class, 'copy'])
            ->name('pricelist-uang-jalan-batam.copy')
            ->middleware('can:master-pricelist-uang-jalan-batam-create');

        Route::resource('pricelist-uang-jalan-batam', \App\Http\Controllers\PricelistUangJalanBatamController::class)
            ->names('pricelist-uang-jalan-batam')
            ->middleware([
                'index' => 'can:master-pricelist-uang-jalan-batam-view',
                'show' => 'can:master-pricelist-uang-jalan-batam-view',
                'create' => 'can:master-pricelist-uang-jalan-batam-create',
                'store' => 'can:master-pricelist-uang-jalan-batam-create',
                'edit' => 'can:master-pricelist-uang-jalan-batam-edit',
                'update' => 'can:master-pricelist-uang-jalan-batam-edit',
                'destroy' => 'can:master-pricelist-uang-jalan-batam-delete',
            ]);

        // 💰 Pricelist Uang Jalan Management
        Route::get('master-pricelist-uang-jalan/download-template', [\App\Http\Controllers\MasterPricelistUangJalanController::class, 'downloadTemplate'])
            ->name('master-pricelist-uang-jalan.download-template')
            ->middleware('can:master-pricelist-uang-jalan-view');

        Route::post('master-pricelist-uang-jalan/import', [\App\Http\Controllers\MasterPricelistUangJalanController::class, 'import'])
            ->name('master-pricelist-uang-jalan.import')
            ->middleware('can:master-pricelist-uang-jalan-create');

        Route::get('master-pricelist-uang-jalan/export', [\App\Http\Controllers\MasterPricelistUangJalanController::class, 'export'])
            ->name('master-pricelist-uang-jalan.export')
            ->middleware('can:master-pricelist-uang-jalan-view');

        Route::post('master-pricelist-uang-jalan/{id}/copy', [\App\Http\Controllers\MasterPricelistUangJalanController::class, 'copy'])
            ->name('master-pricelist-uang-jalan.copy')
            ->middleware('can:master-pricelist-uang-jalan-create');

        Route::resource('master-pricelist-uang-jalan', \App\Http\Controllers\MasterPricelistUangJalanController::class)
            ->names('master-pricelist-uang-jalan')
            ->middleware([
                'index' => 'can:master-pricelist-uang-jalan-view',
                'show' => 'can:master-pricelist-uang-jalan-view',
                'create' => 'can:master-pricelist-uang-jalan-create',
                'store' => 'can:master-pricelist-uang-jalan-create',
                'edit' => 'can:master-pricelist-uang-jalan-edit',
                'update' => 'can:master-pricelist-uang-jalan-edit',
                'destroy' => 'can:master-pricelist-uang-jalan-delete',
            ]);

        // ⛽ Kelola BBM Management with permissions
        Route::resource('kelola-bbm', \App\Http\Controllers\KelolaBbmController::class)
            ->names('kelola-bbm')
            ->middleware([
                'index' => 'can:master-kelola-bbm-view',
                'show' => 'can:master-kelola-bbm-view',
                'create' => 'can:master-kelola-bbm-create',
                'store' => 'can:master-kelola-bbm-create',
                'edit' => 'can:master-kelola-bbm-edit',
                'update' => 'can:master-kelola-bbm-edit',
                'destroy' => 'can:master-kelola-bbm-delete',
            ]);

        // ⛽ Pembelian Minyak / BBM Batam with permissions
        Route::resource('pembelian-bbm-batam', \App\Http\Controllers\PembelianBbmBatamController::class)
            ->names('pembelian-bbm-batam')
            ->middleware([
                'index' => 'can:pembelian-bbm-batam-view',
                'show' => 'can:pembelian-bbm-batam-view',
                'create' => 'can:pembelian-bbm-batam-create',
                'store' => 'can:pembelian-bbm-batam-create',
                'edit' => 'can:pembelian-bbm-batam-edit',
                'update' => 'can:pembelian-bbm-batam-edit',
                'destroy' => 'can:pembelian-bbm-batam-delete',
            ]);

        Route::get('master-kartu-bensin-batam/export-history', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'exportHistory'])
            ->name('master-kartu-bensin-batam.export-history')
            ->middleware('can:master-kartu-bensin-batam-view');
        Route::get('master-kartu-bensin-batam/{id}/history', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'history'])
            ->name('master-kartu-bensin-batam.history')
            ->middleware('can:master-kartu-bensin-batam-view');
        Route::get('master-kartu-bensin-batam/{id}/history/{historyId}/edit', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'editHistory'])
            ->name('master-kartu-bensin-batam.history.edit')
            ->middleware('can:master-kartu-bensin-batam-edit');
        Route::put('master-kartu-bensin-batam/{id}/history/{historyId}', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'updateHistory'])
            ->name('master-kartu-bensin-batam.history.update')
            ->middleware('can:master-kartu-bensin-batam-edit');
        Route::delete('master-kartu-bensin-batam/{id}/history/{historyId}', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'destroyHistory'])
            ->name('master-kartu-bensin-batam.history.destroy')
            ->middleware('can:master-kartu-bensin-batam-delete');
        Route::post('master-kartu-bensin-batam/{id}/topup', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'topup'])
            ->name('master-kartu-bensin-batam.topup')
            ->middleware('can:master-kartu-bensin-batam-edit');
        Route::get('master-kartu-bensin-batam/{id}/history/{historyId}/pranota', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'showPranota'])
            ->name('master-kartu-bensin-batam.pranota');
        Route::post('master-kartu-bensin-batam/{id}/history/{historyId}/pranota/penerima', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'savePranotaPenerima'])
            ->name('master-kartu-bensin-batam.pranota.penerima');
        Route::post('master-kartu-bensin-batam/{id}/history/{historyId}/pranota', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'convertHistoryToPranota'])
            ->name('master-kartu-bensin-batam.pranota.convert')
            ->middleware('can:master-kartu-bensin-batam-edit');
        Route::get('pranota-topup-kartu-bensin-batam', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'pranotaIndex'])
            ->name('pranota-topup-kartu-bensin-batam.index')
            ->middleware('can:pranota-topup-kartu-bensin-batam-view');
        Route::delete('pranota-topup-kartu-bensin-batam/{historyId}', [\App\Http\Controllers\MasterKartuBensinBatamController::class, 'destroyPranota'])
            ->name('pranota-topup-kartu-bensin-batam.destroy')
            ->middleware('can:master-kartu-bensin-batam-edit');

        // 💳 Master Kartu Bensin Batam with permissions
        Route::resource('master-kartu-bensin-batam', \App\Http\Controllers\MasterKartuBensinBatamController::class)
            ->names('master-kartu-bensin-batam')
            ->middleware([
                'index' => 'can:master-kartu-bensin-batam-view',
                'show' => 'can:master-kartu-bensin-batam-view',
                'create' => 'can:master-kartu-bensin-batam-create',
                'store' => 'can:master-kartu-bensin-batam-create',
                'edit' => 'can:master-kartu-bensin-batam-edit',
                'update' => 'can:master-kartu-bensin-batam-edit',
                'destroy' => 'can:master-kartu-bensin-batam-delete',
            ]);

        // ⚓ Master Pelabuhan (Port Master) Management with permissions
        Route::resource('master-pelabuhan', \App\Http\Controllers\MasterPelabuhanController::class)
            ->names([
                'index' => 'master-pelabuhan.index',
                'create' => 'master-pelabuhan.create',
                'store' => 'master-pelabuhan.store',
                'show' => 'master-pelabuhan.show',
                'edit' => 'master-pelabuhan.edit',
                'update' => 'master-pelabuhan.update',
                'destroy' => 'master-pelabuhan.destroy',
            ])
            ->parameters(['master-pelabuhan' => 'masterPelabuhan'])
            ->middleware([
                'index' => 'can:master-pelabuhan-view',
                'create' => 'can:master-pelabuhan-create',
                'store' => 'can:master-pelabuhan-create',
                'show' => 'can:master-pelabuhan-view',
                'edit' => 'can:master-pelabuhan-edit',
                'update' => 'can:master-pelabuhan-edit',
                'destroy' => 'can:master-pelabuhan-delete',
            ]);

        // 🏦 Tipe Akun (Account Type) Management with permissions
        Route::resource('master/tipe-akun', TipeAkunController::class)->names('master.tipe-akun')->middleware([
            'index' => 'can:master-tipe-akun-view',
            'show' => 'can:master-tipe-akun-view',
        ]);

        // 📋 Nomor Terakhir (Last Number) Management with permissions
        Route::resource('master/nomor-terakhir', \App\Http\Controllers\NomorTerakhirController::class)
            ->names('master.nomor-terakhir')
            ->middleware([
                'index' => 'can:master-nomor-terakhir-view',
                'show' => 'can:master-nomor-terakhir-view',
            ]);

        // 📦 Pengirim (Sender) Management with permissions
        Route::resource('master/pengirim', PengirimController::class)
            ->names('pengirim')
            ->middleware([
                'index' => 'can:master-pengirim-view',
                'create' => 'can:master-pengirim-create',
                'store' => 'can:master-pengirim-create',
                'show' => 'can:master-pengirim-view',
                'edit' => 'can:master-pengirim-update',
                'update' => 'can:master-pengirim-update',
                'destroy' => 'can:master-pengirim-delete',
            ]);

        // 📦 Penerima (Receiver) Management with permissions
        Route::get('master/penerima-download-template', [PenerimaController::class, 'downloadTemplate'])
            ->name('penerima.download-template')
            ->middleware('can:master-penerima-create');

        Route::post('master/penerima-import', [PenerimaController::class, 'importExcel'])
            ->name('penerima.import-excel')
            ->middleware('can:master-penerima-create');

        Route::get('master/penerima-export', [PenerimaController::class, 'exportExcel'])
            ->name('penerima.export')
            ->middleware('can:master-penerima-view');

        Route::resource('master/penerima', PenerimaController::class)
            ->names('penerima')
            ->middleware([
                'index' => 'can:master-penerima-view',
                'create' => 'can:master-penerima-create',
                'store' => 'can:master-penerima-create',
                'show' => 'can:master-penerima-view',
                'edit' => 'can:master-penerima-update',
                'update' => 'can:master-penerima-update',
                'destroy' => 'can:master-penerima-delete',
            ]);

        // 📥 Pengirim - Download Template & Import CSV
        Route::get('master/pengirim-download-template', [PengirimController::class, 'downloadTemplate'])
            ->name('pengirim.download-template')
            ->middleware('can:master-pengirim-view');

        Route::get('master/pengirim-import', [PengirimController::class, 'showImport'])
            ->name('pengirim.import')
            ->middleware('can:master-pengirim-create');

        Route::post('master/pengirim-import', [PengirimController::class, 'import'])
            ->name('pengirim.import.process')
            ->middleware('can:master-pengirim-create');

        // 📊 Pengirim - Export to Excel
        Route::get('master/pengirim-export-excel', [PengirimController::class, 'exportExcel'])
            ->name('pengirim.export-excel')
            ->middleware('can:master-pengirim-view');

        Route::get('master/pengirim-export-data', [PengirimController::class, 'exportData'])
            ->name('pengirim.export-data')
            ->middleware('can:master-pengirim-view');

        Route::post('master/pengirim-import-update', [PengirimController::class, 'importUpdate'])
            ->name('pengirim.import-update')
            ->middleware('can:master-pengirim-create');

        // Master Pengirim/Penerima - Download Template & Import (HARUS SEBELUM RESOURCE!)
        Route::get('master-pengirim-penerima/download-template', [MasterPengirimPenerimaController::class, 'downloadTemplate'])
            ->name('master-pengirim-penerima.download-template')
            ->middleware('can:master-pengirim-penerima-create');
        Route::post('master-pengirim-penerima/import', [MasterPengirimPenerimaController::class, 'import'])
            ->name('master-pengirim-penerima.import')
            ->middleware('can:master-pengirim-penerima-create');

        Route::get('master-pengirim-penerima/export-data', [MasterPengirimPenerimaController::class, 'exportData'])
            ->name('master-pengirim-penerima.export-data')
            ->middleware('can:master-pengirim-penerima-create');

        Route::post('master-pengirim-penerima/import-update', [MasterPengirimPenerimaController::class, 'importUpdate'])
            ->name('master-pengirim-penerima.import-update')
            ->middleware('can:master-pengirim-penerima-create');

        // Popup routes for adding/editing penerima from tanda terima
        Route::get('tanda-terima/penerima/create', [PenerimaController::class, 'createForTandaTerima'])
            ->name('tanda-terima.penerima.create');
        Route::post('tanda-terima/penerima/store', [PenerimaController::class, 'storeForTandaTerima'])
            ->name('tanda-terima.penerima.store');
        Route::get('tanda-terima/penerima/{penerima}/edit', [PenerimaController::class, 'editForTandaTerima'])
            ->name('tanda-terima.penerima.edit');
        Route::put('tanda-terima/penerima/{penerima}', [PenerimaController::class, 'updateForTandaTerima'])
            ->name('tanda-terima.penerima.update');

        // Popup routes for adding/editing pengirim from tanda terima
        Route::get('tanda-terima/pengirim/create', [PengirimController::class, 'createForOrder'])
            ->name('order.pengirim.create'); // Keep existing name for compatibility
        Route::get('tanda-terima/pengirim/{pengirim}/edit', [PengirimController::class, 'editForTandaTerima'])
            ->name('tanda-terima.pengirim.edit');
        Route::put('tanda-terima/pengirim/{pengirim}', [PengirimController::class, 'updateForTandaTerima'])
            ->name('tanda-terima.pengirim.update');

        // 📦 Master Pengirim/Penerima Management with permissions
        Route::resource('master-pengirim-penerima', MasterPengirimPenerimaController::class)
            ->middleware([
                'index' => 'can:master-pengirim-penerima-view',
                'create' => 'can:master-pengirim-penerima-create',
                'store' => 'can:master-pengirim-penerima-create',
                'show' => 'can:master-pengirim-penerima-view',
                'edit' => 'can:master-pengirim-penerima-update',
                'update' => 'can:master-pengirim-penerima-update',
                'destroy' => 'can:master-pengirim-penerima-delete',
            ]);

        // 📦 Pengirim - Special routes for Order form (no permission required)
        Route::get('order/pengirim/create', [PengirimController::class, 'createForOrder'])
            ->name('order.pengirim.create');
        Route::post('order/pengirim/store', [PengirimController::class, 'storeForOrder'])
            ->name('order.pengirim.store');

        // 📥 Penerima - Special routes for Order form (no permission required, using MasterPengirimPenerimaController)
        Route::get('order/penerima/create', [PenerimaController::class, 'createForOrder'])
            ->name('order.penerima.create');
        Route::post('order/penerima/store', [PenerimaController::class, 'storeForOrder'])
            ->name('order.penerima.store');

        // 🎯 Tujuan Kirim - Special routes for Order form (no permission required)
        Route::get('order/tujuan-kirim/create', [MasterTujuanKirimController::class, 'createForOrder'])
            ->name('order.tujuan-kirim.create');
        Route::post('order/tujuan-kirim/store', [MasterTujuanKirimController::class, 'storeForOrder'])
            ->name('order.tujuan-kirim.store');

        // Suggestion API for create-for-order popup
        Route::get('order/tujuan-kirim/suggest', [MasterTujuanKirimController::class, 'suggestForOrder'])
            ->name('order.tujuan-kirim.suggest');

        // 🎯 Tujuan Ambil - Special routes for Order form (no permission required)
        Route::get('order/tujuan-ambil/create', [TujuanKegiatanUtamaController::class, 'createForOrder'])
            ->name('order.tujuan-ambil.create');
        Route::post('order/tujuan-ambil/store', [TujuanKegiatanUtamaController::class, 'storeForOrder'])
            ->name('order.tujuan-ambil.store');

        // 📋 Term - Special routes for Order form (no permission required)
        Route::get('order/term/create', [TermController::class, 'createForOrder'])
            ->name('order.term.create');
        Route::post('order/term/store', [TermController::class, 'storeForOrder'])
            ->name('order.term.store');

        // 📦 Jenis Barang - Special routes for Order form (no permission required)
        Route::get('order/jenis-barang/create', [JenisBarangController::class, 'createForOrder'])
            ->name('order.jenis-barang.create');
        Route::post('order/jenis-barang/store', [JenisBarangController::class, 'storeForOrder'])
            ->name('order.jenis-barang.store');

        // 📦 Jenis Barang (Item Type) Management with permissions
        Route::resource('master/jenis-barang', JenisBarangController::class)
            ->names('jenis-barang')
            ->middleware([
                'index' => 'can:master-jenis-barang-view',
                'create' => 'can:master-jenis-barang-create',
                'store' => 'can:master-jenis-barang-create',
                'show' => 'can:master-jenis-barang-view',
                'edit' => 'can:master-jenis-barang-update',
                'update' => 'can:master-jenis-barang-update',
                'destroy' => 'can:master-jenis-barang-delete',
            ]);

        // Jenis Barang import/export routes
        Route::get('master/jenis-barang-download-template', [JenisBarangController::class, 'downloadTemplate'])
            ->name('jenis-barang.download-template')
            ->middleware('can:master-jenis-barang-view');

        Route::get('master/jenis-barang-import', [JenisBarangController::class, 'showImportForm'])
            ->name('jenis-barang.import-form')
            ->middleware('can:master-jenis-barang-create');

        Route::post('master/jenis-barang-import', [JenisBarangController::class, 'import'])
            ->name('jenis-barang.import')
            ->middleware('can:master-jenis-barang-create');

        // Tipe Barang Management
        Route::resource('master/tipe-barang', TipeBarangController::class)
            ->names('master.tipe-barang')
            ->middleware('auth');

        // Merk Ban Management
        Route::resource('master/merk-ban', MerkBanController::class)
            ->names('master.merk-ban')
            ->middleware('auth');

        // Nama Stock Ban Management
        Route::resource('master/nama-stock-ban', NamaStockBanController::class)
            ->names('master.nama-stock-ban')
            ->middleware('auth');

        // Tipe Stock Ban Management
        Route::resource('master/tipe-stock-ban', TipeStockBanController::class)
            ->names('master.tipe-stock-ban')
            ->middleware('auth');

        // 📦 Klasifikasi Biaya (Master) Management with permissions
        Route::get('master/klasifikasi-biaya-export', [KlasifikasiBiayaController::class, 'export'])
            ->name('klasifikasi-biaya.export')
            ->middleware('can:master-klasifikasi-biaya-view');

        Route::get('master/klasifikasi-biaya-download-template', [KlasifikasiBiayaController::class, 'downloadTemplate'])
            ->name('klasifikasi-biaya.download-template')
            ->middleware('can:master-klasifikasi-biaya-view');

        Route::get('master/klasifikasi-biaya-import', [KlasifikasiBiayaController::class, 'showImportForm'])
            ->name('klasifikasi-biaya.import-form')
            ->middleware('can:master-klasifikasi-biaya-create');

        Route::post('master/klasifikasi-biaya-import', [KlasifikasiBiayaController::class, 'import'])
            ->name('klasifikasi-biaya.import')
            ->middleware('can:master-klasifikasi-biaya-create');

        Route::get('master/klasifikasi-biaya-get-next-kode', [KlasifikasiBiayaController::class, 'getNextKode'])
            ->name('klasifikasi-biaya.get-next-kode')
            ->middleware('can:master-klasifikasi-biaya-create');

        Route::resource('master/klasifikasi-biaya', KlasifikasiBiayaController::class)
            ->names('klasifikasi-biaya')
            ->middleware([
                'index' => 'can:master-klasifikasi-biaya-view',
                'create' => 'can:master-klasifikasi-biaya-create',
                'store' => 'can:master-klasifikasi-biaya-create',
                'show' => 'can:master-klasifikasi-biaya-view',
                'edit' => 'can:master-klasifikasi-biaya-update',
                'update' => 'can:master-klasifikasi-biaya-update',
                'destroy' => 'can:master-klasifikasi-biaya-delete',
            ]);

        // 📦 Term Management with permissions
        Route::resource('master/term', TermController::class)
            ->names('term')
            ->middleware([
                'index' => 'can:master-term-view',
                'create' => 'can:master-term-create',
                'store' => 'can:master-term-create',
                'show' => 'can:master-term-view',
                'edit' => 'can:master-term-update',
                'update' => 'can:master-term-update',
                'destroy' => 'can:master-term-delete',
            ]);

        // 📥 Term - Download Template & Import CSV
        Route::get('master/term-download-template', [TermController::class, 'downloadTemplate'])
            ->name('term.download-template')
            ->middleware('can:master-term-view');

        Route::get('master/term-import', [TermController::class, 'showImport'])
            ->name('term.import')
            ->middleware('can:master-term-create');

        Route::post('master/term-import', [TermController::class, 'import'])
            ->name('term.import.process')
            ->middleware('can:master-term-create');

        // � Tujuan Kirim - Download Template & Import CSV (BEFORE resource routes)
        Route::get('master/tujuan-kirim-download-template', [MasterTujuanKirimController::class, 'downloadTemplate'])
            ->name('tujuan-kirim.download-template')
            ->middleware('can:master-tujuan-kirim-view');

        Route::get('master/tujuan-kirim-import', [MasterTujuanKirimController::class, 'showImport'])
            ->name('tujuan-kirim.import')
            ->middleware('can:master-tujuan-kirim-create');

        Route::post('master/tujuan-kirim-import', [MasterTujuanKirimController::class, 'import'])
            ->name('tujuan-kirim.import.process')
            ->middleware('can:master-tujuan-kirim-create');

        // 📤 Tujuan Kirim - Export CSV (BEFORE resource routes)
        Route::get('master/tujuan-kirim/export', [MasterTujuanKirimController::class, 'export'])
            ->name('tujuan-kirim.export')
            ->middleware('can:master-tujuan-kirim-view');

        // �📦 Tujuan Kirim (Shipping Destination) Management with permissions
        Route::resource('master/tujuan-kirim', \App\Http\Controllers\MasterTujuanKirimController::class)
            ->names([
                'index' => 'tujuan-kirim.index',
                'create' => 'tujuan-kirim.create',
                'store' => 'tujuan-kirim.store',
                'show' => 'tujuan-kirim.show',
                'edit' => 'tujuan-kirim.edit',
                'update' => 'tujuan-kirim.update',
                'destroy' => 'tujuan-kirim.destroy',
            ])
            ->parameters(['tujuan-kirim' => 'tujuanKirim'])
            ->middleware([
                'index' => 'can:master-tujuan-kirim-view',
                'create' => 'can:master-tujuan-kirim-create',
                'store' => 'can:master-tujuan-kirim-create',
                'show' => 'can:master-tujuan-kirim-view',
                'edit' => 'can:master-tujuan-kirim-update',
                'update' => 'can:master-tujuan-kirim-update',
                'destroy' => 'can:master-tujuan-kirim-delete',
            ]);

        // 🏢 Vendor Kontainer Sewa Management with permissions
        Route::resource('master/vendor-kontainer-sewa', \App\Http\Controllers\VendorKontainerSewaController::class)
            ->names([
                'index' => 'vendor-kontainer-sewa.index',
                'create' => 'vendor-kontainer-sewa.create',
                'store' => 'vendor-kontainer-sewa.store',
                'show' => 'vendor-kontainer-sewa.show',
                'edit' => 'vendor-kontainer-sewa.edit',
                'update' => 'vendor-kontainer-sewa.update',
                'destroy' => 'vendor-kontainer-sewa.destroy',
            ])
            ->parameters(['vendor-kontainer-sewa' => 'vendorKontainerSewa'])
            ->middleware([
                'index' => 'can:vendor-kontainer-sewa-view',
                'create' => 'can:vendor-kontainer-sewa-create',
                'store' => 'can:vendor-kontainer-sewa-create',
                'show' => 'can:vendor-kontainer-sewa-view',
                'edit' => 'can:vendor-kontainer-sewa-edit',
                'update' => 'can:vendor-kontainer-sewa-edit',
                'destroy' => 'can:vendor-kontainer-sewa-delete',
            ]);

        Route::resource('master/vendor-invoice', \App\Http\Controllers\VendorInvoiceController::class)
            ->names([
                'index' => 'vendor-invoice.index',
                'create' => 'vendor-invoice.create',
                'store' => 'vendor-invoice.store',
                'show' => 'vendor-invoice.show',
                'edit' => 'vendor-invoice.edit',
                'update' => 'vendor-invoice.update',
                'destroy' => 'vendor-invoice.destroy',
            ])
            ->parameters(['vendor-invoice' => 'vendorInvoice'])
            ->middleware([
                'index' => 'can:vendor-invoice-view',
                'create' => 'can:vendor-invoice-create',
                'store' => 'can:vendor-invoice-create',
                'show' => 'can:vendor-invoice-view',
                'edit' => 'can:vendor-invoice-edit',
                'update' => 'can:vendor-invoice-edit',
                'destroy' => 'can:vendor-invoice-delete',
            ]);

        // 🚢 Pergerakan Kapal Management with permissions
        Route::resource('pergerakan-kapal', \App\Http\Controllers\PergerakanKapalController::class)
            ->names([
                'index' => 'pergerakan-kapal.index',
                'create' => 'pergerakan-kapal.create',
                'store' => 'pergerakan-kapal.store',
                'show' => 'pergerakan-kapal.show',
                'edit' => 'pergerakan-kapal.edit',
                'update' => 'pergerakan-kapal.update',
                'destroy' => 'pergerakan-kapal.destroy',
            ])
            ->parameters(['pergerakan-kapal' => 'pergerakanKapal'])
            ->middleware([
                'index' => 'can:pergerakan-kapal-view',
                'create' => 'can:pergerakan-kapal-create',
                'store' => 'can:pergerakan-kapal-create',
                'show' => 'can:pergerakan-kapal-view',
                'edit' => 'can:pergerakan-kapal-update',
                'update' => 'can:pergerakan-kapal-update',
                'destroy' => 'can:pergerakan-kapal-delete',
            ]);

        // API untuk generate voyage number
        Route::get('api/pergerakan-kapal/generate-voyage', [\App\Http\Controllers\PergerakanKapalController::class, 'generateVoyageNumber'])
            ->name('api.pergerakan-kapal.generate-voyage')
            ->middleware('can:pergerakan-kapal-create');

        // Additional routes for pergerakan kapal
        Route::patch('pergerakan-kapal/{pergerakanKapal}/approve', [\App\Http\Controllers\PergerakanKapalController::class, 'approve'])
            ->name('pergerakan-kapal.approve')
            ->middleware('can:pergerakan-kapal-approve');

        Route::get('pergerakan-kapal/print', [\App\Http\Controllers\PergerakanKapalController::class, 'print'])
            ->name('pergerakan-kapal.print')
            ->middleware('can:pergerakan-kapal-print');

        Route::get('pergerakan-kapal/export', [\App\Http\Controllers\PergerakanKapalController::class, 'export'])
            ->name('pergerakan-kapal.export')
            ->middleware('can:pergerakan-kapal-export');
    });

    // ═══════════════════════════════════════════════════════════════════════
    //  ORDER MANAGEMENT ROUTES
    // ═══════════════════════════════════════════════════════════════════════

    Route::middleware(['auth'])->group(function () {
        // Order Data Management Routes (formerly approval)
        Route::prefix('orders/approval')->name('orders.approval.')->group(function () {
            Route::get('/', [OrderDataManagementController::class, 'index'])->name('index');
        });

        // Order Template Download Route
        Route::get('orders/download-template', [OrderController::class, 'downloadTemplate'])
            ->name('orders.download.template')
            ->middleware('can:order-view');

        // 📋 Order Management with permissions - Separate routes to avoid middleware conflicts
        Route::get('orders', [OrderController::class, 'index'])
            ->name('orders.index')
            ->middleware('can:order-view');

        Route::get('orders/create', [OrderController::class, 'create'])
            ->name('orders.create')
            ->middleware('can:order-create');

        Route::post('orders', [OrderController::class, 'store'])
            ->name('orders.store')
            ->middleware('can:order-create');

        Route::get('orders/{order}', [OrderController::class, 'show'])
            ->name('orders.show')
            ->middleware('can:order-view');

        Route::get('orders/{order}/edit', [OrderController::class, 'edit'])
            ->name('orders.edit')
            ->middleware('can:order-update');

        Route::put('orders/{order}', [OrderController::class, 'update'])
            ->name('orders.update')
            ->middleware('can:order-update');

        Route::patch('orders/{order}', [OrderController::class, 'update'])
            ->name('orders.update')
            ->middleware('can:order-update');

        Route::delete('orders/{order}', [OrderController::class, 'destroy'])
            ->name('orders.destroy')
            ->middleware('can:order-delete');

        // Notification Routes
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('mark-as-read');
            Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
            Route::delete('/clear-all', [NotificationController::class, 'clearAll'])->name('clear-all');
            Route::get('/unread-count', [NotificationController::class, 'getUnreadCount'])->name('unread-count');
        });

        // AJAX route for generating order number
        Route::post('/orders/generate-number', [OrderController::class, 'generateOrderNumber'])
            ->name('orders.generate-number')
            ->middleware('can:order-create');

        // 📋 Orders Batam Management
        Route::get('orders-batam/download-template', [\App\Http\Controllers\OrderBatamController::class, 'downloadTemplate'])
            ->name('orders-batam.download.template')
            ->middleware('can:order-batam-view');

        Route::get('orders-batam/approval', [\App\Http\Controllers\OrderBatamController::class, 'approval'])
            ->name('orders-batam.approval.index')
            ->middleware('can:order-batam-view');

        Route::get('orders-batam', [\App\Http\Controllers\OrderBatamController::class, 'index'])
            ->name('orders-batam.index')
            ->middleware('can:order-batam-view');

        Route::get('orders-batam/create', [\App\Http\Controllers\OrderBatamController::class, 'create'])
            ->name('orders-batam.create')
            ->middleware('can:order-batam-create');

        Route::post('orders-batam', [\App\Http\Controllers\OrderBatamController::class, 'store'])
            ->name('orders-batam.store')
            ->middleware('can:order-batam-create');

        Route::get('orders-batam/{orderBatam}', [\App\Http\Controllers\OrderBatamController::class, 'show'])
            ->name('orders-batam.show')
            ->middleware('can:order-batam-view');

        Route::get('orders-batam/{orderBatam}/edit', [\App\Http\Controllers\OrderBatamController::class, 'edit'])
            ->name('orders-batam.edit')
            ->middleware('can:order-batam-update');

        Route::put('orders-batam/{orderBatam}', [\App\Http\Controllers\OrderBatamController::class, 'update'])
            ->name('orders-batam.update')
            ->middleware('can:order-batam-update');

        Route::patch('orders-batam/{orderBatam}', [\App\Http\Controllers\OrderBatamController::class, 'update'])
            ->name('orders-batam.update')
            ->middleware('can:order-batam-update');

        Route::delete('orders-batam/{orderBatam}', [\App\Http\Controllers\OrderBatamController::class, 'destroy'])
            ->name('orders-batam.destroy')
            ->middleware('can:order-batam-delete');

        // 📋 Surat Jalan Batam Management
        Route::get('surat-jalan-batam', [\App\Http\Controllers\SuratJalanBatamController::class, 'index'])
            ->name('surat-jalan-batam.index')
            ->middleware('can:surat-jalan-batam-view');

        Route::get('surat-jalan-batam/select-order', [\App\Http\Controllers\SuratJalanBatamController::class, 'selectOrder'])
            ->name('surat-jalan-batam.select-order')
            ->middleware('can:surat-jalan-batam-view');

        Route::get('surat-jalan-batam/create', [\App\Http\Controllers\SuratJalanBatamController::class, 'create'])
            ->name('surat-jalan-batam.create')
            ->middleware('can:surat-jalan-batam-create');

        Route::post('surat-jalan-batam', [\App\Http\Controllers\SuratJalanBatamController::class, 'store'])
            ->name('surat-jalan-batam.store')
            ->middleware('can:surat-jalan-batam-create');

        Route::post('surat-jalan-batam/store-bulk', [\App\Http\Controllers\SuratJalanBatamController::class, 'storeBulk'])
            ->name('surat-jalan-batam.store-bulk')
            ->middleware('can:surat-jalan-batam-create');

        Route::get('surat-jalan-batam/{id}', [\App\Http\Controllers\SuratJalanBatamController::class, 'show'])
            ->name('surat-jalan-batam.show')
            ->middleware('can:surat-jalan-batam-view');

        Route::get('surat-jalan-batam/{id}/edit', [\App\Http\Controllers\SuratJalanBatamController::class, 'edit'])
            ->name('surat-jalan-batam.edit')
            ->middleware('can:surat-jalan-batam-update');

        Route::put('surat-jalan-batam/{id}', [\App\Http\Controllers\SuratJalanBatamController::class, 'update'])
            ->name('surat-jalan-batam.update')
            ->middleware('can:surat-jalan-batam-update');

        Route::delete('surat-jalan-batam/{id}', [\App\Http\Controllers\SuratJalanBatamController::class, 'destroy'])
            ->name('surat-jalan-batam.destroy')
            ->middleware('can:surat-jalan-batam-delete');

        Route::post('surat-jalan-batam/{id}/update-status', [\App\Http\Controllers\SuratJalanBatamController::class, 'updateStatus'])
            ->name('surat-jalan-batam.update-status')
            ->middleware('can:surat-jalan-batam-approve');

        Route::get('surat-jalan-batam/{id}/print', [\App\Http\Controllers\SuratJalanBatamController::class, 'print'])
            ->name('surat-jalan-batam.print')
            ->middleware('can:surat-jalan-batam-print');

        Route::get('surat-jalan-batam/{id}/print-memo', [\App\Http\Controllers\SuratJalanBatamController::class, 'printMemo'])
            ->name('surat-jalan-batam.print-memo')
            ->middleware('can:surat-jalan-batam-print');

        Route::get('surat-jalan-batam/{id}/print-preprinted', [\App\Http\Controllers\SuratJalanBatamController::class, 'printPreprinted'])
            ->name('surat-jalan-batam.print-preprinted')
            ->middleware('can:surat-jalan-batam-print');

        Route::post('surat-jalan-batam/generate-number', [\App\Http\Controllers\SuratJalanBatamController::class, 'generateSuratJalanBatamNumber'])
            ->name('surat-jalan-batam.generate-number')
            ->middleware('can:surat-jalan-batam-create');

        // 🚛 SURAT JALAN TARIK KOSONG BATAM
        Route::get('surat-jalan-tarik-kosong-batam', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'index'])
            ->name('surat-jalan-tarik-kosong-batam.index')
            ->middleware('can:surat-jalan-tarik-kosong-batam-view');
        Route::get('surat-jalan-tarik-kosong-batam/create', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'create'])
            ->name('surat-jalan-tarik-kosong-batam.create')
            ->middleware('can:surat-jalan-tarik-kosong-batam-create');
        Route::post('surat-jalan-tarik-kosong-batam', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'store'])
            ->name('surat-jalan-tarik-kosong-batam.store')
            ->middleware('can:surat-jalan-tarik-kosong-batam-create');
        Route::post('surat-jalan-tarik-kosong-batam/store-bulk', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'storeBulk'])
            ->name('surat-jalan-tarik-kosong-batam.store-bulk')
            ->middleware('can:surat-jalan-tarik-kosong-batam-create');
        Route::post('surat-jalan-tarik-kosong-batam/check-container-sizes', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'checkContainerSizes'])
            ->name('surat-jalan-tarik-kosong-batam.check-container-sizes')
            ->middleware('can:surat-jalan-tarik-kosong-batam-view');
        Route::get('surat-jalan-tarik-kosong-batam/{id}', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'show'])
            ->name('surat-jalan-tarik-kosong-batam.show')
            ->middleware('can:surat-jalan-tarik-kosong-batam-view');
        Route::get('surat-jalan-tarik-kosong-batam/{id}/edit', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'edit'])
            ->name('surat-jalan-tarik-kosong-batam.edit')
            ->middleware('can:surat-jalan-tarik-kosong-batam-update');
        Route::put('surat-jalan-tarik-kosong-batam/{id}', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'update'])
            ->name('surat-jalan-tarik-kosong-batam.update')
            ->middleware('can:surat-jalan-tarik-kosong-batam-update');
        Route::delete('surat-jalan-tarik-kosong-batam/{id}', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'destroy'])
            ->name('surat-jalan-tarik-kosong-batam.destroy')
            ->middleware('can:surat-jalan-tarik-kosong-batam-delete');
        Route::get('surat-jalan-tarik-kosong-batam/{id}/print', [\App\Http\Controllers\SuratJalanTarikKosongBatamController::class, 'print'])
            ->name('surat-jalan-tarik-kosong-batam.print')
            ->middleware('can:surat-jalan-tarik-kosong-batam-print');

        // 🚚 LANGSIR BATAM
        Route::get('langsir-batam', [\App\Http\Controllers\LangsirBatamController::class, 'index'])
            ->name('langsir-batam.index')
            ->middleware('can:langsir-batam-view');
        Route::get('langsir-batam/api/container-manifest-history', [\App\Http\Controllers\LangsirBatamController::class, 'getContainerManifestHistory'])
            ->name('langsir-batam.api.manifest-history')
            ->middleware('can:langsir-batam-view');
        Route::get('langsir-batam/create', [\App\Http\Controllers\LangsirBatamController::class, 'create'])
            ->name('langsir-batam.create')
            ->middleware('can:langsir-batam-create');
        Route::post('langsir-batam', [\App\Http\Controllers\LangsirBatamController::class, 'store'])
            ->name('langsir-batam.store')
            ->middleware('can:langsir-batam-create');
        Route::post('langsir-batam/store-bulk', [\App\Http\Controllers\LangsirBatamController::class, 'storeBulk'])
            ->name('langsir-batam.store-bulk')
            ->middleware('can:langsir-batam-create');
        Route::post('langsir-batam/bulk-delete', [\App\Http\Controllers\LangsirBatamController::class, 'bulkDelete'])
            ->name('langsir-batam.bulk-delete')
            ->middleware('can:langsir-batam-delete');
        Route::get('langsir-batam/{id}', [\App\Http\Controllers\LangsirBatamController::class, 'show'])
            ->name('langsir-batam.show')
            ->middleware('can:langsir-batam-view');
        Route::get('langsir-batam/{id}/edit', [\App\Http\Controllers\LangsirBatamController::class, 'edit'])
            ->name('langsir-batam.edit')
            ->middleware('can:langsir-batam-update');
        Route::put('langsir-batam/{id}', [\App\Http\Controllers\LangsirBatamController::class, 'update'])
            ->name('langsir-batam.update')
            ->middleware('can:langsir-batam-update');
        Route::delete('langsir-batam/{id}', [\App\Http\Controllers\LangsirBatamController::class, 'destroy'])
            ->name('langsir-batam.destroy')
            ->middleware('can:langsir-batam-delete');

        // 🏗️ TAGIHAN LOLO BATAM
        Route::get('tagihan-lolo-batam-v2/rincian/template', [\App\Http\Controllers\TagihanLoloBatamV2Controller::class, 'templateItems'])
            ->name('tagihan-lolo-batam-v2.items.template')->middleware('can:tagihan-lolo-batam-v2-create');
        Route::post('tagihan-lolo-batam-v2/rincian/import', [\App\Http\Controllers\TagihanLoloBatamV2Controller::class, 'importItems'])
            ->name('tagihan-lolo-batam-v2.items.import')->middleware('can:tagihan-lolo-batam-v2-create');
        Route::get('tagihan-lolo-batam-v2/api/kontainers', [\App\Http\Controllers\TagihanLoloBatamV2Controller::class, 'searchKontainers'])
            ->name('tagihan-lolo-batam-v2.kontainers')
            ->middleware('can:tagihan-lolo-batam-v2-view');
        Route::get('tagihan-lolo-batam-v2/{tagihan}/print', [\App\Http\Controllers\TagihanLoloBatamV2Controller::class, 'print'])
            ->name('tagihan-lolo-batam-v2.print')->middleware('can:tagihan-lolo-batam-v2-print');
        Route::resource('tagihan-lolo-batam-v2', \App\Http\Controllers\TagihanLoloBatamV2Controller::class)
            ->parameters(['tagihan-lolo-batam-v2' => 'tagihan'])
            ->middlewareFor(['index', 'show'], 'can:tagihan-lolo-batam-v2-view')
            ->middlewareFor(['create', 'store'], 'can:tagihan-lolo-batam-v2-create')
            ->middlewareFor(['edit', 'update'], 'can:tagihan-lolo-batam-v2-update')
            ->middlewareFor('destroy', 'can:tagihan-lolo-batam-v2-delete');

        Route::get('tagihan-lolo-batam/export', [\App\Http\Controllers\TagihanLoloBatamController::class, 'export'])
            ->name('tagihan-lolo-batam.export')
            ->middleware('can:tagihan-lolo-batam-export');
        Route::get('tagihan-lolo-batam/api/pending-lolo', [\App\Http\Controllers\TagihanLoloBatamController::class, 'getPendingLolo'])
            ->name('tagihan-lolo-batam.api.pending-lolo')
            ->middleware('can:tagihan-lolo-batam-view');
        Route::patch('tagihan-lolo-batam/operator/{sumber}/{id}', [\App\Http\Controllers\TagihanLoloBatamController::class, 'updateOperator'])
            ->name('tagihan-lolo-batam.operator.update');
        Route::get('tagihan-lolo-batam/{tagihanLoloBatam}/print', [\App\Http\Controllers\TagihanLoloBatamController::class, 'print'])
            ->name('tagihan-lolo-batam.print')
            ->middleware('can:tagihan-lolo-batam-print');
        Route::resource('tagihan-lolo-batam', \App\Http\Controllers\TagihanLoloBatamController::class)->parameters([
            'tagihan-lolo-batam' => 'tagihanLoloBatam',
        ])->names([
            'index' => 'tagihan-lolo-batam.index',
            'create' => 'tagihan-lolo-batam.create',
            'store' => 'tagihan-lolo-batam.store',
            'show' => 'tagihan-lolo-batam.show',
            'edit' => 'tagihan-lolo-batam.edit',
            'update' => 'tagihan-lolo-batam.update',
            'destroy' => 'tagihan-lolo-batam.destroy',
        ]);

        // 📋 PRANOTA LOLO BATAM
        Route::get('pranota-lolo-batam/export', [\App\Http\Controllers\PranotaLoloBatamController::class, 'export'])
            ->name('pranota-lolo-batam.export')
            ->middleware('can:pranota-lolo-batam-export');
        Route::get('pranota-lolo-batam/{pranotaLoloBatam}/print', [\App\Http\Controllers\PranotaLoloBatamController::class, 'print'])
            ->name('pranota-lolo-batam.print')
            ->middleware('can:pranota-lolo-batam-print');
        Route::resource('pranota-lolo-batam', \App\Http\Controllers\PranotaLoloBatamController::class)->parameters([
            'pranota-lolo-batam' => 'pranotaLoloBatam',
        ])->names([
            'index' => 'pranota-lolo-batam.index',
            'create' => 'pranota-lolo-batam.create',
            'store' => 'pranota-lolo-batam.store',
            'show' => 'pranota-lolo-batam.show',
            'edit' => 'pranota-lolo-batam.edit',
            'update' => 'pranota-lolo-batam.update',
            'destroy' => 'pranota-lolo-batam.destroy',
        ]);

        Route::post('/orders-batam/generate-number', [\App\Http\Controllers\OrderBatamController::class, 'generateOrderBatamNumber'])
            ->name('orders-batam.generate-number')
            ->middleware('can:order-batam-create');

        // 📊 Outstanding Orders Management with permissions
        Route::prefix('outstanding')->name('outstanding.')->middleware('can:order-view')->group(function () {
            Route::get('/', [OutstandingController::class, 'index'])->name('index');
            Route::get('/stats', [OutstandingController::class, 'getStats'])->name('stats');
            Route::get('/status/{status}', [OutstandingController::class, 'byStatus'])->name('by-status');
            Route::get('/{order}/details', [OutstandingController::class, 'getOrderDetails'])->name('details');
            Route::post('/{order}/process', [OutstandingController::class, 'processUnits'])
                ->name('process')
                ->middleware('can:order-update');
            Route::get('/export', [OutstandingController::class, 'export'])->name('export');
        });

        // ═══════════════════════════════════════════════════════════════════════
        // 🔍 APPROVAL ORDER ROUTES
        // ═══════════════════════════════════════════════════════════════════════

        Route::prefix('approval-order')->name('approval-order.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ApprovalOrderController::class, 'index'])
                ->name('index')
                ->middleware('can:approval-order-view');

            Route::get('/create', [\App\Http\Controllers\ApprovalOrderController::class, 'create'])
                ->name('create')
                ->middleware('can:approval-order-create');

            Route::post('/', [\App\Http\Controllers\ApprovalOrderController::class, 'store'])
                ->name('store')
                ->middleware('can:approval-order-create');

            Route::get('/{id}', [\App\Http\Controllers\ApprovalOrderController::class, 'show'])
                ->name('show')
                ->middleware('can:approval-order-view');

            Route::get('/{id}/edit', [\App\Http\Controllers\ApprovalOrderController::class, 'edit'])
                ->name('edit')
                ->middleware('can:approval-order-update');

            Route::put('/{id}', [\App\Http\Controllers\ApprovalOrderController::class, 'update'])
                ->name('update')
                ->middleware('can:approval-order-update');

            Route::delete('/{id}', [\App\Http\Controllers\ApprovalOrderController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:approval-order-delete');

            Route::post('/{id}/approve', [\App\Http\Controllers\ApprovalOrderController::class, 'approve'])
                ->name('approve')
                ->middleware('can:approval-order-approve');

            Route::post('/{id}/reject', [\App\Http\Controllers\ApprovalOrderController::class, 'reject'])
                ->name('reject')
                ->middleware('can:approval-order-reject');

            Route::post('/update-tanda-terima', [\App\Http\Controllers\ApprovalOrderController::class, 'updateTandaTerima'])
                ->name('update-tanda-terima')
                ->middleware('can:approval-order-update');
        });

        // ═══════════════════════════════════════════════════════════════════════
        // 📋 SURAT JALAN MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Surat Jalan Order Selection
        Route::get('/surat-jalan/select-order', [\App\Http\Controllers\SuratJalanController::class, 'selectOrder'])
            ->name('surat-jalan.select-order')
            ->middleware('can:surat-jalan-create');

        // Surat Jalan Without Order
        Route::get('/surat-jalan/create-without-order', [\App\Http\Controllers\SuratJalanController::class, 'createWithoutOrder'])
            ->name('surat-jalan.create-without-order')
            ->middleware('can:surat-jalan-create');

        // Store Surat Jalan Without Order
        Route::post('/surat-jalan/store-without-order', [\App\Http\Controllers\SuratJalanController::class, 'storeWithoutOrder'])
            ->name('surat-jalan.store-without-order')
            ->middleware('can:surat-jalan-create');

        // Surat Jalan Management with permissions - Separate routes to avoid middleware conflicts
        // Export Surat Jalan (Excel)
        Route::get('surat-jalan/export', [\App\Http\Controllers\SuratJalanController::class, 'exportExcel'])
            ->name('surat-jalan.export')
            ->middleware('can:surat-jalan-export');

        Route::get('surat-jalan', [\App\Http\Controllers\SuratJalanController::class, 'index'])
            ->name('surat-jalan.index')
            ->middleware('can:surat-jalan-view');

        Route::post('pembatalan-surat-jalan/{pembatalan}/sync-to-coa', [\App\Http\Controllers\PembatalanSuratJalanController::class, 'syncToCoa'])->name('pembatalan-surat-jalan.sync-to-coa');
        Route::resource('pembatalan-surat-jalan', \App\Http\Controllers\PembatalanSuratJalanController::class);

        Route::get('surat-jalan/create', [\App\Http\Controllers\SuratJalanController::class, 'create'])
            ->name('surat-jalan.create')
            ->middleware('can:surat-jalan-create');

        Route::post('surat-jalan', [\App\Http\Controllers\SuratJalanController::class, 'store'])
            ->name('surat-jalan.store')
            ->middleware('can:surat-jalan-create');

        Route::get('surat-jalan/{suratJalan}', [\App\Http\Controllers\SuratJalanController::class, 'show'])
            ->name('surat-jalan.show')
            ->middleware('can:surat-jalan-view');

        Route::get('surat-jalan/{suratJalan}/edit', [\App\Http\Controllers\SuratJalanController::class, 'edit'])
            ->name('surat-jalan.edit')
            ->middleware('can:surat-jalan-update');

        Route::put('surat-jalan/{suratJalan}', [\App\Http\Controllers\SuratJalanController::class, 'update'])
            ->name('surat-jalan.update')
            ->middleware('can:surat-jalan-update');

        Route::patch('surat-jalan/{suratJalan}', [\App\Http\Controllers\SuratJalanController::class, 'update'])
            ->name('surat-jalan.update')
            ->middleware('can:surat-jalan-update');

        Route::delete('surat-jalan/{suratJalan}', [\App\Http\Controllers\SuratJalanController::class, 'destroy'])
            ->name('surat-jalan.destroy')
            ->middleware('can:surat-jalan-delete');

        // AJAX route for generating surat jalan number
        Route::get('/surat-jalan/generate-nomor', [\App\Http\Controllers\SuratJalanController::class, 'generateNomorSuratJalan'])
            ->name('surat-jalan.generate-nomor')
            ->middleware('can:surat-jalan-create');

        // Print surat jalan
        Route::get('/surat-jalan/{suratJalan}/print', [\App\Http\Controllers\SuratJalanController::class, 'print'])
            ->name('surat-jalan.print')
            ->middleware('can:surat-jalan-view');

        // Download PDF surat jalan
        Route::get('/surat-jalan/{suratJalan}/download', [\App\Http\Controllers\SuratJalanController::class, 'downloadPdf'])
            ->name('surat-jalan.download')
            ->middleware('can:surat-jalan-view');

        // Print memo for surat jalan
        Route::get('/surat-jalan/{suratJalan}/print-memo', [\App\Http\Controllers\SuratJalanController::class, 'printMemo'])
            ->name('surat-jalan.print-memo')
            ->middleware('can:surat-jalan-view');

        // Print preprinted surat jalan
        Route::get('/surat-jalan/{suratJalan}/print-preprinted', [\App\Http\Controllers\SuratJalanController::class, 'printPreprinted'])
            ->name('surat-jalan.print-preprinted')
            ->middleware('can:surat-jalan-view');

        // ═══════════════════════════════════════════════════════════════════════
        // APPROVAL SURAT JALAN ROUTES
        // ═══════════════════════════════════════════════════════════════════════

        Route::prefix('approval-surat-jalan')->name('approval-surat-jalan.')->group(function () {
            Route::get('/', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'index'])
                ->name('index')
                ->middleware('can:approval-surat-jalan-view');

            Route::get('/create', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'create'])
                ->name('create')
                ->middleware('can:approval-surat-jalan-create');

            Route::post('/', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'store'])
                ->name('store')
                ->middleware('can:approval-surat-jalan-create');

            Route::get('/{id}', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'show'])
                ->name('show')
                ->middleware('can:approval-surat-jalan-view');

            Route::get('/{id}/edit', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'edit'])
                ->name('edit')
                ->middleware('can:approval-surat-jalan-update');

            Route::put('/{id}', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'update'])
                ->name('update')
                ->middleware('can:approval-surat-jalan-update');

            Route::delete('/{id}', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:approval-surat-jalan-delete');

            Route::post('/{id}/approve', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'approve'])
                ->name('approve')
                ->middleware('can:approval-surat-jalan-approve');

            Route::post('/{id}/reject', [\App\Http\Controllers\ApprovalSuratJalanController::class, 'reject'])
                ->name('reject')
                ->middleware('can:approval-surat-jalan-reject');
        });

        // =============================
        // UANG JALAN MANAGEMENT ROUTES
        // =============================

        // Uang Jalan Batam Management
        Route::get('uang-jalan-batam/select-surat-jalan', [\App\Http\Controllers\UangJalanBatamController::class, 'selectSuratJalan'])
            ->name('uang-jalan-batam.select-surat-jalan')
            ->middleware('can:uang-jalan-batam-create');
        Route::resource('uang-jalan-batam', \App\Http\Controllers\UangJalanBatamController::class)->middleware([
            'index' => 'can:uang-jalan-batam-view',
            'create' => 'can:uang-jalan-batam-create',
            'store' => 'can:uang-jalan-batam-create',
            'show' => 'can:uang-jalan-batam-view',
            'edit' => 'can:uang-jalan-batam-update',
            'update' => 'can:uang-jalan-batam-update',
            'destroy' => 'can:uang-jalan-batam-delete',
        ]);

        // Uang Jalan Management with permissions
        // Custom route untuk select surat jalan
        Route::get('uang-jalan/select-surat-jalan', [\App\Http\Controllers\UangJalanController::class, 'selectSuratJalan'])
            ->name('uang-jalan.select-surat-jalan')
            ->middleware('can:uang-jalan-create');

        // Alias route untuk select surat jalan penyesuaian (penambahan/pengurangan UJ)
        Route::get('uang-jalan/select-surat-jalan-penyesuaian', [\App\Http\Controllers\UangJalanController::class, 'selectSuratJalan'])
            ->name('uang-jalan.select-surat-jalan-penyesuaian')
            ->middleware('can:uang-jalan-create');

        // Export Uang Jalan (Excel)
        Route::get('uang-jalan/export', [\App\Http\Controllers\UangJalanController::class, 'exportExcel'])
            ->name('uang-jalan.export')
            ->middleware('can:uang-jalan-export');

        Route::get('uang-jalan/approval', [\App\Http\Controllers\UangJalanApprovalController::class, 'index'])
            ->name('uang-jalan.approval.index')
            ->middleware('can:uang-jalan-approve');
        Route::post('uang-jalan/approval/{pengajuan}/approve', [\App\Http\Controllers\UangJalanApprovalController::class, 'approve'])
            ->name('uang-jalan.approval.approve')
            ->middleware('can:uang-jalan-approve');
        Route::post('uang-jalan/approval/{pengajuan}/reject', [\App\Http\Controllers\UangJalanApprovalController::class, 'reject'])
            ->name('uang-jalan.approval.reject')
            ->middleware('can:uang-jalan-approve');

        Route::resource('uang-jalan', \App\Http\Controllers\UangJalanController::class)
            ->middleware([
                'index' => 'can:uang-jalan-view',
                'create' => 'can:uang-jalan-create',
                'store' => 'can:uang-jalan-create',
                'show' => 'can:uang-jalan-view',
                'edit' => 'can:uang-jalan-update',
                'update' => 'can:uang-jalan-update',
                'destroy' => 'can:uang-jalan-delete',
            ]);

        // Uang Jalan Adjustment Routes (Penambahan/Pengurangan)
        Route::prefix('uang-jalan')->name('uang-jalan.')->group(function () {
            Route::get('adjustment/get-first-uang-jalan', [\App\Http\Controllers\UangJalanController::class, 'getFirstUangJalanForAdjustment'])
                ->name('adjustment.get-first-uang-jalan')
                ->middleware('can:uang-jalan-create');

            Route::get('adjustment/select-surat-jalan', [\App\Http\Controllers\UangJalanController::class, 'selectSuratJalanAdjustment'])
                ->name('adjustment.select-surat-jalan')
                ->middleware('can:uang-jalan-create');

            Route::get('adjustment/select-uang-jalan', [\App\Http\Controllers\UangJalanController::class, 'selectUangJalanAdjustment'])
                ->name('adjustment.select-uang-jalan')
                ->middleware('can:uang-jalan-create');

            Route::get('adjustment/create', [\App\Http\Controllers\UangJalanController::class, 'createAdjustment'])
                ->name('adjustment.create')
                ->middleware('can:uang-jalan-create');

            Route::post('adjustment/store', [\App\Http\Controllers\UangJalanController::class, 'storeAdjustment'])
                ->name('adjustment.store')
                ->middleware('can:uang-jalan-create');
        });

        // Uang Jalan Bongkaran Management
        Route::get('uang-jalan-bongkaran/select-surat-jalan-bongkaran', [\App\Http\Controllers\UangJalanBongkaranController::class, 'selectSuratJalanBongkaran'])
            ->name('uang-jalan-bongkaran.select-surat-jalan-bongkaran')
            ->middleware('can:uang-jalan-bongkaran-create');

        Route::resource('uang-jalan-bongkaran', \App\Http\Controllers\UangJalanBongkaranController::class)
            ->middleware([
                'index' => 'can:uang-jalan-bongkaran-view',
                'create' => 'can:uang-jalan-bongkaran-create',
                'store' => 'can:uang-jalan-bongkaran-create',
                'show' => 'can:uang-jalan-bongkaran-view',
                'edit' => 'can:uang-jalan-bongkaran-update',
                'update' => 'can:uang-jalan-bongkaran-update',
                'destroy' => 'can:uang-jalan-bongkaran-delete',
            ]);

        // ====================================
        // PRANOTA UANG JALAN MANAGEMENT ROUTES
        // ====================================

        // Pranota Uang Jalan Management with permissions
        // Export Pranota Uang Jalan
        Route::get('pranota-uang-jalan/export', [\App\Http\Controllers\PranotaSuratJalanController::class, 'exportExcel'])
            ->name('pranota-uang-jalan.export')
            ->middleware('can:pranota-uang-jalan-export');

        Route::post('pranota-uang-jalan/{pranotaUangJalan}/update-total', [\App\Http\Controllers\PranotaSuratJalanController::class, 'updateTotal'])
            ->name('pranota-uang-jalan.update-total')
            ->middleware('can:pranota-uang-jalan-update');

        Route::patch('pranota-uang-jalan/{pranotaUangJalan}/update-date', [\App\Http\Controllers\PranotaSuratJalanController::class, 'updateDate'])
            ->name('pranota-uang-jalan.update-date')
            ->middleware('can:pranota-uang-jalan-update');

        Route::post('pranota-uang-jalan/{pranotaUangJalan}/remove-uang-jalan/{uangJalan}', [\App\Http\Controllers\PranotaSuratJalanController::class, 'removeUangJalan'])
            ->name('pranota-uang-jalan.remove-uang-jalan')
            ->middleware('can:pranota-uang-jalan-update');

        Route::post('pranota-uang-jalan/{pranotaUangJalan}/add-uang-jalan', [\App\Http\Controllers\PranotaSuratJalanController::class, 'addUangJalan'])
            ->name('pranota-uang-jalan.add-uang-jalan')
            ->middleware('can:pranota-uang-jalan-update');

        Route::resource('pranota-uang-jalan', \App\Http\Controllers\PranotaSuratJalanController::class)
            ->middleware([
                'index' => 'can:pranota-uang-jalan-view',
                'create' => 'can:pranota-uang-jalan-create',
                'store' => 'can:pranota-uang-jalan-create',
                'show' => 'can:pranota-uang-jalan-view',
                'edit' => 'can:pranota-uang-jalan-update',
                'update' => 'can:pranota-uang-jalan-update',
                'destroy' => 'can:pranota-uang-jalan-delete',
            ]);

        // Pranota Uang Jalan Batam
        Route::get('pranota-uang-jalan-batam/{pranotaUangJalanBatam}/print', [\App\Http\Controllers\PranotaUangJalanBatamController::class, 'print'])
            ->name('pranota-uang-jalan-batam.print')
            ->middleware('can:pranota-uang-jalan-batam-view');

        Route::resource('pranota-uang-jalan-batam', \App\Http\Controllers\PranotaUangJalanBatamController::class)
            ->middleware([
                'index' => 'can:pranota-uang-jalan-batam-view',
                'create' => 'can:pranota-uang-jalan-batam-create',
                'store' => 'can:pranota-uang-jalan-batam-create',
                'show' => 'can:pranota-uang-jalan-batam-view',
                'edit' => 'can:pranota-uang-jalan-batam-update',
                'update' => 'can:pranota-uang-jalan-batam-update',
                'destroy' => 'can:pranota-uang-jalan-batam-delete',
            ]);

        Route::get('pranota-uang-rit-batam/select-date', [\App\Http\Controllers\PranotaUangRitBatamController::class, 'selectDate'])
            ->name('pranota-uang-rit-batam.select-date')
            ->middleware('can:pranota-uang-rit-batam-create');

        Route::resource('pranota-uang-rit-batam', \App\Http\Controllers\PranotaUangRitBatamController::class);

        // Gaji Supir Batam
        Route::get('gaji-supir-batam/calculate', [\App\Http\Controllers\GajiSupirBatamController::class, 'calculate'])
            ->name('gaji-supir-batam.calculate')
            ->middleware('can:gaji-supir-batam-view');
        Route::get('gaji-supir-batam/export-filtered', [\App\Http\Controllers\GajiSupirBatamController::class, 'exportFiltered'])
            ->name('gaji-supir-batam.export-filtered')
            ->middleware('can:gaji-supir-batam-export');
        Route::get('gaji-supir-batam/{id}/print', [\App\Http\Controllers\GajiSupirBatamController::class, 'print'])
            ->name('gaji-supir-batam.print')
            ->middleware('can:gaji-supir-batam-view');
        Route::get('gaji-supir-batam/{id}/export', [\App\Http\Controllers\GajiSupirBatamController::class, 'export'])
            ->name('gaji-supir-batam.export')
            ->middleware('can:gaji-supir-batam-export');
        Route::patch('gaji-supir-batam/{id}/bpjs', [\App\Http\Controllers\GajiSupirBatamController::class, 'updateBpjs'])
            ->name('gaji-supir-batam.bpjs')
            ->middleware('can:gaji-supir-batam-edit');
        Route::post('gaji-supir-batam/{id}/bayar', [\App\Http\Controllers\GajiSupirBatamController::class, 'bayar'])
            ->name('gaji-supir-batam.bayar')
            ->middleware('can:gaji-supir-batam-edit');
        Route::resource('gaji-supir-batam', \App\Http\Controllers\GajiSupirBatamController::class)
            ->middleware([
                'index' => 'can:gaji-supir-batam-view',
                'create' => 'can:gaji-supir-batam-create',
                'store' => 'can:gaji-supir-batam-create',
                'show' => 'can:gaji-supir-batam-view',
                'edit' => 'can:gaji-supir-batam-edit',
                'update' => 'can:gaji-supir-batam-edit',
                'destroy' => 'can:gaji-supir-batam-delete',
            ]);

        Route::get('pranota-gaji-supir-batam/{pranotaGajiSupirBatam}/print', [\App\Http\Controllers\PranotaGajiSupirBatamController::class, 'print'])
            ->name('pranota-gaji-supir-batam.print')
            ->middleware('can:pranota-gaji-supir-batam-view');
        Route::resource('pranota-gaji-supir-batam', \App\Http\Controllers\PranotaGajiSupirBatamController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy'])
            ->parameters(['pranota-gaji-supir-batam' => 'pranotaGajiSupirBatam'])
            ->middleware([
                'index' => 'can:pranota-gaji-supir-batam-view',
                'create' => 'can:pranota-gaji-supir-batam-create',
                'store' => 'can:pranota-gaji-supir-batam-create',
                'show' => 'can:pranota-gaji-supir-batam-view',
                'destroy' => 'can:pranota-gaji-supir-batam-delete',
            ]);

        // Report Kerja Supir Batam
        Route::get('report-kerja-supir-batam', [\App\Http\Controllers\ReportKerjaSupirBatamController::class, 'index'])
            ->name('report-kerja-supir-batam.index')
            ->middleware('can:report-kerja-supir-batam-view');
        Route::get('report-kerja-supir-batam/export', [\App\Http\Controllers\ReportKerjaSupirBatamController::class, 'export'])
            ->name('report-kerja-supir-batam.export')
            ->middleware('can:report-kerja-supir-batam-view');

        // Report Gaji Supir Batam
        Route::get('report-gaji-supir-batam', [\App\Http\Controllers\ReportGajiSupirBatamController::class, 'index'])
            ->name('report-gaji-supir-batam.index')
            ->middleware('can:gaji-supir-batam-view');
        Route::get('report-gaji-supir-batam/export', [\App\Http\Controllers\ReportGajiSupirBatamController::class, 'export'])
            ->name('report-gaji-supir-batam.export')
            ->middleware('can:gaji-supir-batam-view');

        // Pranota Uang Jalan Bongkaran - list & basic management
        Route::get('pranota-uang-jalan-bongkaran', [\App\Http\Controllers\PranotaUangJalanBongkaranController::class, 'index'])
            ->name('pranota-uang-jalan-bongkaran.index')
            ->middleware('can:pranota-uang-jalan-bongkaran-view');

        // Pranota OB - list & basic management
        Route::get('pranota-ob', [\App\Http\Controllers\PranotaObController::class, 'index'])
            ->name('pranota-ob.index')
            ->middleware('can:pranota-ob-view');

        // Pranota OB Management
        Route::get('pranota-ob/muat-temas/{pranota}/print', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'print'])
            ->name('pranota-ob.muat-temas.print')->middleware('can:pranota-ob-view');
        Route::get('pranota-ob/muat-temas/{pranota}', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'show'])
            ->name('pranota-ob.muat-temas.show')->middleware('can:pranota-ob-view');
        Route::resource('pranota-ob', \App\Http\Controllers\PranotaObController::class)
            ->only(['index', 'show', 'destroy'])
            ->middleware([
                'index' => 'can:pranota-ob-view',
                'show' => 'can:pranota-ob-view',
                'destroy' => 'can:pranota-ob-delete',
            ]);

        // Pranota OB Print route
        Route::get('pranota-ob/{pranota}/print', [\App\Http\Controllers\PranotaObController::class, 'print'])
            ->name('pranota-ob.print')
            ->middleware('can:pranota-ob-view');

        // Pranota OB Bulk Update Size
        Route::post('pranota-ob/{pranota}/bulk-update-size', [\App\Http\Controllers\PranotaObController::class, 'bulkUpdateSize'])
            ->name('pranota-ob.bulk-update-size')
            ->middleware('can:pranota-ob-view');

        // Pranota OB Input DP route
        Route::get('pranota-ob/{pranota}/input-dp', [\App\Http\Controllers\PranotaObController::class, 'inputDp'])
            ->name('pranota-ob.input-dp')
            ->middleware('can:pranota-ob-view');

        // ═══════════════════════════════════════════════════════════════════════
        // 🌙 PRANOTA LEMBUR MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Pranota Lembur - select date range
        Route::get('pranota-lembur', [\App\Http\Controllers\PranotaLemburController::class, 'index'])
            ->name('pranota-lembur.index')
            ->middleware('can:pranota-lembur-view');

        // Pranota Lembur - list all
        Route::get('pranota-lembur/list', [\App\Http\Controllers\PranotaLemburController::class, 'list'])
            ->name('pranota-lembur.list')
            ->middleware('can:pranota-lembur-view');

        // Pranota Lembur - create form (must come before resource)
        Route::get('pranota-lembur/create', [\App\Http\Controllers\PranotaLemburController::class, 'create'])
            ->name('pranota-lembur.create')
            ->middleware('can:pranota-lembur-create');

        // Pranota Lembur - store
        Route::post('pranota-lembur', [\App\Http\Controllers\PranotaLemburController::class, 'store'])
            ->name('pranota-lembur.store')
            ->middleware('can:pranota-lembur-create');

        // Pranota Lembur - show
        Route::get('pranota-lembur/{pranotaLembur}', [\App\Http\Controllers\PranotaLemburController::class, 'show'])
            ->name('pranota-lembur.show')
            ->middleware('can:pranota-lembur-view');

        Route::delete('pranota-lembur/{pranotaLembur}/surat-jalan/{type}/{id}', [\App\Http\Controllers\PranotaLemburController::class, 'removeSuratJalan'])
            ->name('pranota-lembur.surat-jalan.remove')
            ->middleware('can:pranota-lembur-update')
            ->whereIn('type', ['muat', 'bongkaran'])
            ->whereNumber('id');

        // Pranota Lembur - print
        Route::get('pranota-lembur/{pranotaLembur}/print', [\App\Http\Controllers\PranotaLemburController::class, 'print'])
            ->name('pranota-lembur.print')
            ->middleware('can:pranota-lembur-print');
        Route::get('pranota-lembur/{pranotaLembur}/export', [\App\Http\Controllers\PranotaLemburController::class, 'export'])
            ->name('pranota-lembur.export')
            ->middleware('can:pranota-lembur-view');

        // Pranota Lembur - submit
        Route::post('pranota-lembur/{pranotaLembur}/submit', [\App\Http\Controllers\PranotaLemburController::class, 'submit'])
            ->name('pranota-lembur.submit')
            ->middleware('can:pranota-lembur-update');

        // Pranota Lembur - approve
        Route::post('pranota-lembur/{pranotaLembur}/approve', [\App\Http\Controllers\PranotaLemburController::class, 'approve'])
            ->name('pranota-lembur.approve')
            ->middleware('can:pranota-lembur-approve');

        // Pranota Lembur - cancel
        Route::post('pranota-lembur/{pranotaLembur}/cancel', [\App\Http\Controllers\PranotaLemburController::class, 'cancel'])
            ->name('pranota-lembur.cancel')
            ->middleware('can:pranota-lembur-delete');

        // Pranota Lembur - delete
        Route::delete('pranota-lembur/{pranotaLembur}', [\App\Http\Controllers\PranotaLemburController::class, 'destroy'])
            ->name('pranota-lembur.destroy')
            ->middleware('can:pranota-lembur-delete');

        // Pranota Uang Rit Management
        Route::resource('pranota-rit', \App\Http\Controllers\PranotaUangRitController::class)
            ->middleware([
                'index' => 'can:pranota-rit-view',
                'create' => 'can:pranota-rit-create',
                'store' => 'can:pranota-rit-create',
                'show' => 'can:pranota-rit-view',
                'edit' => 'can:pranota-rit-update',
                'update' => 'can:pranota-rit-update',
                'destroy' => 'can:pranota-rit-delete',
            ]);

        // Pranota Rit Kenek route removed - functionality moved to pranota-uang-rit-kenek

        // Pranota Uang Jalan Bongkaran Management with permissions
        Route::resource('pranota-uang-jalan-bongkaran', \App\Http\Controllers\PranotaUangJalanBongkaranController::class)
            ->middleware([
                'index' => 'can:pranota-uang-jalan-bongkaran-view',
                'create' => 'can:pranota-uang-jalan-bongkaran-create',
                'store' => 'can:pranota-uang-jalan-bongkaran-create',
                'show' => 'can:pranota-uang-jalan-bongkaran-view',
                'edit' => 'can:pranota-uang-jalan-bongkaran-update',
                'update' => 'can:pranota-uang-jalan-bongkaran-update',
                'destroy' => 'can:pranota-uang-jalan-bongkaran-delete',
            ]);

        // Print Pranota Uang Jalan Bongkaran
        Route::get('pranota-uang-jalan-bongkaran/{pranotaUangJalanBongkaran}/print', [\App\Http\Controllers\PranotaUangJalanBongkaranController::class, 'print'])
            ->name('pranota-uang-jalan-bongkaran.print')
            ->middleware('can:pranota-uang-jalan-bongkaran-view');
        Route::get('pranota-uang-jalan/{pranotaUangJalan}/print', [\App\Http\Controllers\PranotaSuratJalanController::class, 'print'])
            ->name('pranota-uang-jalan.print')
            ->middleware('can:pranota-uang-jalan-view');

        // ============= SURAT JALAN BONGKARAN ROUTES =============

        Route::prefix('surat-jalan-bongkaran-tanjung-pinang')->name('surat-jalan-bongkaran-tanjung-pinang.')->group(function () {
            $controller = \App\Http\Controllers\SuratJalanBongkaranTanjungPinangController::class;
            Route::get('/', [$controller, 'selectShip'])->name('index')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-view');
            Route::get('/get-voyages', [$controller, 'getVoyages'])->name('get-voyages')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-view');
            Route::get('/list', [$controller, 'index'])->name('list')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-view');
            Route::get('/create', [$controller, 'create'])->name('create')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-create');
            Route::post('/', [$controller, 'store'])->name('store')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-create');
            Route::post('/bulk-store', [$controller, 'storeBulk'])->name('bulk-store')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-create');
            Route::get('/{id}/edit', [$controller, 'edit'])->name('edit')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-update');
            Route::put('/{id}', [$controller, 'update'])->name('update')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-update');
            Route::delete('/{id}', [$controller, 'destroy'])->name('destroy')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-delete');
            Route::get('/{id}/print', [$controller, 'print'])->name('print')->middleware('can:surat-jalan-bongkaran-tanjung-pinang-view');
        });

        // Select kapal and voyage before creating
        Route::get('/surat-jalan-bongkaran/select-kapal', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'selectKapal'])
            ->name('surat-jalan-bongkaran.select-kapal')
            ->middleware('can:surat-jalan-bongkaran-create');

        // API endpoint for getting BL data
        Route::get('/surat-jalan-bongkaran/api/bl-data', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'getBlData'])
            ->name('surat-jalan-bongkaran.bl-data')
            ->middleware('permission:surat-jalan-bongkaran-create|surat-jalan-bongkaran-batam-create');

        // Surat Jalan Bongkaran Management with permissions - Separate routes to avoid middleware conflicts
        // API endpoint to fetch Manifest data (new primary method)
        Route::get('api/manifest/{id}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'getManifestById'])
            ->name('api.manifest.show')
            ->middleware('permission:surat-jalan-bongkaran-view|surat-jalan-bongkaran-batam-view');

        // API endpoint to fetch Manifest data for Batam
        Route::get('api/manifest-batam/{id}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'getManifestById'])
            ->name('api.manifest-batam.show')
            ->middleware('permission:surat-jalan-bongkaran-batam-view');

        // API endpoint to fetch BL data (backward compatibility)
        Route::get('api/bl/{id}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'getBlById'])
            ->name('api.bl.show')
            ->middleware('permission:surat-jalan-bongkaran-view|surat-jalan-bongkaran-batam-view');

        // API endpoint to fetch Surat Jalan Bongkaran data
        Route::get('api/surat-jalan-bongkaran/{id}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'getSuratJalanById'])
            ->name('api.surat-jalan-bongkaran.show')
            ->middleware('permission:surat-jalan-bongkaran-view|surat-jalan-bongkaran-batam-view');

        // API endpoint to fetch Surat Jalan Bongkaran Batam data
        Route::get('api/surat-jalan-bongkaran-batam/{id}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'getSuratJalanById'])
            ->name('api.surat-jalan-bongkaran-batam.show')
            ->middleware('permission:surat-jalan-bongkaran-batam-view');

        Route::get('surat-jalan-bongkaran/select-ship', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'selectShip'])
            ->name('surat-jalan-bongkaran.select-ship')
            ->middleware('can:surat-jalan-bongkaran-view');

        Route::get('surat-jalan-bongkaran/get-voyages', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'getVoyages'])
            ->name('surat-jalan-bongkaran.get-voyages')
            ->middleware('can:surat-jalan-bongkaran-view');

        Route::get('surat-jalan-bongkaran', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'selectShip'])
            ->name('surat-jalan-bongkaran.index')
            ->middleware('can:surat-jalan-bongkaran-view');

        Route::get('surat-jalan-bongkaran/list', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'index'])
            ->name('surat-jalan-bongkaran.list')
            ->middleware('can:surat-jalan-bongkaran-view');

        Route::get('surat-jalan-bongkaran/export', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'export'])
            ->name('surat-jalan-bongkaran.export')
            ->middleware('can:surat-jalan-bongkaran-view');

        Route::get('/surat-jalan-bongkaran/{suratJalanBongkaran}/download', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'downloadPdf'])->name('surat-jalan-bongkaran.download');

        // Surat Jalan Bongkaran Batam
        Route::get('/surat-jalan-bongkaran-batam/select-kapal', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'selectKapal'])
            ->name('surat-jalan-bongkaran-batam.select-kapal')
            ->middleware('can:surat-jalan-bongkaran-batam-create');
        Route::get('/surat-jalan-bongkaran-batam/api/bl-data', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'getBlData'])
            ->name('surat-jalan-bongkaran-batam.get-bl-data')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/select-ship', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'selectShip'])
            ->name('surat-jalan-bongkaran-batam.select-ship')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/get-voyages', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'getVoyages'])
            ->name('surat-jalan-bongkaran-batam.get-voyages')
            ->middleware('permission:surat-jalan-bongkaran-batam-view');
        Route::post('/surat-jalan-bongkaran-batam/check-container-sizes', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'checkContainerSizes'])
            ->name('surat-jalan-bongkaran-batam.check-container-sizes')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/penarikan-surat-jalan-batam', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'penarikanIndex'])
            ->name('penarikan-surat-jalan-batam.index')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/dashboard', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'dashboard'])
            ->name('surat-jalan-bongkaran-batam.dashboard')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'selectShip'])
            ->name('surat-jalan-bongkaran-batam.index')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/list', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'index'])
            ->name('surat-jalan-bongkaran-batam.list')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/export', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'export'])
            ->name('surat-jalan-bongkaran-batam.export')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/create', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'create'])
            ->name('surat-jalan-bongkaran-batam.create')
            ->middleware('can:surat-jalan-bongkaran-batam-create');
        Route::post('/surat-jalan-bongkaran-batam', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'store'])
            ->name('surat-jalan-bongkaran-batam.store')
            ->middleware('can:surat-jalan-bongkaran-batam-create');
        Route::post('/surat-jalan-bongkaran-batam/store-bulk', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'storeBulk'])
            ->name('surat-jalan-bongkaran-batam.store-bulk')
            ->middleware('can:surat-jalan-bongkaran-batam-create');
        Route::get('/surat-jalan-bongkaran-batam/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'show'])
            ->name('surat-jalan-bongkaran-batam.show')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/{suratJalanBongkaran}/edit', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'edit'])
            ->name('surat-jalan-bongkaran-batam.edit')
            ->middleware('can:surat-jalan-bongkaran-batam-update');
        Route::put('/surat-jalan-bongkaran-batam/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'update'])
            ->name('surat-jalan-bongkaran-batam.update')
            ->middleware('can:surat-jalan-bongkaran-batam-update');
        Route::delete('/surat-jalan-bongkaran-batam/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'destroy'])
            ->name('surat-jalan-bongkaran-batam.destroy')
            ->middleware('can:surat-jalan-bongkaran-batam-delete');
        Route::get('/surat-jalan-bongkaran-batam/{suratJalanBongkaran}/print', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'print'])
            ->name('surat-jalan-bongkaran-batam.print')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/{suratJalanBongkaran}/download', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'downloadPdf'])
            ->name('surat-jalan-bongkaran-batam.download')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/print-from-bl/{bl}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'printFromBl'])
            ->name('surat-jalan-bongkaran-batam.print-from-bl')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran-batam/print-ba/{bl}', [\App\Http\Controllers\SuratJalanBongkaranBatamController::class, 'printBa'])
            ->name('surat-jalan-bongkaran-batam.print-ba')
            ->middleware('can:surat-jalan-bongkaran-batam-view');
        Route::get('/surat-jalan-bongkaran/print-ba/{bl}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'printBa'])
            ->name('surat-jalan-bongkaran.print-ba');
        Route::get('/surat-jalan-bongkaran/print-ba-preprinted/{bl}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'printBaPreprinted'])
            ->name('surat-jalan-bongkaran.print-ba-preprinted');

        Route::get('/surat-jalan-bongkaran/print-bl-preprinted/{bl}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'printBlPreprinted'])
            ->name('surat-jalan-bongkaran.print-bl-preprinted');

        Route::get('surat-jalan-bongkaran/create', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'create'])
            ->name('surat-jalan-bongkaran.create')
            ->middleware('can:surat-jalan-bongkaran-create');

        Route::post('surat-jalan-bongkaran', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'store'])
            ->name('surat-jalan-bongkaran.store')
            ->middleware('can:surat-jalan-bongkaran-create');

        Route::get('surat-jalan-bongkaran/outstanding', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'outstanding'])
            ->name('surat-jalan-bongkaran.outstanding')
            ->middleware('can:surat-jalan-bongkaran-outstanding');

        Route::get('surat-jalan-bongkaran/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'show'])
            ->name('surat-jalan-bongkaran.show')
            ->middleware('can:surat-jalan-bongkaran-view');

        Route::get('surat-jalan-bongkaran/{suratJalanBongkaran}/edit', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'edit'])
            ->name('surat-jalan-bongkaran.edit')
            ->middleware('can:surat-jalan-bongkaran-update');

        Route::put('surat-jalan-bongkaran/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'update'])
            ->name('surat-jalan-bongkaran.update')
            ->middleware('can:surat-jalan-bongkaran-update');

        Route::patch('surat-jalan-bongkaran/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'update'])
            ->name('surat-jalan-bongkaran.update')
            ->middleware('can:surat-jalan-bongkaran-update');

        Route::delete('surat-jalan-bongkaran/{suratJalanBongkaran}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'destroy'])
            ->name('surat-jalan-bongkaran.destroy')
            ->middleware('can:surat-jalan-bongkaran-delete');

        // Print surat jalan bongkaran
        Route::get('/surat-jalan-bongkaran/{suratJalanBongkaran}/print', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'print'])
            ->name('surat-jalan-bongkaran.print')
            ->middleware('can:surat-jalan-bongkaran-view');

        // Print SJ directly from BL (without creating surat jalan first)
        Route::get('/surat-jalan-bongkaran/print-from-bl/{bl}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'printFromBl'])
            ->name('surat-jalan-bongkaran.print-from-bl')
            ->middleware('can:surat-jalan-bongkaran-view');

        // Print BA (Berita Acara) directly from BL
        Route::get('/surat-jalan-bongkaran/print-ba/{bl}', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'printBa'])
            ->name('surat-jalan-bongkaran.print-ba')
            ->middleware('can:surat-jalan-bongkaran-view');

        // Download PDF surat jalan bongkaran
        Route::get('/surat-jalan-bongkaran/{suratJalanBongkaran}/download', [\App\Http\Controllers\SuratJalanBongkaranController::class, 'downloadPdf'])
            ->name('surat-jalan-bongkaran.download')
            ->middleware('can:surat-jalan-bongkaran-view');

        // ============= TANDA TERIMA BONGKARAN ROUTES =============

        // Get next number for tanda terima bongkaran
        Route::get('/tanda-terima-bongkaran-next-number', [\App\Http\Controllers\TandaTerimaBongkaranController::class, 'getNextNumber'])
            ->name('tanda-terima-bongkaran.get-next-number')
            ->middleware('can:tanda-terima-bongkaran-create');

        // Tanda Terima Bongkaran Management with permissions
        Route::resource('tanda-terima-bongkaran', \App\Http\Controllers\TandaTerimaBongkaranController::class)
            ->middleware([
                'index' => 'can:tanda-terima-bongkaran-view',
                'create' => 'can:tanda-terima-bongkaran-create',
                'store' => 'can:tanda-terima-bongkaran-create',
                'show' => 'can:tanda-terima-bongkaran-view',
                'edit' => 'can:tanda-terima-bongkaran-update',
                'update' => 'can:tanda-terima-bongkaran-update',
                'destroy' => 'can:tanda-terima-bongkaran-delete',
            ]);

        // Print tanda terima bongkaran
        Route::get('/tanda-terima-bongkaran/{tandaTerimaBongkaran}/print', [\App\Http\Controllers\TandaTerimaBongkaranController::class, 'print'])
            ->name('tanda-terima-bongkaran.print')
            ->middleware('can:tanda-terima-bongkaran-print');

        // Export tanda terima bongkaran
        Route::get('/tanda-terima-bongkaran/export/excel', [\App\Http\Controllers\TandaTerimaBongkaranController::class, 'exportExcel'])
            ->name('tanda-terima-bongkaran.export')
            ->middleware('can:tanda-terima-bongkaran-export');

        // Tanda Terima Surat Jalan Bongkaran Batam
        Route::resource('tanda-terima-bongkaran-batam', \App\Http\Controllers\TandaTerimaBongkaranBatamController::class)
            ->names([
                'index' => 'tanda-terima-bongkaran-batam.index',
                'create' => 'tanda-terima-bongkaran-batam.create',
                'store' => 'tanda-terima-bongkaran-batam.store',
                'show' => 'tanda-terima-bongkaran-batam.show',
                'edit' => 'tanda-terima-bongkaran-batam.edit',
                'update' => 'tanda-terima-bongkaran-batam.update',
                'destroy' => 'tanda-terima-bongkaran-batam.destroy',
            ]);

        // Update status surat jalan
        Route::post('/surat-jalan/{suratJalan}/update-status', [\App\Http\Controllers\SuratJalanController::class, 'updateStatus'])
            ->name('surat-jalan.update-status')
            ->middleware('can:surat-jalan-update');

        Route::patch('/surat-jalan/{suratJalan}/status-pembayaran-rit', [\App\Http\Controllers\SuratJalanController::class, 'updateRitPaymentStatus'])
            ->name('surat-jalan.update-rit-payment-status')
            ->middleware('can:surat-jalan-update');

        // Lightweight endpoint to update only the supir field without running full surat-jalan validation
        Route::post('/surat-jalan/{suratJalan}/update-supir', [\App\Http\Controllers\SuratJalanController::class, 'updateSupir'])
            ->name('surat-jalan.update-supir')
            ->middleware('can:surat-jalan-update');

        // AJAX route for getting uang jalan by tujuan
        Route::post('/api/get-uang-jalan-by-tujuan', [\App\Http\Controllers\SuratJalanController::class, 'getUangJalanByTujuan'])
            ->name('surat-jalan.get-uang-jalan')
            ->middleware('can:surat-jalan-create');

        // ═══════════════════════════════════════════════════════════════════════
        // � PRANOTA UANG RIT MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Special routes must come BEFORE resource routes to avoid conflicts
        Route::get('pranota-uang-rit/select-uang-jalan', [\App\Http\Controllers\PranotaUangRitController::class, 'selectUangJalan'])
            ->name('pranota-uang-rit.select-uang-jalan')
            ->middleware('can:pranota-uang-rit-create');

        // Page for selecting the date range before creating a pranota
        Route::get('pranota-uang-rit/select-date', [\App\Http\Controllers\PranotaUangRitController::class, 'selectDate'])
            ->name('pranota-uang-rit.select-date')
            ->middleware('can:pranota-uang-rit-create');

        Route::post('pranota-uang-rit/from-selection', [\App\Http\Controllers\PranotaUangRitController::class, 'createFromSelection'])
            ->name('pranota-uang-rit.from-selection')
            ->middleware('can:pranota-uang-rit-create');

        Route::delete('pranota-uang-rit/{pranotaUangRit}/surat-jalan', [\App\Http\Controllers\PranotaUangRitController::class, 'removeSuratJalan'])
            ->name('pranota-uang-rit.remove-surat-jalan')
            ->middleware('can:pranota-uang-rit-update');

        // Pranota Uang Rit Management with permissions
        Route::resource('pranota-uang-rit', \App\Http\Controllers\PranotaUangRitController::class)
            ->middleware([
                'index' => 'can:pranota-uang-rit-view',
                'create' => 'can:pranota-uang-rit-create',
                'store' => 'can:pranota-uang-rit-create',
                'show' => 'can:pranota-uang-rit-view',
                'edit' => 'can:pranota-uang-rit-update',
                'update' => 'can:pranota-uang-rit-update',
                'destroy' => 'can:pranota-uang-rit-delete',
            ]);

        // Additional Pranota Uang Rit routes for workflow
        Route::post('pranota-uang-rit/{pranotaUangRit}/submit', [\App\Http\Controllers\PranotaUangRitController::class, 'submit'])
            ->name('pranota-uang-rit.submit')
            ->middleware('can:pranota-uang-rit-update');

        // Export Excel for selected surat jalan
        Route::post('pranota-uang-rit/export-excel', [\App\Http\Controllers\PranotaUangRitController::class, 'exportExcel'])
            ->name('pranota-uang-rit.export-excel')
            ->middleware('can:pranota-uang-rit-create');

        // Export single pranota to Excel
        Route::get('pranota-uang-rit/{pranotaUangRit}/export-single', [\App\Http\Controllers\PranotaUangRitController::class, 'exportSingle'])
            ->name('pranota-uang-rit.export-single')
            ->middleware('can:pranota-uang-rit-view');

        // Export all surat jalan in a pranota to Excel
        Route::get('pranota-uang-rit/{pranotaUangRit}/export-surat-jalan', [\App\Http\Controllers\PranotaUangRitController::class, 'exportSuratJalan'])
            ->name('pranota-uang-rit.export-surat-jalan')
            ->middleware('can:pranota-uang-rit-view');

        Route::post('pranota-uang-rit/{pranotaUangRit}/approve', [\App\Http\Controllers\PranotaUangRitController::class, 'approve'])
            ->name('pranota-uang-rit.approve')
            ->middleware('can:pranota-uang-rit-approve');

        Route::post('pranota-uang-rit/{pranotaUangRit}/mark-as-paid', [\App\Http\Controllers\PranotaUangRitController::class, 'markAsPaid'])
            ->name('pranota-uang-rit.mark-as-paid')
            ->middleware('can:pranota-uang-rit-mark-paid');

        Route::get('pranota-uang-rit/{pranotaUangRit}/print', [\App\Http\Controllers\PranotaUangRitController::class, 'print'])
            ->name('pranota-uang-rit.print')
            ->middleware('can:pranota-uang-rit-view');

        // Saldo Utang Karyawan Management routes
        Route::get('saldo-utang-karyawan/{karyawan}/transaksi/{transaksi}/edit', [\App\Http\Controllers\SaldoUtangSupirController::class, 'editTransaction'])
            ->name('saldo-utang-karyawan.transaksi.edit')->middleware('can:saldo-utang-karyawan-create');
        Route::put('saldo-utang-karyawan/{karyawan}/transaksi/{transaksi}', [\App\Http\Controllers\SaldoUtangSupirController::class, 'updateTransaction'])
            ->name('saldo-utang-karyawan.transaksi.update')->middleware('can:saldo-utang-karyawan-create');
        Route::get('saldo-utang-karyawan/{karyawan}/transaksi/{transaksi}/print', [\App\Http\Controllers\SaldoUtangSupirController::class, 'print'])
            ->name('saldo-utang-karyawan.print');
        Route::get('saldo-utang-karyawan/import', [\App\Http\Controllers\SaldoUtangSupirController::class, 'showImportForm'])
            ->name('saldo-utang-karyawan.import');
        Route::post('saldo-utang-karyawan/import', [\App\Http\Controllers\SaldoUtangSupirController::class, 'importProcess'])
            ->name('saldo-utang-karyawan.import-process');
        Route::resource('saldo-utang-karyawan', \App\Http\Controllers\SaldoUtangSupirController::class)
            ->only(['index', 'create', 'store', 'show']);

        Route::get('permohonan-pinjaman-karyawan', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'index'])
            ->name('permohonan-pinjaman-karyawan.index')
            ->middleware('can:permohonan-pinjaman-karyawan-view');
        Route::get('permohonan-pinjaman-karyawan/create', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'create'])
            ->name('permohonan-pinjaman-karyawan.create')
            ->middleware('can:permohonan-pinjaman-karyawan-create');
        Route::post('permohonan-pinjaman-karyawan', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'store'])
            ->name('permohonan-pinjaman-karyawan.store')
            ->middleware('can:permohonan-pinjaman-karyawan-create');
        Route::get('permohonan-pinjaman-karyawan/{permohonanPinjamanKaryawan}', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'show'])
            ->name('permohonan-pinjaman-karyawan.show')
            ->middleware('can:permohonan-pinjaman-karyawan-view');
        Route::post('permohonan-pinjaman-karyawan/{permohonanPinjamanKaryawan}/approve', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'approve'])
            ->name('permohonan-pinjaman-karyawan.approve')
            ->middleware('can:permohonan-pinjaman-karyawan-approve');
        Route::post('permohonan-pinjaman-karyawan/{permohonanPinjamanKaryawan}/reject', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'reject'])
            ->name('permohonan-pinjaman-karyawan.reject')
            ->middleware('can:permohonan-pinjaman-karyawan-approve');
        Route::post('permohonan-pinjaman-karyawan/{permohonanPinjamanKaryawan}/cancel', [\App\Http\Controllers\PermohonanPinjamanKaryawanController::class, 'cancel'])
            ->name('permohonan-pinjaman-karyawan.cancel')
            ->middleware('can:permohonan-pinjaman-karyawan-view');

        // Rute lama dipertahankan untuk bookmark/form yang belum diperbarui.
        Route::get('saldo-utang-supir/import', [\App\Http\Controllers\SaldoUtangSupirController::class, 'showImportForm'])
            ->name('saldo-utang-supir.import');
        Route::post('saldo-utang-supir/import', [\App\Http\Controllers\SaldoUtangSupirController::class, 'importProcess'])
            ->name('saldo-utang-supir.import-process');

        Route::resource('saldo-utang-supir', \App\Http\Controllers\SaldoUtangSupirController::class)
            ->only(['index', 'create', 'store', 'show']);

        // Pembayaran Pranota Rit Management with permissions
        Route::prefix('pembayaran-pranota-rit')
            ->name('pembayaran-pranota-rit.')
            ->group(function () {
                Route::get('/', [\App\Http\Controllers\PembayaranPranotaRitController::class, 'index'])
                    ->name('index')
                    ->middleware('can:pembayaran-pranota-rit-view');
                Route::get('/create', [\App\Http\Controllers\PembayaranPranotaRitController::class, 'create'])
                    ->name('create')
                    ->middleware('can:pembayaran-pranota-rit-create');
                Route::post('/', [\App\Http\Controllers\PembayaranPranotaRitController::class, 'store'])
                    ->name('store')
                    ->middleware('can:pembayaran-pranota-rit-create');
                Route::get('/generate-nomor', [\App\Http\Controllers\PembayaranPranotaRitController::class, 'generateNomor'])
                    ->name('generate-nomor')
                    ->middleware('can:pembayaran-pranota-rit-create');
                Route::get('/{id}', [\App\Http\Controllers\PembayaranPranotaRitController::class, 'show'])
                    ->name('show')
                    ->middleware('can:pembayaran-pranota-rit-view');
                Route::delete('/{id}', [\App\Http\Controllers\PembayaranPranotaRitController::class, 'destroy'])
                    ->name('destroy')
                    ->middleware('can:pembayaran-pranota-rit-delete');
            });

        // ═══════════════════════════════════════════════════════════════════════
        //  PRANOTA UANG RIT KENEK MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Special routes must come BEFORE resource routes to avoid conflicts
        Route::get('pranota-uang-rit-kenek/select-uang-jalan', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'selectUangJalan'])
            ->name('pranota-uang-rit-kenek.select-uang-jalan')
            ->middleware('can:pranota-uang-rit-kenek-create');

        // Page for selecting the date range before creating a pranota
        Route::get('pranota-uang-rit-kenek/select-date', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'selectDate'])
            ->name('pranota-uang-rit-kenek.select-date')
            ->middleware('can:pranota-uang-rit-kenek-create');

        Route::get('pranota-uang-rit-kenek/export/list', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'exportList'])
            ->name('pranota-uang-rit-kenek.export-list')
            ->middleware('can:pranota-uang-rit-kenek-export');

        Route::post('pranota-uang-rit-kenek/from-selection', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'createFromSelection'])
            ->name('pranota-uang-rit-kenek.from-selection')
            ->middleware('can:pranota-uang-rit-kenek-create');

        // Pranota Uang Rit Kenek Management with permissions
        Route::resource('pranota-uang-rit-kenek', \App\Http\Controllers\PranotaUangRitKenekController::class)
            ->middleware([
                'index' => 'can:pranota-uang-rit-kenek-view',
                'create' => 'can:pranota-uang-rit-kenek-create',
                'store' => 'can:pranota-uang-rit-kenek-create',
                'show' => 'can:pranota-uang-rit-kenek-view',
                'edit' => 'can:pranota-uang-rit-kenek-update',
                'update' => 'can:pranota-uang-rit-kenek-update',
                'destroy' => 'can:pranota-uang-rit-kenek-delete',
            ]);

        // Additional Pranota Uang Rit Kenek routes for workflow
        Route::post('pranota-uang-rit-kenek/{pranotaUangRitKenek}/submit', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'submit'])
            ->name('pranota-uang-rit-kenek.submit')
            ->middleware('can:pranota-uang-rit-kenek-update');

        Route::post('pranota-uang-rit-kenek/{pranotaUangRitKenek}/approve', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'approve'])
            ->name('pranota-uang-rit-kenek.approve')
            ->middleware('can:pranota-uang-rit-kenek-approve');

        Route::post('pranota-uang-rit-kenek/{pranotaUangRitKenek}/mark-as-paid', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'markAsPaid'])
            ->name('pranota-uang-rit-kenek.mark-as-paid')
            ->middleware('can:pranota-uang-rit-kenek-mark-paid');

        Route::get('pranota-uang-rit-kenek/{pranotaUangRitKenek}/print', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'print'])
            ->name('pranota-uang-rit-kenek.print')
            ->middleware('can:pranota-uang-rit-kenek-print');

        Route::get('pranota-uang-rit-kenek/{pranotaUangRitKenek}/export-surat-jalan', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'exportSuratJalan'])
            ->name('pranota-uang-rit-kenek.export-surat-jalan')
            ->middleware('can:pranota-uang-rit-kenek-export');

        Route::post('pranota-uang-rit-kenek/export-excel', [\App\Http\Controllers\PranotaUangRitKenekController::class, 'exportExcel'])
            ->name('pranota-uang-rit-kenek.export-excel')
            ->middleware('can:pranota-uang-rit-kenek-export');

        // ═══════════════════════════════════════════════════════════════════════
        // �🚚 PRANOTA UANG KENEK MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Pranota Uang Kenek Management with permissions
        Route::resource('pranota-uang-kenek', \App\Http\Controllers\PranotaUangKenekController::class)
            ->middleware([
                'index' => 'can:pranota-uang-kenek-view',
                'create' => 'can:pranota-uang-kenek-create',
                'store' => 'can:pranota-uang-kenek-create',
                'show' => 'can:pranota-uang-kenek-view',
                'edit' => 'can:pranota-uang-kenek-update',
                'update' => 'can:pranota-uang-kenek-update',
                'destroy' => 'can:pranota-uang-kenek-delete',
            ]);

        // Additional Pranota Uang Kenek routes for workflow
        Route::patch('pranota-uang-kenek/{pranotaUangKenek}/submit', [\App\Http\Controllers\PranotaUangKenekController::class, 'submit'])
            ->name('pranota-uang-kenek.submit')
            ->middleware('can:pranota-uang-kenek-update');

        Route::patch('pranota-uang-kenek/{pranotaUangKenek}/approve', [\App\Http\Controllers\PranotaUangKenekController::class, 'approve'])
            ->name('pranota-uang-kenek.approve')
            ->middleware('can:pranota-uang-kenek-approve');

        Route::patch('pranota-uang-kenek/{pranotaUangKenek}/mark-as-paid', [\App\Http\Controllers\PranotaUangKenekController::class, 'markAsPaid'])
            ->name('pranota-uang-kenek.mark-as-paid')
            ->middleware('can:pranota-uang-kenek-mark-paid');

        // Print pranota uang kenek
        Route::get('pranota-uang-kenek/{pranotaUangKenek}/print', [\App\Http\Controllers\PranotaUangKenekController::class, 'print'])
            ->name('pranota-uang-kenek.print')
            ->middleware('can:pranota-uang-kenek-view');

        // ═══════════════════════════════════════════════════════════════════════
        // 🏷️ TAGIHAN SUPIR VENDOR MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════
        Route::resource('tagihan-supir-vendor', \App\Http\Controllers\TagihanSupirVendorController::class)
            ->middleware([
                'index' => 'can:tagihan-supir-vendor-view',
                'create' => 'can:tagihan-supir-vendor-create',
                'store' => 'can:tagihan-supir-vendor-create',
                'show' => 'can:tagihan-supir-vendor-view',
                'edit' => 'can:tagihan-supir-vendor-update',
                'update' => 'can:tagihan-supir-vendor-update',
                'destroy' => 'can:tagihan-supir-vendor-delete',
            ]);

        Route::resource('invoice-tagihan-vendor', \App\Http\Controllers\InvoiceTagihanVendorController::class)
            ->middleware([
                'index' => 'can:invoice-tagihan-vendor-view',
                'create' => 'can:invoice-tagihan-vendor-create',
                'store' => 'can:invoice-tagihan-vendor-create',
                'show' => 'can:invoice-tagihan-vendor-view',
                'edit' => 'can:invoice-tagihan-vendor-update',
                'update' => 'can:invoice-tagihan-vendor-update',
                'destroy' => 'can:invoice-tagihan-vendor-delete',
            ]);

        Route::get('pranota-invoice-vendor-supir/{id}/print', [\App\Http\Controllers\PranotaInvoiceVendorSupirController::class, 'print'])
            ->name('pranota-invoice-vendor-supir.print')
            ->middleware('can:pranota-invoice-vendor-supir-view');

        Route::post('pranota-invoice-vendor-supir/{id}/add-pph', [\App\Http\Controllers\PranotaInvoiceVendorSupirController::class, 'addPph'])
            ->name('pranota-invoice-vendor-supir.add-pph')
            ->middleware('can:pranota-invoice-vendor-supir-update');

        Route::post('pranota-invoice-vendor-supir/{id}/remove-pph', [\App\Http\Controllers\PranotaInvoiceVendorSupirController::class, 'removePph'])
            ->name('pranota-invoice-vendor-supir.remove-pph')
            ->middleware('can:pranota-invoice-vendor-supir-update');

        Route::post('pranota-invoice-vendor-supir/{id}/add-uang-muat', [\App\Http\Controllers\PranotaInvoiceVendorSupirController::class, 'addUangMuat'])
            ->name('pranota-invoice-vendor-supir.add-uang-muat')
            ->middleware('can:pranota-invoice-vendor-supir-update');

        Route::get('pranota-invoice-vendor-supir/{id}/get-surat-jalans', [\App\Http\Controllers\PranotaInvoiceVendorSupirController::class, 'getSuratJalans'])
            ->name('pranota-invoice-vendor-supir.get-surat-jalans')
            ->middleware('can:pranota-invoice-vendor-supir-update');

        Route::resource('pranota-invoice-vendor-supir', \App\Http\Controllers\PranotaInvoiceVendorSupirController::class)
            ->middleware([
                'index' => 'can:pranota-invoice-vendor-supir-view',
                'create' => 'can:pranota-invoice-vendor-supir-create',
                'store' => 'can:pranota-invoice-vendor-supir-create',
                'show' => 'can:pranota-invoice-vendor-supir-view',
                'edit' => 'can:pranota-invoice-vendor-supir-update',
                'update' => 'can:pranota-invoice-vendor-supir-update',
                'destroy' => 'can:pranota-invoice-vendor-supir-delete',
            ]);

        Route::resource('pembayaran-pranota-invoice-vendor-supir', \App\Http\Controllers\PembayaranPranotaInvoiceVendorSupirController::class)
            ->parameters([
                'pembayaran-pranota-invoice-vendor-supir' => 'pembayaran',
            ])
            ->middleware([
                'index' => 'can:pembayaran-pranota-invoice-vendor-supir-view',
                'create' => 'can:pembayaran-pranota-invoice-vendor-supir-create',
                'store' => 'can:pembayaran-pranota-invoice-vendor-supir-create',
                'show' => 'can:pembayaran-pranota-invoice-vendor-supir-view',
                'edit' => 'can:pembayaran-pranota-invoice-vendor-supir-create',
                'update' => 'can:pembayaran-pranota-invoice-vendor-supir-create',
                'destroy' => 'can:pembayaran-pranota-invoice-vendor-supir-delete',
            ]);

        Route::post('pembayaran-pranota-invoice-vendor-supir/{pembayaran}/sync-to-coa', [\App\Http\Controllers\PembayaranPranotaInvoiceVendorSupirController::class, 'syncToCoa'])
            ->name('pembayaran-pranota-invoice-vendor-supir.sync-to-coa')
            ->middleware('can:pembayaran-pranota-invoice-vendor-supir-create');
        Route::put('pembayaran-pranota-invoice-vendor-supir/{pembayaran}/update-accurate', [\App\Http\Controllers\PembayaranPranotaInvoiceVendorSupirController::class, 'updateAccurate'])
            ->name('pembayaran-pranota-invoice-vendor-supir.update-accurate')
            ->middleware('can:pembayaran-pranota-invoice-vendor-supir-create');

        // Debug route untuk surat jalan
        Route::get('/debug-surat-jalan', function () {
            $data = [];

            // Check total surat jalans
            $data['total_surat_jalans'] = \App\Models\SuratJalan::count();

            // Check approved
            $data['approved_count'] = \App\Models\SuratJalan::where('status', 'approved')->count();

            // Check dengan rit
            $data['menggunakan_rit_count'] = \App\Models\SuratJalan::where('rit', 'menggunakan_rit')->count();

            // Check both conditions
            $data['both_conditions'] = \App\Models\SuratJalan::where('status', 'approved')
                ->where('rit', 'menggunakan_rit')
                ->count();

            // Sample data
            $data['sample_data'] = \App\Models\SuratJalan::select('id', 'no_surat_jalan', 'status', 'rit', 'supir_nama', 'kenek_nama')
                ->limit(5)
                ->get();

            // Recent surat jalans
            $data['recent_data'] = \App\Models\SuratJalan::select('id', 'no_surat_jalan', 'status', 'rit', 'supir_nama', 'kenek_nama')
                ->latest()
                ->limit(3)
                ->get();

            return response()->json($data, 200, [], JSON_PRETTY_PRINT);
        })->name('debug.surat-jalan');

        // ═══════════════════════════════════════════════════════════════════════
        // �📋 TANDA TERIMA MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Route untuk select surat jalan (halaman awal)
        Route::get('tanda-terima/select-surat-jalan', [\App\Http\Controllers\TandaTerimaController::class, 'selectSuratJalan'])
            ->name('tanda-terima.select-surat-jalan')
            ->middleware('can:tanda-terima-view');

        // Route untuk create tanda terima dari surat jalan
        Route::get('tanda-terima/from-surat-jalan/{suratJalan}', [\App\Http\Controllers\TandaTerimaController::class, 'createFromSuratJalan'])
            ->name('tanda-terima.from-surat-jalan')
            ->middleware('can:tanda-terima-create');

        // Resource routes untuk tanda terima dengan middleware yang benar
        Route::get('tanda-terima', [\App\Http\Controllers\TandaTerimaController::class, 'index'])
            ->name('tanda-terima.index')
            ->middleware('can:tanda-terima-view');

        Route::get('tanda-terima/create', [\App\Http\Controllers\TandaTerimaController::class, 'create'])
            ->name('tanda-terima.create')
            ->middleware('can:tanda-terima-create');

        Route::post('tanda-terima', [\App\Http\Controllers\TandaTerimaController::class, 'store'])
            ->name('tanda-terima.store')
            ->middleware('can:tanda-terima-create');

        Route::get('tanda-terima/{tanda_terima}', [\App\Http\Controllers\TandaTerimaController::class, 'show'])
            ->name('tanda-terima.show')
            ->middleware('can:tanda-terima-view');

        Route::get('tanda-terima/{tanda_terima}/edit', [\App\Http\Controllers\TandaTerimaController::class, 'edit'])
            ->name('tanda-terima.edit')
            ->middleware('can:tanda-terima-update');

        Route::put('tanda-terima/{tanda_terima}', [\App\Http\Controllers\TandaTerimaController::class, 'update'])
            ->name('tanda-terima.update')
            ->middleware('can:tanda-terima-update');

        Route::delete('tanda-terima/{tanda_terima}', [\App\Http\Controllers\TandaTerimaController::class, 'destroy'])
            ->name('tanda-terima.destroy')
            ->middleware('can:tanda-terima-delete');

        // Route untuk menambahkan cargo ke prospek
        Route::post('tanda-terima/{tandaTerima}/add-to-prospek', [\App\Http\Controllers\TandaTerimaController::class, 'addToProspek'])
            ->name('tanda-terima.add-to-prospek')
            ->middleware('can:tanda-terima-update');

        // Route untuk update jenis barang dari surat jalan
        Route::post('tanda-terima/{tandaTerima}/update-jenis-barang', [\App\Http\Controllers\TandaTerimaController::class, 'updateJenisBarang'])
            ->name('tanda-terima.update-jenis-barang')
            ->middleware('can:tanda-terima-update');

        // Route untuk bulk add to prospek
        Route::post('tanda-terima/bulk-add-to-prospek', [\App\Http\Controllers\TandaTerimaController::class, 'bulkAddToProspek'])
            ->name('tanda-terima.bulk-add-to-prospek')
            ->middleware('can:tanda-terima-update');

        // Route untuk bulk delete tanda terima
        Route::delete('tanda-terima/bulk-delete', [\App\Http\Controllers\TandaTerimaController::class, 'bulkDelete'])
            ->name('tanda-terima.bulk-delete')
            ->middleware('can:tanda-terima-delete');

        // Route untuk export Excel tanda terima
        Route::post('tanda-terima/export-excel', [\App\Http\Controllers\TandaTerimaController::class, 'exportExcel'])
            ->name('tanda-terima.export-excel')
            ->middleware('can:tanda-terima-view');

        // Route untuk export Excel tanda terima berdasarkan filter (GET, filter-aware)
        Route::get('tanda-terima/export', [\App\Http\Controllers\TandaTerimaController::class, 'exportFiltered'])
            ->name('tanda-terima.export')
            ->middleware('can:tanda-terima-export');

        // Route untuk export Excel tanda terima berdasarkan filter (POST, for form submission)
        Route::post('tanda-terima/export', [\App\Http\Controllers\TandaTerimaController::class, 'exportFiltered'])
            ->name('tanda-terima.export.post')
            ->middleware('can:tanda-terima-export');

        // Route untuk update manifest dari tanda terima
        Route::post('tanda-terima/update-manifest', [\App\Http\Controllers\TandaTerimaController::class, 'updateManifest'])
            ->name('tanda-terima.update-manifest')
            ->middleware('can:tanda-terima-update');

        // 🕒 HISTORY KONTAINER (CONTAINER HISTORY)
        // ═══════════════════════════════════════════════════════════════════════
        Route::get('history-kontainer', [\App\Http\Controllers\HistoryKontainerController::class, 'index'])
            ->name('history-kontainer.index')
            ->middleware('can:master-kontainer-view');
        Route::patch('history-kontainer/{id}/tanggal', [\App\Http\Controllers\HistoryKontainerController::class, 'updateTanggal'])
            ->name('history-kontainer.update-tanggal')
            ->middleware('can:master-kontainer-update');
        Route::delete('history-kontainer/{id}', [\App\Http\Controllers\HistoryKontainerController::class, 'destroy'])
            ->name('history-kontainer.destroy')
            ->middleware('can:master-kontainer-delete');

        // Gerak Kontainer
        Route::get('gerak-kontainer', [\App\Http\Controllers\GerakKontainerController::class, 'index'])
            ->name('gerak-kontainer.index')
            ->middleware('can:gerak-kontainer-view');
        Route::get('gerak-kontainer/search', [\App\Http\Controllers\GerakKontainerController::class, 'search'])
            ->name('gerak-kontainer.search')
            ->middleware('can:gerak-kontainer-view');
        Route::post('gerak-kontainer', [\App\Http\Controllers\GerakKontainerController::class, 'store'])
            ->name('gerak-kontainer.store')
            ->middleware('can:gerak-kontainer-create');

        // ═══════════════════════════════════════════════════════════════════════
        // 📋 TANDA TERIMA TANPA SURAT JALAN MANAGEMENT
        // ═══════════════════════════════════════════════════════════════════════

        // Route untuk pilih tipe kontainer (harus sebelum resource route)
        Route::get('tanda-terima-tanpa-surat-jalan/pilih-tipe', [\App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class, 'pilihTipe'])
            ->name('tanda-terima-tanpa-surat-jalan.pilih-tipe')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-create');

        // Routes untuk bulk actions LCL (harus sebelum resource route)
        Route::get('tanda-terima-lcl/export', [\App\Http\Controllers\TandaTerimaLclController::class, 'bulkExport'])
            ->name('tanda-terima-lcl.export')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::get('tanda-terima-lcl/print', [\App\Http\Controllers\TandaTerimaLclController::class, 'bulkPrint'])
            ->name('tanda-terima-lcl.print')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::delete('tanda-terima-lcl/bulk-delete', [\App\Http\Controllers\TandaTerimaLclController::class, 'bulkDelete'])
            ->name('tanda-terima-lcl.bulk-delete')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-delete');

        Route::post('tanda-terima-lcl/validate-containers', [\App\Http\Controllers\TandaTerimaLclController::class, 'validateContainers'])
            ->name('tanda-terima-lcl.validate-containers')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::patch('tanda-terima-lcl/bulk-seal', [\App\Http\Controllers\TandaTerimaLclController::class, 'bulkSeal'])
            ->name('tanda-terima-lcl.bulk-seal')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::get('tanda-terima-lcl/stuffing', [\App\Http\Controllers\TandaTerimaLclController::class, 'stuffing'])
            ->name('tanda-terima-lcl.stuffing')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::get('tanda-terima-lcl/stuffing/export', [\App\Http\Controllers\TandaTerimaLclController::class, 'exportStuffing'])
            ->name('tanda-terima-lcl.stuffing.export')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::get('tanda-terima-lcl/stuffing/unstuffed', [\App\Http\Controllers\TandaTerimaLclController::class, 'unstuffedForStuffing'])
            ->name('tanda-terima-lcl.stuffing.unstuffed')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::post('tanda-terima-lcl/stuffing/process', [\App\Http\Controllers\TandaTerimaLclController::class, 'processStuffing'])
            ->name('tanda-terima-lcl.stuffing.process')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/seal', [\App\Http\Controllers\TandaTerimaLclController::class, 'sealKontainer'])
            ->name('tanda-terima-lcl.seal')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/unseal', [\App\Http\Controllers\TandaTerimaLclController::class, 'unsealKontainer'])
            ->name('tanda-terima-lcl.unseal')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/merge-batch', [\App\Http\Controllers\TandaTerimaLclController::class, 'mergeBatch'])
            ->name('tanda-terima-lcl.merge-batch')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/assign-container', [\App\Http\Controllers\TandaTerimaLclController::class, 'assignContainer'])
            ->name('tanda-terima-tanpa-surat-jalan.assign-container')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/bulk-split', [\App\Http\Controllers\TandaTerimaLclController::class, 'bulkSplit'])
            ->name('tanda-terima-lcl.bulk-split')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-create');

        Route::post('tanda-terima-lcl/bulk-stripping', [\App\Http\Controllers\TandaTerimaLclController::class, 'bulkStripping'])
            ->name('tanda-terima-lcl.bulk-stripping')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/get-barang-from-containers', [\App\Http\Controllers\TandaTerimaLclController::class, 'getBarangFromContainers'])
            ->name('tanda-terima-lcl.get-barang-from-containers')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::post('tanda-terima-lcl/get-barang-from-containers-by-nomor', [\App\Http\Controllers\TandaTerimaLclController::class, 'getBarangFromContainersByNomor'])
            ->name('tanda-terima-lcl.get-barang-from-containers-by-nomor')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::get('tanda-terima-lcl/show-container/{nomor_kontainer}', [\App\Http\Controllers\TandaTerimaLclController::class, 'showContainer'])
            ->name('tanda-terima-lcl.show-container')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::post('tanda-terima-lcl/{id}/remove-from-container', [\App\Http\Controllers\TandaTerimaLclController::class, 'removeFromContainer'])
            ->name('tanda-terima-lcl.remove-from-container');

        Route::post('tanda-terima-lcl/delete-container', [\App\Http\Controllers\TandaTerimaLclController::class, 'deleteContainer'])
            ->name('tanda-terima-lcl.delete-container')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-delete');

        Route::post('tanda-terima-lcl/{id}/sync-penerima-pengirim', [\App\Http\Controllers\TandaTerimaLclController::class, 'syncPenerimaPengirim'])
            ->name('tanda-terima-lcl.sync-penerima-pengirim')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::get('tanda-terima-lcl/{id}/print', [\App\Http\Controllers\TandaTerimaLclController::class, 'print'])
            ->name('tanda-terima-lcl.print-form')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        Route::get('tanda-terima-tanpa-surat-jalan/{tandaTerimaTanpaSuratJalan}/print', [\App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class, 'print'])
            ->name('tanda-terima-tanpa-surat-jalan.print')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        // Download image route for LCL (must be before resource route)
        Route::get('tanda-terima-lcl/{tandaTerimaTanpaSuratJalan}/download-image/{imageIndex}',
            [\App\Http\Controllers\TandaTerimaLclController::class, 'downloadImage'])
            ->name('tanda-terima-lcl.download-image')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        // Routes untuk LCL khusus menggunakan controller terpisah (setelah route spesifik)
        Route::resource('tanda-terima-lcl', \App\Http\Controllers\TandaTerimaLclController::class)
            ->middleware([
                'index' => 'can:tanda-terima-tanpa-surat-jalan-view',
                'create' => 'can:tanda-terima-tanpa-surat-jalan-create',
                'store' => 'can:tanda-terima-tanpa-surat-jalan-create',
                'show' => 'can:tanda-terima-tanpa-surat-jalan-view',
                'edit' => 'can:tanda-terima-tanpa-surat-jalan-update',
                'update' => 'can:tanda-terima-tanpa-surat-jalan-update',
                'destroy' => 'can:tanda-terima-tanpa-surat-jalan-delete',
            ]);

        // Route untuk create LCL khusus (backward compatibility)
        Route::get('tanda-terima-tanpa-surat-jalan/create-lcl', [\App\Http\Controllers\TandaTerimaLclController::class, 'create'])
            ->name('tanda-terima-tanpa-surat-jalan.create-lcl')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-create');

        // Bulk export (selected) for standard tanda terima tanpa surat jalan
        Route::get('tanda-terima-tanpa-surat-jalan/export', [\App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class, 'bulkExport'])
            ->name('tanda-terima-tanpa-surat-jalan.export')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        // Download image route (must be before resource route)
        Route::get('tanda-terima-tanpa-surat-jalan/{tandaTerimaTanpaSuratJalan}/download-image/{imageIndex}',
            [\App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class, 'downloadImage'])
            ->name('tanda-terima-tanpa-surat-jalan.download-image')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-view');

        // Route untuk add to prospek manual
        Route::post('tanda-terima-tanpa-surat-jalan/{tandaTerimaTanpaSuratJalan}/add-to-prospek', [\App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class, 'addToProspek'])
            ->name('tanda-terima-tanpa-surat-jalan.add-to-prospek')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::post('tanda-terima-lcl/{tandaTerimaLcl}/add-to-prospek', [\App\Http\Controllers\TandaTerimaLclController::class, 'addToProspek'])
            ->name('tanda-terima-lcl.add-to-prospek')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::resource('tanda-terima-tanpa-surat-jalan', \App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class)
            ->middleware([
                'index' => 'can:tanda-terima-tanpa-surat-jalan-view',
                'create' => 'can:tanda-terima-tanpa-surat-jalan-create',
                'store' => 'can:tanda-terima-tanpa-surat-jalan-create',
                'show' => 'can:tanda-terima-tanpa-surat-jalan-view',
                'edit' => 'can:tanda-terima-tanpa-surat-jalan-update',
                'update' => 'can:tanda-terima-tanpa-surat-jalan-update',
                'destroy' => 'can:tanda-terima-tanpa-surat-jalan-delete',
            ]);

        // Route Custom Tanda Terima Tanpa Surat Jalan Batam
        Route::get('tanda-terima-tanpa-surat-jalan-batam/export', function () {
            return back()->with('error', 'Fitur export belum diaktifkan untuk wilayah Batam.');
        })->name('tanda-terima-tanpa-surat-jalan-batam.export');

        Route::get('tanda-terima-tanpa-surat-jalan-batam/pilih-tipe', [\App\Http\Controllers\TandaTerimaTanpaSuratJalanBatamController::class, 'pilihTipe'])
            ->name('tanda-terima-tanpa-surat-jalan-batam.pilih-tipe')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-batam-create');

        // Route untuk create LCL khusus (backward compatibility jika ada pemisahan LCL)
        Route::get('tanda-terima-tanpa-surat-jalan-batam/create-lcl', [\App\Http\Controllers\TandaTerimaLclController::class, 'create'])
            ->name('tanda-terima-tanpa-surat-jalan-batam.create-lcl');

        Route::post('tanda-terima-tanpa-surat-jalan-batam/{id}/add-to-prospek', function () {
            return back()->with('error', 'Fitur ini belum diaktifkan untuk wilayah Batam.');
        })->name('tanda-terima-tanpa-surat-jalan-batam.add-to-prospek');

        Route::post('tanda-terima-tanpa-surat-jalan-batam/assign-container', function () {
            return back()->with('error', 'Fitur ini belum diaktifkan untuk wilayah Batam.');
        })->name('tanda-terima-tanpa-surat-jalan-batam.assign-container');

        Route::post('tanda-terima-tanpa-surat-jalan-batam/{id}/sync-penerima-pengirim', function () {
            return back()->with('error', 'Fitur ini belum diaktifkan untuk wilayah Batam.');
        })->name('tanda-terima-tanpa-surat-jalan-batam.sync-penerima-pengirim');

        Route::resource('tanda-terima-tanpa-surat-jalan-batam', \App\Http\Controllers\TandaTerimaTanpaSuratJalanBatamController::class)
            ->parameters([
                'tanda-terima-tanpa-surat-jalan-batam' => 'tandaTerimaBatam',
            ])
            ->middleware([
                'index' => 'can:tanda-terima-tanpa-surat-jalan-batam-view',
                'create' => 'can:tanda-terima-tanpa-surat-jalan-batam-create',
                'store' => 'can:tanda-terima-tanpa-surat-jalan-batam-create',
                'show' => 'can:tanda-terima-tanpa-surat-jalan-batam-view',
                'edit' => 'can:tanda-terima-tanpa-surat-jalan-batam-update',
                'update' => 'can:tanda-terima-tanpa-surat-jalan-batam-update',
                'destroy' => 'can:tanda-terima-tanpa-surat-jalan-batam-delete',
            ]);

        // Sync penerima dan pengirim (must be after resource or wait, it's specific POST with {id}, so after is fine if it does not conflict but better before so it's not caught by show method. Let's put it before)
        Route::post('tanda-terima-tanpa-surat-jalan/{id}/sync-penerima-pengirim', [\App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class, 'syncPenerimaPengirim'])
            ->name('tanda-terima-tanpa-surat-jalan.sync-penerima-pengirim')
            ->middleware('can:tanda-terima-tanpa-surat-jalan-update');

        Route::resource('tanda-terima-tanpa-surat-jalan', \App\Http\Controllers\TandaTerimaTanpaSuratJalanController::class)
            ->middleware([
                'index' => 'can:tanda-terima-tanpa-surat-jalan-view',
                'create' => 'can:tanda-terima-tanpa-surat-jalan-create',
                'store' => 'can:tanda-terima-tanpa-surat-jalan-create',
                'show' => 'can:tanda-terima-tanpa-surat-jalan-view',
                'edit' => 'can:tanda-terima-tanpa-surat-jalan-update',
                'update' => 'can:tanda-terima-tanpa-surat-jalan-update',
                'destroy' => 'can:tanda-terima-tanpa-surat-jalan-delete',
            ]);

        // Gate In AJAX Routes (must be defined BEFORE resource route to avoid conflicts)
        Route::get('gate-in/get-kontainers', [\App\Http\Controllers\GateInController::class, 'getKontainers'])
            ->name('gate-in.get-kontainers')
            ->middleware('can:gate-in-view');

        Route::get('gate-in/get-kontainers-surat-jalan', [\App\Http\Controllers\GateInController::class, 'getKontainersSuratJalan'])
            ->name('gate-in.get-kontainers-surat-jalan')
            ->middleware('can:gate-in-view');

        Route::get('gate-in/get-gudang-by-kegiatan', [\App\Http\Controllers\GateInController::class, 'getGudangByKegiatan'])
            ->name('gate-in.get-gudang-by-kegiatan')
            ->middleware('can:gate-in-view');

        Route::get('gate-in/get-kontainer-by-kegiatan', [\App\Http\Controllers\GateInController::class, 'getKontainerByKegiatan'])
            ->name('gate-in.get-kontainer-by-kegiatan')
            ->middleware('can:gate-in-view');

        Route::get('gate-in/get-muatan-by-kegiatan', [\App\Http\Controllers\GateInController::class, 'getMuatanByKegiatan'])
            ->name('gate-in.get-muatan-by-kegiatan')
            ->middleware('can:gate-in-view');

        Route::get('gate-in/calculate-total', [\App\Http\Controllers\GateInController::class, 'calculateTotal'])
            ->name('gate-in.calculate-total')
            ->middleware('can:gate-in-view');

        // Gate In Management Routes
        Route::resource('gate-in', \App\Http\Controllers\GateInController::class)
            ->middleware([
                'index' => 'can:gate-in-view',
                'create' => 'can:gate-in-create',
                'store' => 'can:gate-in-create',
                'show' => 'can:gate-in-view',
                'edit' => 'can:gate-in-update',
                'update' => 'can:gate-in-update',
                'destroy' => 'can:gate-in-delete',
            ]);

        Route::post('gate-in/{gateIn}/add-kontainer', [\App\Http\Controllers\GateInController::class, 'addKontainer'])
            ->name('gate-in.add-kontainer')
            ->middleware('can:gate-in-update');

        Route::post('gate-in/{gateIn}/remove-kontainer', [\App\Http\Controllers\GateInController::class, 'removeKontainer'])
            ->name('gate-in.remove-kontainer')
            ->middleware('can:gate-in-update');

        Route::patch('gate-in/{gateIn}/update-status', [\App\Http\Controllers\GateInController::class, 'updateStatus'])
            ->name('gate-in.update-status')
            ->middleware('can:gate-in-update');

        // 📦 KONTAINER DALAM PERJALANAN ROUTES
        // ═══════════════════════════════════════════════════════════════════════
        Route::get('kontainer-perjalanan', [\App\Http\Controllers\KontainerPerjalananController::class, 'index'])
            ->name('kontainer-perjalanan.index')
            ->middleware('can:checkpoint-kontainer-keluar-view');

    });

    // Test route for AJAX debugging
    Route::get('/test-gate-in-ajax', function () {
        return view('test-gate-in-ajax');
    })->middleware('auth');

    // ═══════════════════════════════════════════════════════════════════════
    // �🔗 SPECIAL ROUTES (Outside Master Group)
    // ═══════════════════════════════════════════════════════════════════════

    // Route master.karyawan.index di luar group master untuk konsistensi dengan view
    Route::get('master/karyawan', [KaryawanController::class, 'index'])
        ->name('master.karyawan.index')
        ->middleware('can:master-karyawan-view');

    /*
    |===========================================================================
    | 📄 BUSINESS PROCESS ROUTES (Permohonan, Pranota, Pembayaran)
    |===========================================================================
    | Core business workflows and document processing
    */

    // ═══════════════════════════════════════════════════════════════════════
    // 📋 PRANOTA (INVOICE) MANAGEMENT - Granular Permissions
    // ═══════════════════════════════════════════════════════════════════════

    // Pranota Ongkos Truk
    Route::prefix('pranota-ongkos-truk')->name('pranota-ongkos-truk.')->middleware(['auth'])->group(function () {
        Route::get('/', [PranotaOngkosTrukController::class, 'index'])->name('index');
        Route::get('/create', [PranotaOngkosTrukController::class, 'create'])->name('create');
        Route::get('/generate-nomor', [PranotaOngkosTrukController::class, 'generateNomorPranota'])->name('generate-nomor');
        Route::get('/get-preview-data', [PranotaOngkosTrukController::class, 'getPreviewData'])->name('get-preview-data');
        Route::post('/', [PranotaOngkosTrukController::class, 'store'])->name('store');
        Route::get('/{id}', [PranotaOngkosTrukController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [PranotaOngkosTrukController::class, 'edit'])->name('edit');
        Route::put('/{id}', [PranotaOngkosTrukController::class, 'update'])->name('update');
        Route::get('/{id}/print', [PranotaOngkosTrukController::class, 'print'])->name('print');
        Route::get('/{id}/analysis', [PranotaOngkosTrukController::class, 'analysis'])->name('analysis');
        Route::get('/{id}/analysis-preview', [PranotaOngkosTrukController::class, 'analysisPreview'])->name('analysis-preview');
        Route::get('/{id}/export', [PranotaOngkosTrukController::class, 'export'])->name('export');
        Route::get('/{id}/export-2', [PranotaOngkosTrukController::class, 'export2'])->name('export-2');
        Route::delete('/{id}', [PranotaOngkosTrukController::class, 'destroy'])->name('destroy');
    });

    // --- Rute Pranota & Pembayaran Pranota Tagihan Kontainer ---
    // Tagihan Kontainer Sewa feature removed - routes deleted to allow clean rebuild

    /*
    |===========================================================================
    | 💳 PAYMENT MANAGEMENT ROUTES - Granular Permission System
    |===========================================================================
    | All payment processing with detailed permission control
    */

    // 💰 PEMBAYARAN PRANOTA ONGKOS TRUK
    Route::prefix('pembayaran-pranota-ongkos-truk')->name('pembayaran-pranota-ongkos-truk.')->middleware(['auth'])->group(function () {
        Route::get('/', [PembayaranPranotaOngkosTrukController::class, 'index'])
            ->name('index')
            ->middleware('can:pembayaran-pranota-ongkos-truk-view');
        Route::get('/create', [PembayaranPranotaOngkosTrukController::class, 'create'])
            ->name('create')
            ->middleware('can:pembayaran-pranota-ongkos-truk-create');
        Route::get('/generate-nomor', [PembayaranPranotaOngkosTrukController::class, 'generateNomor'])
            ->name('generate-nomor')
            ->middleware('can:pembayaran-pranota-ongkos-truk-create');
        Route::post('/', [PembayaranPranotaOngkosTrukController::class, 'store'])
            ->name('store')
            ->middleware('can:pembayaran-pranota-ongkos-truk-create');
        Route::get('/{pembayaran}/edit', [PembayaranPranotaOngkosTrukController::class, 'edit'])
            ->name('edit')
            ->middleware('can:pembayaran-pranota-ongkos-truk-edit');
        Route::put('/{pembayaran}', [PembayaranPranotaOngkosTrukController::class, 'update'])
            ->name('update')
            ->middleware('can:pembayaran-pranota-ongkos-truk-edit');
        Route::get('/{pembayaran}', [PembayaranPranotaOngkosTrukController::class, 'show'])
            ->name('show')
            ->middleware('can:pembayaran-pranota-ongkos-truk-view');
        Route::delete('/{pembayaran}', [PembayaranPranotaOngkosTrukController::class, 'destroy'])
            ->name('destroy')
            ->middleware('can:pembayaran-pranota-ongkos-truk-delete');
        Route::post('/{pembayaran}/sync-coa', [PembayaranPranotaOngkosTrukController::class, 'syncToCoa'])
            ->name('sync-coa')
            ->middleware('can:pembayaran-pranota-ongkos-truk-create');
    });

    // 📄 Pranota Surat Jalan - DISABLED (Replaced with Pranota Uang Jalan)
    // Route::prefix('pranota-surat-jalan')->name('pranota-surat-jalan.')->middleware(['auth'])->group(function () {
    //     // Routes disabled - functionality moved to pranota-uang-jalan
    // });

    // ═══════════════════════════════════════════════════════════════════════
    // 💰 PEMBAYARAN PRANOTA SURAT JALAN (Delivery Note Payment)
    // ═══════════════════════════════════════════════════════════════════════

    Route::prefix('pembayaran-pranota-surat-jalan')
        ->name('pembayaran-pranota-surat-jalan.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [PembayaranPranotaSuratJalanController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-surat-jalan-view');
            Route::get('/create', [PembayaranPranotaSuratJalanController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-surat-jalan-create');
            Route::post('/', [PembayaranPranotaSuratJalanController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-surat-jalan-create');
            Route::get('/{pembayaranPranotaSuratJalan}', [PembayaranPranotaSuratJalanController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-surat-jalan-view');
            Route::get('/{pembayaranPranotaSuratJalan}/edit', [PembayaranPranotaSuratJalanController::class, 'edit'])
                ->name('edit')
                ->middleware('can:pembayaran-pranota-surat-jalan-edit');
            Route::put('/{pembayaranPranotaSuratJalan}', [PembayaranPranotaSuratJalanController::class, 'update'])
                ->name('update')
                ->middleware('can:pembayaran-pranota-surat-jalan-edit');
            Route::delete('/{pembayaranPranotaSuratJalan}', [PembayaranPranotaSuratJalanController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-surat-jalan-delete');

            // Additional granular routes
            Route::get('/generate-nomor', [PembayaranPranotaSuratJalanController::class, 'generatePaymentNumber'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-surat-jalan-create');
        });

    // 💰 PEMBAYARAN PRANOTA UANG JALAN (Travel Allowance Payment)
    // ═══════════════════════════════════════════════════════════════════════

    Route::prefix('pembayaran-pranota-uang-jalan')
        ->name('pembayaran-pranota-uang-jalan.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [PembayaranPranotaUangJalanController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-uang-jalan-view');
            Route::get('/create', [PembayaranPranotaUangJalanController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-uang-jalan-create');
            Route::get('/generate-nomor', [PembayaranPranotaUangJalanController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-uang-jalan-create');
            Route::post('/', [PembayaranPranotaUangJalanController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-uang-jalan-create');
            Route::get('/{pembayaranPranotaUangJalan}', [PembayaranPranotaUangJalanController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-uang-jalan-view');
            Route::get('/{pembayaranPranotaUangJalan}/edit', [PembayaranPranotaUangJalanController::class, 'edit'])
                ->name('edit')
                ->middleware('can:pembayaran-pranota-uang-jalan-edit');
            Route::put('/{pembayaranPranotaUangJalan}', [PembayaranPranotaUangJalanController::class, 'update'])
                ->name('update')
                ->middleware('can:pembayaran-pranota-uang-jalan-edit');
            Route::delete('/{pembayaranPranotaUangJalan}', [PembayaranPranotaUangJalanController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-uang-jalan-delete');
            Route::delete('/{pembayaranPranotaUangJalan}/pranota/{pranotaUangJalan}', [PembayaranPranotaUangJalanController::class, 'removePranota'])
                ->name('remove-pranota')
                ->middleware('can:pembayaran-pranota-uang-jalan-delete');
            Route::post('/update-date', [PembayaranPranotaUangJalanController::class, 'updateDate'])
                ->name('update-date')
                ->middleware('can:pembayaran-pranota-uang-jalan-edit');
            Route::post('/{pembayaranPranotaUangJalan}/sync-coa', [PembayaranPranotaUangJalanController::class, 'syncCoa'])
                ->name('sync-coa')
                ->middleware('can:pembayaran-pranota-uang-jalan-edit');
            Route::post('/{pembayaranPranotaUangJalan}/update-total', [PembayaranPranotaUangJalanController::class, 'updateTotal'])
                ->name('update-total')
                ->middleware('can:pembayaran-pranota-uang-jalan-edit');
        });

    // 💰 PEMBAYARAN PRANOTA LEMBUR (Overtime Payment)
    Route::prefix('pembayaran-pranota-lembur')
        ->name('pembayaran-pranota-lembur.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-lembur-view');
            Route::get('/create', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-lembur-create');
            Route::get('/generate-nomor', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-lembur-create');
            Route::post('/', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-lembur-create');
            Route::get('/{pembayaranPranotaLembur}', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-lembur-view');
            Route::get('/{pembayaranPranotaLembur}/edit', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'edit'])
                ->name('edit')
                ->middleware('can:pembayaran-pranota-lembur-edit');
            Route::put('/{pembayaranPranotaLembur}', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'update'])
                ->name('update')
                ->middleware('can:pembayaran-pranota-lembur-edit');
            Route::delete('/{pembayaranPranotaLembur}', [\App\Http\Controllers\PembayaranPranotaLemburController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-lembur-delete');
        });

    // 💰 PEMBAYARAN PRANOTA RIT (Rit Payment)
    // ═══════════════════════════════════════════════════════════════════════
    Route::prefix('pembayaran-pranota-rit')
        ->name('pembayaran-pranota-rit.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [PembayaranPranotaRitController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-rit-view');
            Route::get('/create', [PembayaranPranotaRitController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-rit-create');
            Route::get('/generate-nomor', [PembayaranPranotaRitController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-rit-create');
            Route::post('/', [PembayaranPranotaRitController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-rit-create');
            Route::get('/{pembayaranPranotaRit}', [PembayaranPranotaRitController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-rit-view');
            Route::delete('/{pembayaranPranotaRit}', [PembayaranPranotaRitController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-rit-delete');
        });

    // 💰 PEMBAYARAN PRANOTA RIT KENEK
    // ═══════════════════════════════════════════════════════════════════════
    Route::prefix('pembayaran-pranota-rit-kenek')
        ->name('pembayaran-pranota-rit-kenek.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [App\Http\Controllers\PembayaranPranotaRitKenekController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-rit-kenek-view');
            Route::get('/create', [App\Http\Controllers\PembayaranPranotaRitKenekController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-rit-kenek-create');
            Route::get('/generate-nomor', [App\Http\Controllers\PembayaranPranotaRitKenekController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-rit-kenek-create');
            Route::post('/', [App\Http\Controllers\PembayaranPranotaRitKenekController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-rit-kenek-create');
            Route::get('/{id}', [App\Http\Controllers\PembayaranPranotaRitKenekController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-rit-kenek-view');
            Route::delete('/{id}', [App\Http\Controllers\PembayaranPranotaRitKenekController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-rit-kenek-delete');
        });

    // 💰 PEMBAYARAN PRANOTA STOCK
    Route::prefix('pembayaran-pranota-stock')
        ->name('pembayaran-pranota-stock.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-stock-view');
            Route::get('/create', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-stock-create');
            Route::get('/generate-nomor', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-stock-create');
            Route::post('/', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-stock-create');
            Route::get('/{id}', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-stock-view');
            Route::get('/{id}/edit', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'edit'])
                ->name('edit')
                ->middleware('can:pembayaran-pranota-stock-edit');
            Route::patch('/{id}', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'update'])
                ->name('update')
                ->middleware('can:pembayaran-pranota-stock-edit');
            Route::delete('/{id}', [\App\Http\Controllers\PembayaranPranotaStockController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-stock-delete');
        });

    // 💰 PEMBAYARAN PRANOTA UANG JALAN BONGKARAN (Travel Allowance Payment Bongkaran)
    Route::prefix('pembayaran-pranota-uang-jalan-bongkaran')
        ->name('pembayaran-pranota-uang-jalan-bongkaran.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-view');
            Route::get('/create', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-create');
            Route::get('/generate-nomor', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-create');
            Route::post('/', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-create');
            Route::get('/{pembayaran}', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-view');
            Route::get('/{pembayaran}/edit', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'edit'])
                ->name('edit')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-edit');
            Route::put('/{pembayaran}', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'update'])
                ->name('update')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-edit');
            Route::delete('/{pembayaran}', [\App\Http\Controllers\PembayaranPranotaUangJalanBongkaranController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-uang-jalan-bongkaran-delete');
        });

    // 💰 PEMBAYARAN PRANOTA UANG JALAN BATAM (Travel Allowance Payment Batam)
    Route::prefix('pembayaran-pranota-uang-jalan-batam')
        ->name('pembayaran-pranota-uang-jalan-batam.')
        ->middleware(['auth'])
        ->group(function () {
            Route::get('/', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'index'])
                ->name('index')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-view');
            Route::get('/create', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'create'])
                ->name('create')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-create');
            Route::get('/generate-nomor', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'generateNomor'])
                ->name('generate-nomor')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-create');
            Route::post('/', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'store'])
                ->name('store')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-create');
            Route::get('/{pembayaran}', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'show'])
                ->name('show')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-view');
            Route::get('/{pembayaran}/edit', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'edit'])
                ->name('edit')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-edit');
            Route::put('/{pembayaran}', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'update'])
                ->name('update')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-edit');
            Route::delete('/{pembayaran}', [\App\Http\Controllers\PembayaranPranotaUangJalanBatamController::class, 'destroy'])
                ->name('destroy')
                ->middleware('can:pembayaran-pranota-uang-jalan-batam-delete');
        });

    /*
    |===========================================================================
    | 🚚 SUPIR (DRIVER) SPECIFIC ROUTES - Role-Based Access
    |===========================================================================
    | Special routes for driver role with checkpoint functionality
    */

    // ═══════════════════════════════════════════════════════════════════════
    // 🚚 SUPIR DASHBOARD & CHECKPOINT MANAGEMENT
    // ═══════════════════════════════════════════════════════════════════════

    Route::prefix('supir')->name('supir.')->middleware(['auth'])->group(function () {
        Route::get('/dashboard', [SupirDashboardController::class, 'index'])
            ->name('dashboard');

        // OB Muat (Operasi Bongkar Muat) - Kapal & Voyage selection
        Route::get('/ob-muat', [SupirDashboardController::class, 'obMuat'])
            ->name('ob-muat');
        Route::post('/ob-muat', [SupirDashboardController::class, 'obMuatStore'])
            ->name('ob-muat.store');

        // OB Muat Index - Daftar kontainer berdasarkan kapal & voyage
        Route::get('/ob-muat/index', [SupirDashboardController::class, 'obMuatIndex'])
            ->name('ob-muat.index');

        // OB Muat Process - Proses data OB Muat langsung
        Route::post('/ob-muat/process', [SupirDashboardController::class, 'obMuatProcess'])
            ->name('ob-muat.process');

        // OB Bongkar (Operasi Bongkar) - Kapal & Voyage selection
        Route::get('/ob-bongkar', [SupirDashboardController::class, 'obBongkar'])
            ->name('ob-bongkar');
        Route::post('/ob-bongkar', [SupirDashboardController::class, 'obBongkarStore'])
            ->name('ob-bongkar.store');

        // OB Bongkar Index - Daftar kontainer berdasarkan kapal & voyage
        Route::get('/ob-bongkar/index', [SupirDashboardController::class, 'obBongkarIndex'])
            ->name('ob-bongkar.index');

        // OB Bongkar Process - Proses data OB Bongkar langsung
        Route::post('/ob-bongkar/process', [SupirDashboardController::class, 'obBongkarProcess'])
            ->name('ob-bongkar.process');

        // Checkpoint management for drivers
        Route::get('/checkpoint-kedatangan/{type}/{id}', [\App\Http\Controllers\CheckpointArrivalController::class, 'create'])
            ->where('type', 'muatan|bongkaran|bongkaran_batam')->whereNumber('id')->name('checkpoint.arrival.create');
        Route::post('/checkpoint-kedatangan/{type}/{id}', [\App\Http\Controllers\CheckpointArrivalController::class, 'store'])
            ->where('type', 'muatan|bongkaran|bongkaran_batam')->whereNumber('id')->name('checkpoint.arrival.store');
        // Checkpoint management for surat jalan
        Route::get('/surat-jalan/{suratJalan}/checkpoint', [CheckpointController::class, 'createSuratJalan'])
            ->name('checkpoint.create-surat-jalan');
        Route::post('/surat-jalan/{suratJalan}/checkpoint', [CheckpointController::class, 'storeSuratJalan'])
            ->name('checkpoint.store-surat-jalan');

        // Checkpoint management for surat jalan bongkaran
        Route::get('/surat-jalan-bongkaran/{id}/checkpoint', [CheckpointController::class, 'createSuratJalanBongkaran'])
            ->name('checkpoint.create-surat-jalan-bongkaran');
        Route::post('/surat-jalan-bongkaran/{id}/checkpoint', [CheckpointController::class, 'storeSuratJalanBongkaran'])
            ->name('checkpoint.store-surat-jalan-bongkaran');

        // API for kontainer search
        Route::get('/api/kontainer/search', [\App\Http\Controllers\Api\KontainerSearchController::class, 'search'])
            ->name('api.kontainer.search');

        // Cek Kendaraan
        Route::get('/cek-kendaraan', [\App\Http\Controllers\SupirCekKendaraanController::class, 'index'])
            ->name('cek-kendaraan.index');
        Route::get('/cek-kendaraan/create', [\App\Http\Controllers\SupirCekKendaraanController::class, 'create'])
            ->name('cek-kendaraan.create');
        Route::post('/cek-kendaraan', [\App\Http\Controllers\SupirCekKendaraanController::class, 'store'])
            ->name('cek-kendaraan.store');
        Route::get('/cek-kendaraan/{cekKendaraan}', [\App\Http\Controllers\SupirCekKendaraanController::class, 'show'])
            ->name('cek-kendaraan.show');

        // Isi Bensin
        Route::get('/isi-bensin', [SupirDashboardController::class, 'isiBensin'])
            ->name('isi-bensin');
        Route::post('/isi-bensin', [SupirDashboardController::class, 'isiBensinStore'])
            ->name('isi-bensin.store');
    });

    // Minimal CRUD routes for new simplified Tagihan Kontainer Sewa (daftar)
    // Controller should be implemented as resourceful controller: index, create, store, show, edit, update, destroy
    // Download CSV template for daftar tagihan

    // Import page (UI for import) - GET route must come BEFORE POST route

    // Import CSV upload endpoint (legacy - for backward compatibility)

    // Process import (handle file upload and processing)

    // Import CSV via modal (new AJAX endpoint)

    // Export data to CSV

    // Export template (Excel/CSV template download)

    // Import CSV with automatic grouping (legacy route)

    // Test import page (temporary debug route)

    // Debug import endpoint

    // Update adjustment endpoint

    // Update adjustment note endpoint

    // Update vendor info endpoint

    // Update group info endpoint

    // AJAX endpoint: compute DPP from pricelist (for create/edit forms)

    // Generate invoice number (must be before resource routes to avoid conflict)

    // Individual routes with specific middleware instead of resource

    // Bulk operations for daftar tagihan kontainer sewa

    // Group management routes

    // Invoice Kontainer Sewa routes - menggunakan permission tagihan-kontainer-sewa

    // API route for transaction detail modal

});

// Profile Management Routes (for all authenticated users)
Route::middleware(['auth'])->group(function () {
    Route::prefix('profile')->group(function () {
        Route::get('/', [\App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
        Route::get('/edit', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/account', [\App\Http\Controllers\ProfileController::class, 'updateAccount'])->name('profile.update.account');
        Route::put('/personal', [\App\Http\Controllers\ProfileController::class, 'updatePersonal'])->name('profile.update.personal');
        Route::post('/avatar', [\App\Http\Controllers\ProfileController::class, 'updateAvatar'])->name('profile.update.avatar');
        Route::delete('/delete', [\App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

// Authenticated routes group (continued)
Route::middleware(['auth'])->group(function () {
    Route::get('tracking-transaksi/suggestions', [\App\Http\Controllers\TrackingTransaksiController::class, 'suggestions'])
        ->name('tracking-transaksi.suggestions');
    Route::get('tracking-transaksi', [\App\Http\Controllers\TrackingTransaksiController::class, 'index'])
        ->name('tracking-transaksi.index');

    // Dashboard perjalanan kendaraan dari rekap GPS harian
    Route::get('dashboard-perjalanan-kendaraan', [\App\Http\Controllers\DashboardPerjalananKendaraanController::class, 'index'])
        ->name('dashboard-perjalanan-kendaraan.index');
    Route::post('dashboard-perjalanan-kendaraan/ranking-explanation', [\App\Http\Controllers\DashboardPerjalananKendaraanController::class, 'explainRanking'])
        ->name('dashboard-perjalanan-kendaraan.explain-ranking');

    // GPS Tracking Routes
    Route::prefix('gps-tracking')->name('gps-tracking.')->group(function () {
        Route::get('/', [\App\Http\Controllers\GpsTrackingController::class, 'index'])->name('index');
        Route::get('/latest-locations', [\App\Http\Controllers\GpsTrackingController::class, 'getLatestLocations'])->name('latest-locations');
        Route::get('/history/{mobil_id}', [\App\Http\Controllers\GpsTrackingController::class, 'getHistory'])->name('history');
    });

    // Tagihan CAT routes
    Route::post('tagihan-cat/bulk-delete', [TagihanCatController::class, 'bulkDelete'])
        ->name('tagihan-cat.bulk-delete')
        ->middleware('can:tagihan-cat-delete');
    Route::post('tagihan-cat/bulk-update-status', [TagihanCatController::class, 'bulkUpdateStatus'])
        ->name('tagihan-cat.bulk-update-status')
        ->middleware('can:tagihan-cat-update');
    Route::get('tagihan-cat', [TagihanCatController::class, 'index'])
        ->name('tagihan-cat.index')
        ->middleware('can:tagihan-cat-view');
    Route::get('tagihan-cat/create', [TagihanCatController::class, 'create'])
        ->name('tagihan-cat.create')
        ->middleware('can:tagihan-cat-create');
    Route::post('tagihan-cat', [TagihanCatController::class, 'store'])
        ->name('tagihan-cat.store')
        ->middleware('can:tagihan-cat-create');
    Route::get('tagihan-cat/{tagihanCat}', [TagihanCatController::class, 'show'])
        ->name('tagihan-cat.show')
        ->middleware('can:tagihan-cat-view');
    Route::get('tagihan-cat/{tagihanCat}/edit', [TagihanCatController::class, 'edit'])
        ->name('tagihan-cat.edit')
        ->middleware('can:tagihan-cat-update');
    Route::put('tagihan-cat/{tagihanCat}', [TagihanCatController::class, 'update'])
        ->name('tagihan-cat.update')
        ->middleware('can:tagihan-cat-update');
    Route::delete('tagihan-cat/{tagihanCat}', [TagihanCatController::class, 'destroy'])
        ->name('tagihan-cat.destroy')
        ->middleware('can:tagihan-cat-delete');

    Route::get('pembayaran-pranota-batam', [\App\Http\Controllers\PembayaranPranotaBatamController::class, 'index'])
        ->name('pembayaran-pranota-batam.index')->middleware('can:pembayaran-pranota-batam-view');
    Route::get('pembayaran-pranota-batam/create', [\App\Http\Controllers\PembayaranPranotaBatamController::class, 'create'])
        ->name('pembayaran-pranota-batam.create')->middleware('can:pembayaran-pranota-batam-create');
    Route::post('pembayaran-pranota-batam', [\App\Http\Controllers\PembayaranPranotaBatamController::class, 'store'])
        ->name('pembayaran-pranota-batam.store')->middleware('can:pembayaran-pranota-batam-create');
    Route::get('pembayaran-pranota-batam/{pembayaranPranotaBatam}/edit', [\App\Http\Controllers\PembayaranPranotaBatamController::class, 'edit'])
        ->name('pembayaran-pranota-batam.edit')->middleware('can:pembayaran-pranota-batam-edit');
    Route::put('pembayaran-pranota-batam/{pembayaranPranotaBatam}', [\App\Http\Controllers\PembayaranPranotaBatamController::class, 'update'])
        ->name('pembayaran-pranota-batam.update')->middleware('can:pembayaran-pranota-batam-edit');
    Route::get('pembayaran-pranota-batam/{pembayaranPranotaBatam}', [\App\Http\Controllers\PembayaranPranotaBatamController::class, 'show'])
        ->name('pembayaran-pranota-batam.show')->middleware('can:pembayaran-pranota-batam-view');

    Route::get('pranota-tagihan-lain-lain-batam', [\App\Http\Controllers\PranotaTagihanLainLainBatamController::class, 'index'])
        ->name('pranota-tagihan-lain-lain-batam.index')
        ->middleware('can:pranota-tagihan-lain-lain-batam-view');
    Route::get('pranota-tagihan-lain-lain-batam/{pranotaTagihanLainLainBatam}/print', [\App\Http\Controllers\PranotaTagihanLainLainBatamController::class, 'print'])
        ->name('pranota-tagihan-lain-lain-batam.print')
        ->middleware('can:pranota-tagihan-lain-lain-batam-view');
    Route::delete('pranota-tagihan-lain-lain-batam/{pranotaTagihanLainLainBatam}', [\App\Http\Controllers\PranotaTagihanLainLainBatamController::class, 'destroy'])
        ->name('pranota-tagihan-lain-lain-batam.destroy')
        ->middleware('can:pranota-tagihan-lain-lain-batam-delete');
    Route::get('pranota-tagihan-lain-lain-batam/{pranotaTagihanLainLainBatam}', [\App\Http\Controllers\PranotaTagihanLainLainBatamController::class, 'show'])
        ->name('pranota-tagihan-lain-lain-batam.show')
        ->middleware('can:pranota-tagihan-lain-lain-batam-view');
    Route::post('tagihan-lain-lain-batam/pranota', [\App\Http\Controllers\TagihanServiceKendaraanBatamController::class, 'storePranota'])
        ->name('tagihan-lain-lain-batam.pranota.store')
        ->middleware('can:pranota-tagihan-lain-lain-batam-create');
    Route::resource('tagihan-lain-lain-batam', \App\Http\Controllers\TagihanServiceKendaraanBatamController::class)
        ->names('tagihan-lain-lain-batam')
        ->except(['show'])
        ->parameters(['tagihan-lain-lain-batam' => 'serviceTagihan'])
        ->middleware([
            'index' => 'can:tagihan-service-kendaraan-batam-view',
            'create' => 'can:tagihan-service-kendaraan-batam-create',
            'store' => 'can:tagihan-service-kendaraan-batam-create',
            'edit' => 'can:tagihan-service-kendaraan-batam-update',
            'update' => 'can:tagihan-service-kendaraan-batam-update',
            'destroy' => 'can:tagihan-service-kendaraan-batam-delete',
        ]);

    Route::get('tagihan-service-kendaraan-batam/{path?}', function () {
        return redirect()->route('tagihan-lain-lain-batam.index', [], 301);
    })->where('path', '.*')->name('tagihan-service-kendaraan-batam.legacy');

    // Tagihan Pelindo routes
    Route::get('tagihan-pelindo', [\App\Http\Controllers\TagihanPelindoController::class, 'index'])
        ->name('tagihan-pelindo.index')
        ->middleware('can:tagihan-pelindo-view');
    Route::get('tagihan-pelindo/create', [\App\Http\Controllers\TagihanPelindoController::class, 'create'])
        ->name('tagihan-pelindo.create')
        ->middleware('can:tagihan-pelindo-create');
    Route::post('tagihan-pelindo', [\App\Http\Controllers\TagihanPelindoController::class, 'store'])
        ->name('tagihan-pelindo.store')
        ->middleware('can:tagihan-pelindo-create');
    Route::get('tagihan-pelindo/{tagihanPelindo}', [\App\Http\Controllers\TagihanPelindoController::class, 'show'])
        ->name('tagihan-pelindo.show')
        ->middleware('can:tagihan-pelindo-view');
    Route::get('tagihan-pelindo/{tagihanPelindo}/edit', [\App\Http\Controllers\TagihanPelindoController::class, 'edit'])
        ->name('tagihan-pelindo.edit')
        ->middleware('can:tagihan-pelindo-edit');
    Route::put('tagihan-pelindo/{tagihanPelindo}', [\App\Http\Controllers\TagihanPelindoController::class, 'update'])
        ->name('tagihan-pelindo.update')
        ->middleware('can:tagihan-pelindo-edit');
    Route::delete('tagihan-pelindo/{tagihanPelindo}', [\App\Http\Controllers\TagihanPelindoController::class, 'destroy'])
        ->name('tagihan-pelindo.destroy')
        ->middleware('can:tagihan-pelindo-delete');

    // Rincian Kontainer Pelindo routes
    Route::get('rincian-kontainer-pelindo', [\App\Http\Controllers\RincianKontainerPelindoController::class, 'index'])
        ->name('rincian-kontainer-pelindo.index')
        ->middleware('can:tagihan-pelindo-view');
    Route::delete('rincian-kontainer-pelindo/{id}', [\App\Http\Controllers\RincianKontainerPelindoController::class, 'destroy'])
        ->name('rincian-kontainer-pelindo.destroy')
        ->middleware('can:tagihan-pelindo-delete');

    // OB (Operasional Bongkaran) routes
    Route::get('ob', [\App\Http\Controllers\ObController::class, 'index'])
        ->name('ob.index')
        ->middleware('can:ob-view');
    Route::get('ob/print', [\App\Http\Controllers\ObController::class, 'print'])
        ->name('ob.print')
        ->middleware('can:ob-view');
    Route::get('ob/export', [\App\Http\Controllers\ObController::class, 'exportExcel'])
        ->name('ob.export')
        ->middleware('can:ob-view');
    Route::get('ob/get-voyage-by-kapal', [\App\Http\Controllers\ObController::class, 'getVoyageByKapal'])
        ->name('ob.get-voyage-by-kapal')
        ->middleware('can:ob-view');
    Route::get('ob/get-kapal-bongkar', [\App\Http\Controllers\ObController::class, 'getKapalBongkar'])
        ->name('ob.get-kapal-bongkar')
        ->middleware('can:ob-view');
    Route::get('ob/get-kapal-muat', [\App\Http\Controllers\ObController::class, 'getKapalMuat'])
        ->name('ob.get-kapal-muat')
        ->middleware('can:ob-view');
    Route::get('ob/get-voyage-bongkar', [\App\Http\Controllers\ObController::class, 'getVoyageBongkar'])
        ->name('ob.get-voyage-bongkar')
        ->middleware('can:ob-view');
    Route::get('ob/get-voyage-muat', [\App\Http\Controllers\ObController::class, 'getVoyageMuat'])
        ->name('ob.get-voyage-muat')
        ->middleware('can:ob-view');

    Route::post('ob/select', [\App\Http\Controllers\ObController::class, 'selectShipVoyage'])
        ->name('ob.select')
        ->middleware('can:ob-view');
    Route::get('ob/mobil-panjang-candidates', [\App\Http\Controllers\ObController::class, 'mobilPanjangCandidates'])
        ->name('ob.mobil-panjang-candidates')->middleware('can:ob-view');
    Route::post('ob/mark-mobil-panjang', [\App\Http\Controllers\ObController::class, 'markMobilPanjang'])
        ->name('ob.mark-mobil-panjang')->middleware('can:ob-view');
    Route::post('ob/mark-as-ob', [\App\Http\Controllers\ObController::class, 'markAsOB'])
        ->name('ob.mark-as-ob')
        ->middleware('can:ob-view');
    Route::post('ob/mark-as-ob-bl', [\App\Http\Controllers\ObController::class, 'markAsOBBl'])
        ->name('ob.mark-as-ob-bl')
        ->middleware('can:ob-view');
    Route::post('ob/update-supir', [\App\Http\Controllers\ObController::class, 'updateSupir'])
        ->name('ob.update-supir')
        ->middleware('can:ob-view');
    Route::post('ob/update-supir-bl', [\App\Http\Controllers\ObController::class, 'updateSupirBl'])
        ->name('ob.update-supir-bl')
        ->middleware('can:ob-view');
    Route::post('ob/process-tl', [\App\Http\Controllers\ObController::class, 'processTL'])
        ->name('ob.process-tl')
        ->middleware('can:ob-view');
    Route::get('ob/gudang-asal', [\App\Http\Controllers\ObAntarGudangController::class, 'gudangAsal'])
        ->name('ob.gudang-asal')
        ->middleware('can:ob-view');
    Route::post('ob/process-tl-bongkar', [\App\Http\Controllers\ObController::class, 'processTLBongkar'])
        ->name('ob.process-tl-bongkar')
        ->middleware('can:ob-view');
    Route::post('ob/process-tl-bongkar-voyage', [\App\Http\Controllers\ObController::class, 'processTLBongkarVoyage'])
        ->name('ob.process-tl-bongkar-voyage')
        ->middleware('can:ob-view');
    Route::post('ob/cancel-muat-temas-voyage', [\App\Http\Controllers\ObController::class, 'cancelMuatTemasVoyage'])
        ->name('ob.cancel-muat-temas-voyage')
        ->middleware('can:ob-view');
    Route::post('ob/unmark-ob', [\App\Http\Controllers\ObController::class, 'unmarkOB'])
        ->name('ob.unmark-ob')
        ->middleware('can:ob-view');
    Route::post('ob/unmark-ob-bl', [\App\Http\Controllers\ObController::class, 'unmarkOBBl'])
        ->name('ob.unmark-ob-bl')
        ->middleware('can:ob-view');
    // Clear TL (Tanda Langsung) actions - allow manual removal of TL status
    Route::post('ob/clear-tl', [\App\Http\Controllers\ObController::class, 'clearTL'])
        ->name('ob.clear-tl')
        ->middleware('can:ob-view');
    Route::post('ob/clear-tl-bl', [\App\Http\Controllers\ObController::class, 'clearTLBl'])
        ->name('ob.clear-tl-bl')
        ->middleware('can:ob-view');
    Route::post('ob/masuk-pranota', [\App\Http\Controllers\ObController::class, 'masukPranota'])
        ->name('ob.masuk-pranota')
        ->middleware('can:ob-view');
    Route::get('ob/generate-nomor-pranota', [\App\Http\Controllers\ObController::class, 'generateNomorPranota'])
        ->name('ob.generate-nomor-pranota')
        ->middleware('can:ob-view');
    Route::post('ob/save-asal-ke', [\App\Http\Controllers\ObController::class, 'saveAsalKe'])
        ->name('ob.save-asal-ke')
        ->middleware('can:ob-view');
    Route::post('ob/save-asal-ke-bulk', [\App\Http\Controllers\ObController::class, 'saveAsalKeBulk'])
        ->name('ob.save-asal-ke-bulk')
        ->middleware('can:ob-view');
    Route::post('ob/preview-update-size', [\App\Http\Controllers\ObController::class, 'previewUpdateSize'])
        ->name('ob.preview-update-size')
        ->middleware('can:ob-view');
    Route::post('ob/confirm-update-size', [\App\Http\Controllers\ObController::class, 'confirmUpdateSize'])
        ->name('ob.confirm-update-size')
        ->middleware('can:ob-view');
    Route::post('ob/kirim-manifest', [\App\Http\Controllers\ObController::class, 'kirimManifest'])
        ->name('ob.kirim-manifest')
        ->middleware('can:ob-view');
    Route::post('ob/mark-as-ob-bulk', [\App\Http\Controllers\ObController::class, 'markAsOBBulkByKontainer'])
        ->name('ob.mark-as-ob-bulk')
        ->middleware('can:ob-view');

    // Fix CARGO Manifests Script
    Route::get('ob/fix-cargo-manifests', function () {
        require base_path('fix_cargo_manifests_route.php');
    })->name('ob.fix-cargo-manifests')
        ->middleware('auth');

    // OB Antar Gudang routes
    Route::prefix('pranota-ob-muat-temas')->name('pranota-ob-muat-temas.')->middleware('can:ob-view')->group(function () {
        Route::get('/', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'index'])->name('index');
        Route::get('/generate-nomor', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'generateNomor'])->name('generate-nomor');
        Route::post('/', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'store'])->name('store');
        Route::get('/{pranota}/print', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'print'])->name('print');
        Route::get('/{pranota}', [\App\Http\Controllers\PranotaObMuatTemasController::class, 'show'])->name('show');
    });

    Route::get('ob-antar-gudang', [\App\Http\Controllers\ObAntarGudangController::class, 'index'])
        ->name('ob-antar-gudang.index')
        ->middleware('can:ob-antar-gudang-view');

    Route::get('ob-antar-gudang/gudang-asal', [\App\Http\Controllers\ObAntarGudangController::class, 'gudangAsal'])
        ->name('ob-antar-gudang.gudang-asal')
        ->middleware('can:ob-antar-gudang-create');

    Route::post('ob-antar-gudang/tagihan', [\App\Http\Controllers\ObAntarGudangController::class, 'storeTagihan'])
        ->name('ob-antar-gudang.store-tagihan')
        ->middleware('can:ob-antar-gudang-create');

    Route::get('ob-antar-gudang/surat-jalan', [\App\Http\Controllers\ObAntarGudangController::class, 'suratJalans'])
        ->name('ob-antar-gudang.surat-jalan')
        ->middleware('can:ob-antar-gudang-create');

    // Tagihan OB routes
    Route::get('tagihan-ob-antar-gudang', [\App\Http\Controllers\TagihanObController::class, 'indexAntarGudang'])
        ->name('tagihan-ob-antar-gudang.index')
        ->middleware('auth'); // Permission checked inside controller

    Route::post('tagihan-ob-antar-gudang/pranota', [\App\Http\Controllers\TagihanObController::class, 'storePranotaAntarGudang'])
        ->name('tagihan-ob-antar-gudang.store-pranota')
        ->middleware('auth');

    Route::get('tagihan-ob-antar-gudang/generate-nomor-pranota', [\App\Http\Controllers\TagihanObController::class, 'generateNomorPranotaAntarGudang'])
        ->name('tagihan-ob-antar-gudang.generate-nomor-pranota')
        ->middleware('auth');

    Route::get('pranota-ob-antar-gudang', [\App\Http\Controllers\TagihanObController::class, 'indexPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.index')
        ->middleware('can:pranota-ob-antar-gudang-view');

    Route::patch('pranota-ob-antar-gudang/{id}/tanggal', [\App\Http\Controllers\TagihanObController::class, 'updateTanggalPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.update-tanggal')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-edit');

    Route::get('pranota-ob-antar-gudang/{id}', [\App\Http\Controllers\TagihanObController::class, 'showPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.show')
        ->middleware('can:pranota-ob-antar-gudang-view');

    Route::get('pranota-ob-antar-gudang/{id}/print', [\App\Http\Controllers\TagihanObController::class, 'printPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.print')
        ->middleware('can:pranota-ob-antar-gudang-view');

    Route::get('pranota-ob-antar-gudang/{id}/excel', [\App\Http\Controllers\TagihanObController::class, 'exportPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.excel')
        ->middleware('can:pranota-ob-antar-gudang-view');

    Route::delete('pranota-ob-antar-gudang/{id}', [\App\Http\Controllers\TagihanObController::class, 'destroyPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.destroy')
        ->middleware('can:pranota-ob-antar-gudang-delete');

    Route::patch('pranota-ob-antar-gudang/{id}/status', [\App\Http\Controllers\TagihanObController::class, 'updateStatusPranotaAntarGudang'])
        ->name('pranota-ob-antar-gudang.update-status')
        ->middleware('can:pranota-ob-antar-gudang-view');

    // Pembayaran Pranota OB Antar Gudang
    Route::get('pembayaran-pranota-ob-antar-gudang', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'index'])
        ->name('pembayaran-pranota-ob-antar-gudang.index')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-view');
    Route::get('pembayaran-pranota-ob-antar-gudang/create', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'create'])
        ->name('pembayaran-pranota-ob-antar-gudang.create')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-create');
    Route::post('pembayaran-pranota-ob-antar-gudang', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'store'])
        ->name('pembayaran-pranota-ob-antar-gudang.store')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-create');
    Route::patch('pembayaran-pranota-ob-antar-gudang/{id}/pranota/{pranotaId}/tanggal', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'updateTanggalPranota'])
        ->name('pembayaran-pranota-ob-antar-gudang.update-tanggal-pranota')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-edit');
    Route::get('pembayaran-pranota-ob-antar-gudang/{id}', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'show'])
        ->name('pembayaran-pranota-ob-antar-gudang.show')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-view');
    Route::get('pembayaran-pranota-ob-antar-gudang/{id}/edit', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'edit'])
        ->name('pembayaran-pranota-ob-antar-gudang.edit')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-edit');
    Route::put('pembayaran-pranota-ob-antar-gudang/{id}', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'update'])
        ->name('pembayaran-pranota-ob-antar-gudang.update')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-edit');
    Route::delete('pembayaran-pranota-ob-antar-gudang/{id}', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'destroy'])
        ->name('pembayaran-pranota-ob-antar-gudang.destroy')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-delete');
    Route::get('pembayaran-pranota-ob-antar-gudang/{id}/print', [\App\Http\Controllers\PembayaranPranotaObAntarGudangController::class, 'print'])
        ->name('pembayaran-pranota-ob-antar-gudang.print')
        ->middleware('can:pembayaran-pranota-ob-antar-gudang-print');

    Route::get('tagihan-ob', [\App\Http\Controllers\TagihanObController::class, 'index'])
        ->name('tagihan-ob.index')
        ->middleware('can:tagihan-ob-view');
    Route::get('tagihan-ob/create', [\App\Http\Controllers\TagihanObController::class, 'create'])
        ->name('tagihan-ob.create')
        ->middleware('can:tagihan-ob-create');
    Route::post('tagihan-ob', [\App\Http\Controllers\TagihanObController::class, 'store'])
        ->name('tagihan-ob.store')
        ->middleware('can:tagihan-ob-create');
    Route::get('tagihan-ob/{tagihanOb}', [\App\Http\Controllers\TagihanObController::class, 'show'])
        ->name('tagihan-ob.show')
        ->middleware('can:tagihan-ob-view');
    Route::get('tagihan-ob/{tagihanOb}/edit', [\App\Http\Controllers\TagihanObController::class, 'edit'])
        ->name('tagihan-ob.edit')
        ->middleware('can:tagihan-ob-update');
    Route::put('tagihan-ob/{tagihanOb}', [\App\Http\Controllers\TagihanObController::class, 'update'])
        ->name('tagihan-ob.update')
        ->middleware('can:tagihan-ob-update');
    Route::delete('tagihan-ob/{tagihanOb}', [\App\Http\Controllers\TagihanObController::class, 'destroy'])
        ->name('tagihan-ob.destroy')
        ->middleware('can:tagihan-ob-delete');
    Route::post('tagihan-ob/{tagihanOb}/update-field', [\App\Http\Controllers\TagihanObController::class, 'updateField'])
        ->name('tagihan-ob.update-field')
        ->middleware('can:tagihan-ob-update');
    Route::post('tagihan-ob/create-from-ob-muat', [\App\Http\Controllers\TagihanObController::class, 'createFromObMuat'])
        ->name('tagihan-ob.create-from-ob-muat')
        ->middleware('can:tagihan-ob-create');

    // OB Main Module routes (Ship and Voyage Selection)
    Route::get('ob', [\App\Http\Controllers\ObController::class, 'index'])
        ->name('ob.index')
        ->middleware('can:ob-view');
    Route::get('ob/get-voyages', [\App\Http\Controllers\ObController::class, 'getVoyages'])
        ->name('ob.get-voyages')
        ->middleware('can:ob-view');
    Route::get('ob/dashboard', [\App\Http\Controllers\ObController::class, 'dashboard'])
        ->name('ob.dashboard')
        ->middleware('can:ob-view');

    // Pranota CAT routes
    Route::get('pranota-cat/generate-nomor', [\App\Http\Controllers\PranotaTagihanCatController::class, 'generateNomor'])
        ->name('pranota-cat.generate-nomor')
        ->middleware('can:pranota-cat-create');
    Route::get('pranota-cat', [\App\Http\Controllers\PranotaTagihanCatController::class, 'index'])
        ->name('pranota-cat.index')
        ->middleware('can:pranota-cat-view');
    Route::get('pranota-cat/{id}', [\App\Http\Controllers\PranotaTagihanCatController::class, 'show'])
        ->name('pranota-cat.show')
        ->middleware('can:pranota-cat-view');
    Route::get('pranota-cat/{id}/print', [\App\Http\Controllers\PranotaTagihanCatController::class, 'print'])
        ->name('pranota-cat.print')
        ->middleware('can:pranota-cat-print');
    Route::post('pranota-cat', [\App\Http\Controllers\PranotaTagihanCatController::class, 'store'])
        ->name('pranota-cat.store')
        ->middleware('can:pranota-cat-create');
    Route::post('pranota-cat/bulk-create-from-tagihan-cat', [\App\Http\Controllers\PranotaTagihanCatController::class, 'bulkCreateFromTagihanCat'])
        ->name('pranota-cat.bulk-create-from-tagihan-cat')
        ->middleware('can:pranota-cat-create');
    Route::post('pranota-cat/bulk-status-update', [\App\Http\Controllers\PranotaTagihanCatController::class, 'bulkStatusUpdate'])
        ->name('pranota-cat.bulk-status-update')
        ->middleware('can:pranota-cat-update');

    // Admin: daftar semua fitur (permissions + routes)
    Route::get('/admin/features', [\App\Http\Controllers\AdminController::class, 'features'])
        ->name('admin.features')
        ->middleware(['auth', 'role:admin']);
    Route::get('/admin/debug-perms', [\App\Http\Controllers\AdminController::class, 'debug'])
        ->name('admin.debug.perms')
        ->middleware(['auth', 'role:admin']);

    // User Approval System Routes
    Route::prefix('admin/user-approval')->middleware(['auth'])->group(function () {
        Route::get('/', [\App\Http\Controllers\UserApprovalController::class, 'index'])->name('admin.user-approval.index');
        Route::get('/{user}', [\App\Http\Controllers\UserApprovalController::class, 'show'])->name('admin.user-approval.show');
        Route::post('/{user}/approve', [\App\Http\Controllers\UserApprovalController::class, 'approve'])->name('admin.user-approval.approve');
        Route::post('/{user}/reject', [\App\Http\Controllers\UserApprovalController::class, 'reject'])->name('admin.user-approval.reject');
    });

});

// API route for next pranota number

// Pembayaran Pranota CAT routes (FINAL VERSION - with all CRUD operations)
Route::prefix('pembayaran-pranota-cat')->name('pembayaran-pranota-cat.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranPranotaCatController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-pranota-cat-view');
    Route::get('/create', [PembayaranPranotaCatController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-pranota-cat-create');
    Route::post('/payment-form', [PembayaranPranotaCatController::class, 'showPaymentForm'])->name('payment-form')
        ->middleware('can:pembayaran-pranota-cat-view');
    Route::post('/', [PembayaranPranotaCatController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-pranota-cat-create');
    Route::get('/{id}', [PembayaranPranotaCatController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-pranota-cat-view');
    Route::get('/{id}/edit', [PembayaranPranotaCatController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-pranota-cat-update');
    Route::put('/{id}', [PembayaranPranotaCatController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-pranota-cat-update');
    Route::delete('/{id}', [PembayaranPranotaCatController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-pranota-cat-delete');
});

// Additional route for pembayaran-pranota-cat print
Route::get('pembayaran-pranota-cat/{id}/print', [PembayaranPranotaCatController::class, 'print'])
    ->name('pembayaran-pranota-cat.print')
    ->middleware(['auth', 'can:pembayaran-pranota-cat-view']);

// Pembayaran Pranota OB routes
Route::prefix('pembayaran-pranota-ob')->name('pembayaran-pranota-ob.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranPranotaObController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-pranota-ob-view');
    Route::get('/select-criteria', [PembayaranPranotaObController::class, 'selectCriteria'])->name('select-criteria')
        ->middleware('can:pembayaran-pranota-ob-create');
    Route::get('/create', [PembayaranPranotaObController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-pranota-ob-create');
    Route::post('/', [PembayaranPranotaObController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-pranota-ob-create');
    Route::get('/{id}', [PembayaranPranotaObController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-pranota-ob-view');
    Route::get('/{id}/edit', [PembayaranPranotaObController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-pranota-ob-update');
    Route::put('/{id}', [PembayaranPranotaObController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-pranota-ob-update');
    Route::delete('/{id}', [PembayaranPranotaObController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-pranota-ob-delete');
    Route::post('/{pembayaranPranotaOb}/sync-coa', [PembayaranPranotaObController::class, 'syncCoa'])
        ->name('sync-coa')
        ->middleware('can:pembayaran-pranota-ob-update');
    Route::post('/{pembayaranPranotaOb}/update-total', [PembayaranPranotaObController::class, 'updateTotal'])
        ->name('update-total')
        ->middleware('can:pembayaran-pranota-ob-update');
});

// Additional route for pembayaran-pranota-ob print
Route::get('pembayaran-pranota-ob/{id}/print', [PembayaranPranotaObController::class, 'print'])
    ->name('pembayaran-pranota-ob.print')
    ->middleware(['auth', 'can:pembayaran-pranota-ob-view']);

// Aktivitas Lain-lain routes
Route::prefix('aktivitas-lainnya')->name('aktivitas-lainnya.')->middleware(['auth'])->group(function () {
    Route::get('/', [AktivitasLainnyaController::class, 'index'])->name('index')
        ->middleware('can:aktivitas-lainnya-view');
    Route::get('/create', [AktivitasLainnyaController::class, 'create'])->name('create')
        ->middleware('can:aktivitas-lainnya-create');
    Route::post('/', [AktivitasLainnyaController::class, 'store'])->name('store')
        ->middleware('can:aktivitas-lainnya-create');
    Route::get('/{aktivitasLainnya}', [AktivitasLainnyaController::class, 'show'])->name('show')
        ->middleware('can:aktivitas-lainnya-view');
    Route::get('/{aktivitasLainnya}/edit', [AktivitasLainnyaController::class, 'edit'])->name('edit')
        ->middleware('can:aktivitas-lainnya-update');
    Route::put('/{aktivitasLainnya}', [AktivitasLainnyaController::class, 'update'])->name('update')
        ->middleware('can:aktivitas-lainnya-update');
    Route::delete('/{aktivitasLainnya}', [AktivitasLainnyaController::class, 'destroy'])->name('destroy')
        ->middleware('can:aktivitas-lainnya-delete');
    Route::post('/{aktivitasLainnya}/submit', [AktivitasLainnyaController::class, 'submitForApproval'])->name('submit')
        ->middleware('can:aktivitas-lainnya-update');
    Route::post('/{aktivitasLainnya}/approve', [AktivitasLainnyaController::class, 'approve'])->name('approve')
        ->middleware('can:aktivitas-lainnya-approve');
    Route::post('/{aktivitasLainnya}/reject', [AktivitasLainnyaController::class, 'reject'])->name('reject')
        ->middleware('can:aktivitas-lainnya-approve');
});

// Pembayaran Aktivitas Lain routes
Route::prefix('pembayaran-aktivitas-lain')->name('pembayaran-aktivitas-lain.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranAktivitasLainController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-aktivitas-lain-view');
    Route::get('/create', [PembayaranAktivitasLainController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-aktivitas-lain-create');
    Route::post('/', [PembayaranAktivitasLainController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-aktivitas-lain-create');
    // Invoice payment routes
    Route::post('/store-invoice', [PembayaranAktivitasLainController::class, 'storeInvoice'])->name('store-invoice')
        ->middleware('can:pembayaran-aktivitas-lain-create');
    Route::get('/{pembayaranAktivitasLain}', [PembayaranAktivitasLainController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-aktivitas-lain-view');
    Route::get('/{pembayaranAktivitasLain}/edit', [PembayaranAktivitasLainController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-aktivitas-lain-update');
    Route::put('/{pembayaranAktivitasLain}', [PembayaranAktivitasLainController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-aktivitas-lain-update');
    Route::patch('/{pembayaranAktivitasLain}/update-jumlah', [PembayaranAktivitasLainController::class, 'updateJumlah'])->name('update-jumlah')
        ->middleware('can:pembayaran-aktivitas-lain-update');
    Route::patch('/{pembayaranAktivitasLain}/update-nomor-accurate', [PembayaranAktivitasLainController::class, 'updateNomorAccurate'])->name('update-nomor-accurate')
        ->middleware('can:pembayaran-aktivitas-lain-update');
    Route::delete('/{pembayaranAktivitasLain}', [PembayaranAktivitasLainController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-aktivitas-lain-delete');
    Route::post('/{pembayaranAktivitasLain}/approve', [PembayaranAktivitasLainController::class, 'approve'])->name('approve')
        ->middleware('can:pembayaran-aktivitas-lain-approve');
    Route::post('/{pembayaranAktivitasLain}/mark-as-paid', [PembayaranAktivitasLainController::class, 'markAsPaid'])->name('mark-as-paid')
        ->middleware('can:pembayaran-aktivitas-lain-approve');
    // Print routes
    Route::get('/print', [PembayaranAktivitasLainController::class, 'printIndex'])->name('print.index')
        ->middleware('can:pembayaran-aktivitas-lain-view');
    Route::get('/{pembayaranAktivitasLain}/print', [PembayaranAktivitasLainController::class, 'print'])->name('print')
        ->middleware('can:pembayaran-aktivitas-lain-view');
});

// Pembayaran Aktivitas ATB (pembayaran langsung)
Route::prefix('pembayaran-aktivitas-atb')->name('pembayaran-aktivitas-atb.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranAktivitasAtbController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-aktivitas-atb-view');
    Route::get('/create', [PembayaranAktivitasAtbController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-aktivitas-atb-create');
    Route::post('/', [PembayaranAktivitasAtbController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-aktivitas-atb-create');
    Route::get('/print', [PembayaranAktivitasAtbController::class, 'printIndex'])->name('print.index')
        ->middleware('can:pembayaran-aktivitas-atb-view');
    Route::get('/{pembayaranAktivitasAtb}', [PembayaranAktivitasAtbController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-aktivitas-atb-view');
    Route::get('/{pembayaranAktivitasAtb}/edit', [PembayaranAktivitasAtbController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-aktivitas-atb-update');
    Route::put('/{pembayaranAktivitasAtb}', [PembayaranAktivitasAtbController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-aktivitas-atb-update');
    Route::patch('/{pembayaranAktivitasAtb}/update-jumlah', [PembayaranAktivitasAtbController::class, 'updateJumlah'])->name('update-jumlah')
        ->middleware('can:pembayaran-aktivitas-atb-update');
    Route::patch('/{pembayaranAktivitasAtb}/update-nomor-accurate', [PembayaranAktivitasAtbController::class, 'updateNomorAccurate'])->name('update-nomor-accurate')
        ->middleware('can:pembayaran-aktivitas-atb-update');
    Route::delete('/{pembayaranAktivitasAtb}', [PembayaranAktivitasAtbController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-aktivitas-atb-delete');
    Route::post('/{pembayaranAktivitasAtb}/approve', [PembayaranAktivitasAtbController::class, 'approve'])->name('approve')
        ->middleware('can:pembayaran-aktivitas-atb-approve');
    Route::post('/{pembayaranAktivitasAtb}/mark-as-paid', [PembayaranAktivitasAtbController::class, 'markAsPaid'])->name('mark-as-paid')
        ->middleware('can:pembayaran-aktivitas-atb-approve');
    Route::get('/{pembayaranAktivitasAtb}/print', [PembayaranAktivitasAtbController::class, 'print'])->name('print')
        ->middleware('can:pembayaran-aktivitas-atb-view');
});

// Pembayaran Aktivitas Lainnya routes
Route::prefix('pembayaran-aktivitas-lainnya')->name('pembayaran-aktivitas-lainnya.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranAktivitasLainnyaController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-aktivitas-lainnya-view');
    Route::get('/create', [PembayaranAktivitasLainnyaController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-aktivitas-lainnya-create');
    Route::post('/', [PembayaranAktivitasLainnyaController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-aktivitas-lainnya-create');
    Route::get('/{pembayaranAktivitasLainnya}', [PembayaranAktivitasLainnyaController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-aktivitas-lainnya-view');
    Route::get('/{pembayaranAktivitasLainnya}/edit', [PembayaranAktivitasLainnyaController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-aktivitas-lainnya-update');
    Route::put('/{pembayaranAktivitasLainnya}', [PembayaranAktivitasLainnyaController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-aktivitas-lainnya-update');
    Route::delete('/{pembayaranAktivitasLainnya}', [PembayaranAktivitasLainnyaController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-aktivitas-lainnya-delete');
    Route::post('/{pembayaranAktivitasLainnya}/approve', [PembayaranAktivitasLainnyaController::class, 'approve'])->name('approve')
        ->middleware('can:pembayaran-aktivitas-lainnya-approve');
    Route::post('/{pembayaranAktivitasLainnya}/mark-as-paid', [PembayaranAktivitasLainnyaController::class, 'markAsPaid'])->name('mark-as-paid')
        ->middleware('can:pembayaran-aktivitas-lainnya-approve');
});

// Invoice Kas Pinang routes
Route::prefix('invoice-kas-pinang')->name('invoice-kas-pinang.')->middleware('auth')->group(function () {
    $controller = \App\Http\Controllers\InvoiceKasPinangController::class;
    Route::get('/', [$controller, 'index'])->name('index')->middleware('can:invoice-kas-pinang-view');
    Route::get('/create', [$controller, 'create'])->name('create')->middleware('can:invoice-kas-pinang-create');
    Route::post('/', [$controller, 'store'])->name('store')->middleware('can:invoice-kas-pinang-create');
    Route::get('/{invoiceKasPinang}/edit', [$controller, 'edit'])->name('edit')->middleware('can:invoice-kas-pinang-update');
    Route::put('/{invoiceKasPinang}', [$controller, 'update'])->name('update')->middleware('can:invoice-kas-pinang-update');
    Route::delete('/{invoiceKasPinang}', [$controller, 'destroy'])->name('destroy')->middleware('can:invoice-kas-pinang-delete');
    Route::get('/{invoiceKasPinang}/print', [$controller, 'print'])->name('print')->middleware('can:invoice-kas-pinang-view');
});

// Invoice ATB routes
Route::prefix('invoice-atb')->name('invoice-atb.')->middleware('auth')->group(function () {
    $controller = \App\Http\Controllers\InvoiceAtbController::class;
    Route::get('/', [$controller, 'index'])->name('index')->middleware('can:invoice-atb-view');
    Route::get('/create', [$controller, 'create'])->name('create')->middleware('can:invoice-atb-create');
    Route::get('/pelindo-jumlah', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\BiayaKapalController::class)->getPelindoJumlah($request);
    })->name('pelindo-jumlah');
    Route::get('/pelindo-penumpukan', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\BiayaKapalController::class)->getPelindoPenumpukan($request);
    })->name('pelindo-penumpukan');
    Route::get('/pelindo-rc', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\BiayaKapalController::class)->getPelindoRc($request);
    })->name('pelindo-rc');
    Route::get('/buruh-kontainer', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\InvoiceAtbController::class)->buruhContainers($request);
    })->name('buruh-kontainer');
    Route::get('/forklift-manifest', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\InvoiceAtbController::class)->truckingManifests($request);
    })->name('forklift-manifest');
    Route::get('/tally-manifest', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\InvoiceAtbController::class)->truckingManifests($request);
    })->name('tally-manifest');
    Route::get('/trucking-manifest', function (\Illuminate\Http\Request $request) {
        abort_unless(\Illuminate\Support\Facades\Gate::any(['invoice-atb-create', 'invoice-atb-update']), 403);
        return app(\App\Http\Controllers\InvoiceAtbController::class)->truckingManifests($request);
    })->name('trucking-manifest');
    Route::post('/', [$controller, 'store'])->name('store')->middleware('can:invoice-atb-create');
    Route::post('/pranota', [$controller, 'storePranota'])->name('pranota.store')->middleware('can:invoice-atb-update');
    Route::get('/{invoiceAtb}/edit', [$controller, 'edit'])->name('edit')->middleware('can:invoice-atb-update');
    Route::put('/{invoiceAtb}', [$controller, 'update'])->name('update')->middleware('can:invoice-atb-update');
    Route::delete('/{invoiceAtb}', [$controller, 'destroy'])->name('destroy')->middleware('can:invoice-atb-delete');
    Route::get('/{invoiceAtb}/print', [$controller, 'print'])->name('print')->middleware('can:invoice-atb-view');
});

// Invoice Aktivitas Lain routes
Route::prefix('invoice-aktivitas-lain')->name('invoice-aktivitas-lain.')->middleware(['auth'])->group(function () {
    Route::get('/', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'index'])->name('index')
        ->middleware('can:invoice-aktivitas-lain-view');
    Route::get('/get-next-number', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'getNextInvoiceNumber'])->name('get-next-number')
        ->middleware('can:invoice-aktivitas-lain-create');
    Route::post('/bulk-delete', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'bulkDelete'])->name('bulk-delete')
        ->middleware('can:invoice-aktivitas-lain-delete');
    Route::get('/create', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'create'])->name('create')
        ->middleware('can:invoice-aktivitas-lain-create');
    Route::post('/', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'store'])->name('store')
        ->middleware('can:invoice-aktivitas-lain-create');
    Route::get('/{invoiceAktivitasLain}', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'show'])->name('show')
        ->middleware('can:invoice-aktivitas-lain-view');
    Route::get('/{invoiceAktivitasLain}/edit', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'edit'])->name('edit')
        ->middleware('can:invoice-aktivitas-lain-update');
    Route::put('/{invoiceAktivitasLain}', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'update'])->name('update')
        ->middleware('can:invoice-aktivitas-lain-update');
    Route::delete('/{invoiceAktivitasLain}', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'destroy'])->name('destroy')
        ->middleware('can:invoice-aktivitas-lain-delete');
    Route::get('/{invoiceAktivitasLain}/print', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'print'])->name('print')
        ->middleware('can:invoice-aktivitas-lain-view');
    Route::get('/{invoiceAktivitasLain}/print-listrik', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'printListrik'])->name('print-listrik')
        ->middleware('can:invoice-aktivitas-lain-view');
    Route::get('/{invoiceAktivitasLain}/print-labuh-tambat', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'printLabuhTambat'])->name('print-labuh-tambat')
        ->middleware('can:invoice-aktivitas-lain-view');
    Route::get('/{invoiceAktivitasLain}/print-pbm', [App\Http\Controllers\InvoiceAktivitasLainController::class, 'printPbm'])->name('print-pbm')
        ->middleware('can:invoice-aktivitas-lain-view');
});

// Pembayaran Uang Muka routes
Route::prefix('pembayaran-uang-muka')->name('pembayaran-uang-muka.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranUangMukaController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-uang-muka-view');
    Route::get('/create', [PembayaranUangMukaController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-uang-muka-create');
    Route::get('/generate-nomor', [PembayaranUangMukaController::class, 'generateNomor'])->name('generate-nomor')
        ->middleware('can:pembayaran-uang-muka-create');
    Route::post('/', [PembayaranUangMukaController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-uang-muka-create');

    Route::get('/{id}', [PembayaranUangMukaController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-uang-muka-view');
    Route::get('/{id}/edit', [PembayaranUangMukaController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-uang-muka-edit');
    Route::put('/{id}', [PembayaranUangMukaController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-uang-muka-edit');
    Route::delete('/{id}', [PembayaranUangMukaController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-uang-muka-delete');
});

// Pembayaran OB routes
Route::prefix('pembayaran-ob')->name('pembayaran-ob.')->middleware(['auth'])->group(function () {
    Route::get('/', [PembayaranObController::class, 'index'])->name('index')
        ->middleware('can:pembayaran-ob-view');
    Route::get('/export', [PembayaranObController::class, 'export'])->name('export')
        ->middleware('can:pembayaran-ob-export');
    Route::get('/create', [PembayaranObController::class, 'create'])->name('create')
        ->middleware('can:pembayaran-ob-create');
    Route::get('/generate-nomor', [PembayaranObController::class, 'generateNomorPembayaran'])->name('generate-nomor')
        ->middleware('can:pembayaran-ob-create');
    Route::get('/get-voyage-list', [PembayaranObController::class, 'getVoyageList'])->name('get-voyage-list')
        ->middleware('can:pembayaran-ob-create');
    Route::post('/', [PembayaranObController::class, 'store'])->name('store')
        ->middleware('can:pembayaran-ob-create');
    Route::get('/{id}', [PembayaranObController::class, 'show'])->name('show')
        ->middleware('can:pembayaran-ob-view');
    Route::get('/{id}/print', [PembayaranObController::class, 'print'])->name('print')
        ->middleware('can:pembayaran-ob-view');
    Route::get('/{id}/edit', [PembayaranObController::class, 'edit'])->name('edit')
        ->middleware('can:pembayaran-ob-edit');
    Route::put('/{id}', [PembayaranObController::class, 'update'])->name('update')
        ->middleware('can:pembayaran-ob-edit');
    Route::patch('/{id}/tanggal', [PembayaranObController::class, 'updateTanggal'])->name('update-tanggal')
        ->middleware('can:pembayaran-ob-edit');
    Route::delete('/{id}', [PembayaranObController::class, 'destroy'])->name('destroy')
        ->middleware('can:pembayaran-ob-delete');
    Route::post('/{id}/approve', [PembayaranObController::class, 'approve'])->name('approve')
        ->middleware('can:pembayaran-ob-edit');
    Route::post('/{id}/reject', [PembayaranObController::class, 'reject'])->name('reject')
        ->middleware('can:pembayaran-ob-edit');
});

// Realisasi Uang Muka routes
Route::prefix('realisasi-uang-muka')->name('realisasi-uang-muka.')->middleware(['auth'])->group(function () {
    Route::get('/', [RealisasiUangMukaController::class, 'index'])->name('index')
        ->middleware('can:realisasi-uang-muka-view');
    Route::get('/create', [RealisasiUangMukaController::class, 'create'])->name('create')
        ->middleware('can:realisasi-uang-muka-create');
    Route::post('/generate-nomor', [RealisasiUangMukaController::class, 'generateNomor'])->name('generate-nomor')
        ->middleware('can:realisasi-uang-muka-create');
    Route::post('/force-generate-nomor', [RealisasiUangMukaController::class, 'forceGenerateNomor'])->name('force-generate-nomor')
        ->middleware('can:realisasi-uang-muka-create');
    Route::post('/', [RealisasiUangMukaController::class, 'store'])->name('store')
        ->middleware('can:realisasi-uang-muka-create');
    Route::get('/{id}', [RealisasiUangMukaController::class, 'show'])->name('show')
        ->middleware('can:realisasi-uang-muka-view');
    Route::get('/{id}/print', [RealisasiUangMukaController::class, 'print'])->name('print')
        ->middleware('can:realisasi-uang-muka-view');
    Route::get('/{id}/edit', [RealisasiUangMukaController::class, 'edit'])->name('edit')
        ->middleware('can:realisasi-uang-muka-edit');
    Route::put('/{id}', [RealisasiUangMukaController::class, 'update'])->name('update')
        ->middleware('can:realisasi-uang-muka-edit');
    Route::delete('/{id}', [RealisasiUangMukaController::class, 'destroy'])->name('destroy')
        ->middleware('can:realisasi-uang-muka-delete');
    Route::post('/{id}/approve', [RealisasiUangMukaController::class, 'approve'])->name('approve')
        ->middleware('can:realisasi-uang-muka-edit');
    Route::post('/{id}/reject', [RealisasiUangMukaController::class, 'reject'])->name('reject')
        ->middleware('can:realisasi-uang-muka-edit');

    // API routes for Realisasi Uang Muka
    Route::get('/api/get-voyage-list', [RealisasiUangMukaController::class, 'getVoyageList']);
    Route::get('/api/get-supir-by-voyage', [RealisasiUangMukaController::class, 'getSupirByVoyage']);

});

// Report Routes
Route::middleware(['auth'])->prefix('report')->name('report.')->group(function () {
    Route::get('/asset-kapal', [App\Http\Controllers\ReportAssetKapalController::class, 'index'])->name('asset-kapal.index');
    Route::get('/asset-kapal/view', [App\Http\Controllers\ReportAssetKapalController::class, 'view'])->name('asset-kapal.view');
    Route::get('/biaya-bensin', [App\Http\Controllers\ReportBiayaBensinController::class, 'index'])
        ->name('biaya-bensin.index')
        ->middleware('can:biaya-bensin-view');
    Route::get('/biaya-perijinan', [App\Http\Controllers\ReportBiayaPerijinanController::class, 'index'])
        ->name('biaya-perijinan.index')
        ->middleware('can:pembayaran-aktivitas-lain-view');
    Route::get('/biaya-perijinan/view', [App\Http\Controllers\ReportBiayaPerijinanController::class, 'view'])
        ->name('biaya-perijinan.view')
        ->middleware('can:pembayaran-aktivitas-lain-view');

    // Report Tagihan

    // Report Tanda Terima Jakarta
    Route::get('/tanda-terima-jakarta', [App\Http\Controllers\ReportTandaTerimaJakartaController::class, 'index'])->name('tanda-terima-jakarta.index');
    Route::get('/tanda-terima-jakarta/view', [App\Http\Controllers\ReportTandaTerimaJakartaController::class, 'view'])->name('tanda-terima-jakarta.view');
    Route::get('/tanda-terima-jakarta/export', [App\Http\Controllers\ReportTandaTerimaJakartaController::class, 'export'])->name('tanda-terima-jakarta.export');

    // Report Stock Akhir
    Route::get('/stock-akhir', [App\Http\Controllers\ReportStockAkhirController::class, 'index'])->name('stock-akhir.index');
    Route::get('/stock-akhir/export', [App\Http\Controllers\ReportStockAkhirController::class, 'export'])->name('stock-akhir.export');

    // Report Kas Batam
    Route::get('/kas-batam', [App\Http\Controllers\Report\KasBatamController::class, 'index'])->name('kas-batam.index');
    Route::get('/kas-batam/view', [App\Http\Controllers\Report\KasBatamController::class, 'view'])->name('kas-batam.view');
    Route::get('/kas-batam/export', [App\Http\Controllers\Report\KasBatamController::class, 'export'])->name('kas-batam.export');
    Route::post('/kas-batam/topup', [App\Http\Controllers\Report\KasBatamController::class, 'topup'])->name('kas-batam.topup');
    Route::delete('/kas-batam/topup/{id}', [App\Http\Controllers\Report\KasBatamController::class, 'destroyTopup'])->name('kas-batam.topup.destroy');
    Route::post('/kas-batam/swap/{id}', [App\Http\Controllers\Report\KasBatamController::class, 'swap'])->name('kas-batam.swap');
    Route::post('/kas-batam/update-starting-balance', [App\Http\Controllers\Report\KasBatamController::class, 'updateStartingBalance'])->name('kas-batam.update-starting-balance')->middleware('only.kiky');

    // Report Kas Truck
    Route::get('/kas-truck', [App\Http\Controllers\Report\KasTruckController::class, 'index'])->name('kas-truck.index');
    Route::get('/kas-truck/view', [App\Http\Controllers\Report\KasTruckController::class, 'view'])->name('kas-truck.view');
    Route::get('/kas-truck/export', [App\Http\Controllers\Report\KasTruckController::class, 'export'])->name('kas-truck.export');
    Route::post('/kas-truck/topup', [App\Http\Controllers\Report\KasTruckController::class, 'topup'])->name('kas-truck.topup');
    Route::post('/kas-truck/swap/{id}', [App\Http\Controllers\Report\KasTruckController::class, 'swap'])->name('kas-truck.swap');
    Route::post('/kas-truck/update-starting-balance', [App\Http\Controllers\Report\KasTruckController::class, 'updateStartingBalance'])->name('kas-truck.update-starting-balance')->middleware('only.kiky');

    // Report Pranota (to be implemented)
    // Route::get('/pranota', [App\Http\Controllers\ReportPranotaController::class, 'index'])->name('pranota.index');

    // Report Pembayaran
    Route::get('/pembayaran', [App\Http\Controllers\ReportPembayaranController::class, 'index'])->name('pembayaran.index');
    Route::get('/pembayaran/export', [App\Http\Controllers\ReportPembayaranController::class, 'export'])->name('pembayaran.export');
    Route::get('/pembayaran/print', [App\Http\Controllers\ReportPembayaranController::class, 'print'])->name('pembayaran.print');

    // Report Rit
    Route::get('/rit', [App\Http\Controllers\ReportRitController::class, 'index'])->name('rit.index');
    Route::get('/rit/view', [App\Http\Controllers\ReportRitController::class, 'view'])->name('rit.view');
    Route::get('/rit/print', [App\Http\Controllers\ReportRitController::class, 'print'])->name('rit.print');
    Route::get('/rit/export', [App\Http\Controllers\ReportRitController::class, 'export'])->name('rit.export');

    // Report Lembur/Nginap
    Route::get('/lembur', [\App\Http\Controllers\ReportLemburController::class, 'index'])->name('lembur.index');
    Route::get('/lembur/view', [\App\Http\Controllers\ReportLemburController::class, 'view'])->name('lembur.view');
    Route::get('/lembur/export', [\App\Http\Controllers\ReportLemburController::class, 'export'])->name('lembur.export');

    // Report Uang Jalan
    Route::get('/uang-jalan', [App\Http\Controllers\ReportUangJalanController::class, 'index'])->name('uang-jalan.index');
    Route::get('/uang-jalan/view', [App\Http\Controllers\ReportUangJalanController::class, 'view'])->name('uang-jalan.view');
    Route::get('/uang-jalan/export', [App\Http\Controllers\ReportUangJalanController::class, 'export'])->name('uang-jalan.export');

    // Report Pranota Uang Jalan
    Route::get('/pranota-uang-jalan', [App\Http\Controllers\ReportPranotaUangJalanController::class, 'index'])->name('pranota-uang-jalan.index');
    Route::get('/pranota-uang-jalan/view', [App\Http\Controllers\ReportPranotaUangJalanController::class, 'view'])->name('pranota-uang-jalan.view');
    Route::get('/pranota-uang-jalan/export', [App\Http\Controllers\ReportPranotaUangJalanController::class, 'export'])->name('pranota-uang-jalan.export');

    // Report Ongkos Truk
    Route::get('/ongkos-truk', [App\Http\Controllers\ReportOngkosTrukController::class, 'index'])->name('ongkos-truk.index');
    Route::get('/ongkos-truk/view', [App\Http\Controllers\ReportOngkosTrukController::class, 'view'])->name('ongkos-truk.view');
    Route::get('/ongkos-truk/print', [App\Http\Controllers\ReportOngkosTrukController::class, 'print'])->name('ongkos-truk.print');
    Route::get('/ongkos-truk/export', [App\Http\Controllers\ReportOngkosTrukController::class, 'export'])->name('ongkos-truk.export');
    Route::get('/ongkos-truk/export-2', [App\Http\Controllers\ReportOngkosTrukController::class, 'export2'])->name('ongkos-truk.export-2');

    // Report Surat Jalan
    Route::get('/surat-jalan', [App\Http\Controllers\ReportSuratJalanController::class, 'index'])->name('surat_jalan.index');
    Route::get('/surat-jalan/view', [App\Http\Controllers\ReportSuratJalanController::class, 'view'])->name('surat_jalan.view');
    Route::get('/surat-jalan/export', [App\Http\Controllers\ReportSuratJalanController::class, 'export'])->name('surat_jalan.export');

    // Report Pranota OB
    Route::get('/pranota-ob', [App\Http\Controllers\ReportPranotaObController::class, 'index'])->name('pranota-ob.index');
    Route::get('/pranota-ob/view', [App\Http\Controllers\ReportPranotaObController::class, 'view'])->name('pranota-ob.view');
    Route::get('/pranota-ob/print', [App\Http\Controllers\ReportPranotaObController::class, 'print'])->name('pranota-ob.print');
    Route::get('/pranota-ob/export', [App\Http\Controllers\ReportPranotaObController::class, 'export'])->name('pranota-ob.export');

    // Manifest
    Route::get('manifests/select-ship', [App\Http\Controllers\ManifestController::class, 'selectShip'])->name('manifests.select-ship');
    Route::delete('manifests/voyage/AS16PJ26', [App\Http\Controllers\ManifestController::class, 'destroyVoyageAs16pj26'])->name('manifests.destroy-voyage-as16pj26');
    Route::get('manifests/download-template', [App\Http\Controllers\ManifestController::class, 'downloadTemplate'])->name('manifests.download-template');
    Route::get('manifests/download-bulk-template', [App\Http\Controllers\ManifestController::class, 'downloadBulkTemplate'])->name('manifests.download-bulk-template');
    Route::post('manifests/import', [App\Http\Controllers\ManifestController::class, 'import'])->name('manifests.import');
    Route::post('manifests/bulk-import', [App\Http\Controllers\ManifestController::class, 'bulkImport'])->name('manifests.bulk-import');
    Route::post('manifests/auto-update-nomor-urut', [App\Http\Controllers\ManifestController::class, 'autoUpdateNomorUrut'])->name('manifests.auto-update-nomor-urut');
    Route::post('manifests/auto-update-nomor-urut-all', [App\Http\Controllers\ManifestController::class, 'autoUpdateNomorUrutAll'])->name('manifests.auto-update-nomor-urut-all');
    Route::post('manifests/auto-update-size', [App\Http\Controllers\ManifestController::class, 'autoUpdateSize'])->name('manifests.auto-update-size');
    Route::post('manifests/auto-update-tanggal-berangkat', [App\Http\Controllers\ManifestController::class, 'autoUpdateTanggalBerangkat'])->name('manifests.auto-update-tanggal-berangkat');
    Route::post('manifests/{id}/update-nomor-bl', [App\Http\Controllers\ManifestController::class, 'updateNomorBl'])->name('manifests.update-nomor-bl');
    Route::post('manifests/{id}/update-nomor-urut', [App\Http\Controllers\ManifestController::class, 'updateNomorUrut'])->name('manifests.update-nomor-urut');
    Route::post('manifests/{id}/update-satuan', [App\Http\Controllers\ManifestController::class, 'updateSatuan'])->name('manifests.update-satuan');
    Route::post('manifests/{id}/update-kuantitas', [App\Http\Controllers\ManifestController::class, 'updateKuantitas'])->name('manifests.update-kuantitas');
    Route::post('manifests/{id}/update-shipper', [App\Http\Controllers\ManifestController::class, 'updateShipper'])->name('manifests.update-shipper');
    Route::post('manifests/{id}/add-shipper', [App\Http\Controllers\ManifestController::class, 'addShipper'])->name('manifests.add-shipper');
    Route::post('manifests/sync', [App\Http\Controllers\ManifestController::class, 'sync'])->name('manifests.sync');
    Route::post('manifests/broadcast-preview', [App\Http\Controllers\ManifestController::class, 'broadcastPreview'])->name('manifests.broadcast-preview');
    Route::get('manifests/export', [App\Http\Controllers\ManifestController::class, 'export'])->name('manifests.export');
    Route::get('manifests/{id}/print-document', [App\Http\Controllers\ManifestController::class, 'printDocument'])->name('manifests.print-document');
    Route::get('manifests/{id}/print-ba', [App\Http\Controllers\ManifestController::class, 'printBa'])->name('manifests.print-ba');
    Route::resource('manifests', App\Http\Controllers\ManifestController::class);

    // Perincian
    Route::post('perincians/sync', [App\Http\Controllers\PerincianController::class, 'sync'])->name('perincians.sync');
    Route::get('perincians/select-ship', [App\Http\Controllers\PerincianController::class, 'selectShip'])->name('perincians.select-ship');
    Route::get('perincians/export', [App\Http\Controllers\PerincianController::class, 'export'])->name('perincians.export');
    Route::resource('perincians', App\Http\Controllers\PerincianController::class);
});

Route::middleware(['auth', 'can:uang-jalan-view'])->prefix('laporan-harian-kas-truck')->name('laporan-harian-kas-truck.')->group(function () {
    Route::get('/', [App\Http\Controllers\LaporanHarianKasTruckController::class, 'index'])->name('index');
    Route::get('/export', [App\Http\Controllers\LaporanHarianKasTruckController::class, 'export'])->name('export');
});

// API Routes for AJAX calls (no middleware needed for these specific routes)
Route::get('/api/manifests/search-shippers', [App\Http\Controllers\ManifestController::class, 'searchShippers']);
Route::get('/api/manifests/search-consignees', [App\Http\Controllers\ManifestController::class, 'searchConsignees']);
Route::get('/api/manifests/search-prospeks', [App\Http\Controllers\ManifestController::class, 'searchProspeks']);
Route::get('/api/master/karyawans/search', [App\Http\Controllers\KaryawanController::class, 'searchApi'])->name('api.karyawan.search');
Route::get('/api/manifests/voyages/{namaKapal}', [App\Http\Controllers\ManifestController::class, 'getVoyagesByShip']);
Route::get('/api/perincians/voyages/{namaKapal}', [App\Http\Controllers\PerincianController::class, 'getVoyagesByShip']);
Route::get('/api/kwitansi/voyages/{namaKapal}', [App\Http\Controllers\KwitansiController::class, 'getVoyagesByShip']);

// ═══════════════════════════════════════════════════════════════════════
// 📊 AUDIT LOG ROUTES - Universal audit trail system
// ═══════════════════════════════════════════════════════════════════════

Route::middleware(['auth', \App\Http\Middleware\EnsureKaryawanPresent::class, \App\Http\Middleware\EnsureUserApproved::class])->group(function () {
    // Audit Log routes
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('audit-logs/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');
    Route::post('audit-logs/model', [AuditLogController::class, 'getModelAuditLogs'])->name('audit-logs.model');
    Route::get('audit-logs/export/csv', [AuditLogController::class, 'export'])->name('audit-logs.export');

    // 📦 Stock Amprahan
    Route::post('stock-amprahan/nama-toko', [\App\Http\Controllers\StockAmprahanController::class, 'storeNamaToko'])
        ->name('stock-amprahan.nama-toko.store')
        ->middleware('can:stock-amprahan-create');
    Route::post('stock-amprahan/type-barang', [\App\Http\Controllers\StockAmprahanController::class, 'storeTypeBarang'])
        ->name('stock-amprahan.type-barang.store')
        ->middleware('can:master-nama-barang-amprahan-create');
    Route::post('stock-amprahan/type-bon', [\App\Http\Controllers\StockAmprahanController::class, 'storeTypeBon'])
        ->name('stock-amprahan.type-bon.store')
        ->middleware('can:stock-amprahan-create');
    Route::get('stock-amprahan/jenis-transaksi/template', [\App\Http\Controllers\StockAmprahanTransactionController::class, 'template'])
        ->name('stock-amprahan.jenis-transaksi.template')->middleware('can:stock-amprahan-update');
    Route::post('stock-amprahan/jenis-transaksi/import', [\App\Http\Controllers\StockAmprahanTransactionController::class, 'import'])
        ->name('stock-amprahan.jenis-transaksi.import')->middleware('can:stock-amprahan-update');
    Route::post('stock-amprahan/bulk-store', [\App\Http\Controllers\StockAmprahanController::class, 'bulkStore'])
        ->name('stock-amprahan.bulk-store')
        ->middleware('can:stock-amprahan-create');
    Route::get('stock-amprahan/download-template', [\App\Http\Controllers\StockAmprahanController::class, 'downloadTemplate'])
        ->name('stock-amprahan.download-template')
        ->middleware('can:stock-amprahan-view');
    Route::post('stock-amprahan/import-excel', [\App\Http\Controllers\StockAmprahanController::class, 'importExcel'])
        ->name('stock-amprahan.import-excel')
        ->middleware('can:stock-amprahan-create');
    Route::post('stock-amprahan/bulk-usage', [\App\Http\Controllers\StockAmprahanController::class, 'bulkUsage'])
        ->name('stock-amprahan.bulk-usage')
        ->middleware('can:stock-amprahan-update');
    Route::get('stock-amprahan/export-excel', [\App\Http\Controllers\StockAmprahanController::class, 'exportExcel'])->name('stock-amprahan.export-excel')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/export-history-excel', [\App\Http\Controllers\StockAmprahanController::class, 'exportHistoryExcel'])->name('stock-amprahan.export-history-excel')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/history/all', [\App\Http\Controllers\StockAmprahanController::class, 'allHistory'])
        ->name('stock-amprahan.all-history')
        ->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/generate-nomor-pranota', [\App\Http\Controllers\StockAmprahanController::class, 'generateNomorPranota'])
        ->name('stock-amprahan.generate-nomor-pranota')
        ->middleware('can:pranota-stock-create');
    Route::post('stock-amprahan/masuk-pranota', [\App\Http\Controllers\StockAmprahanController::class, 'masukPranota'])
        ->name('stock-amprahan.masuk-pranota')
        ->middleware('can:pranota-stock-create');

    // Pranota Stock Routes
    Route::get('pranota-stock', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaIndex'])->name('pranota-stock.index')->middleware('can:pranota-stock-view');
    Route::get('pranota-stock/{id}/edit', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaEdit'])->name('pranota-stock.edit')->middleware('can:pranota-stock-create');
    Route::get('pranota-stock/{id}/available-items', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaAvailableItems'])->name('pranota-stock.available-items')->middleware('can:pranota-stock-create');
    Route::put('pranota-stock/{id}', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaUpdate'])->name('pranota-stock.update')->middleware('can:pranota-stock-create');
    Route::post('pranota-stock/{id}/sync', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaSync'])->name('pranota-stock.sync')->middleware('can:pranota-stock-create');
    Route::get('pranota-stock/{id}/print', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaPrint'])->name('pranota-stock.print')->middleware('can:pranota-stock-print');
    Route::delete('pranota-stock/{id}', [\App\Http\Controllers\StockAmprahanController::class, 'pranotaDestroy'])->name('pranota-stock.destroy')->middleware('can:pranota-stock-delete');
    Route::post('stock-amprahan/{id}/usage', [\App\Http\Controllers\StockAmprahanController::class, 'storeUsage'])
        ->name('stock-amprahan.usage')
        ->middleware('can:stock-amprahan-update');
    Route::delete('stock-amprahan/usage/{id}', [\App\Http\Controllers\StockAmprahanController::class, 'destroyUsage'])
        ->name('stock-amprahan.usage.destroy')
        ->middleware('can:stock-amprahan-delete');
    Route::get('stock-amprahan/history/print', [\App\Http\Controllers\StockAmprahanController::class, 'historyPrint'])->name('stock-amprahan.history.print')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/valuasi/print', [\App\Http\Controllers\StockAmprahanController::class, 'valuasiPrint'])->name('stock-amprahan.valuasi-print')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/valuasi/excel', [\App\Http\Controllers\StockAmprahanController::class, 'valuasiExcel'])->name('stock-amprahan.valuasi-excel')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/valuasi-pemakaian/print', [\App\Http\Controllers\StockAmprahanController::class, 'valuasiPemakaianPrint'])->name('stock-amprahan.valuasi-pemakaian-print')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/dashboard-pemakaian', [\App\Http\Controllers\DashboardPemakaianBarangController::class, 'index'])->name('stock-amprahan.dashboard-pemakaian')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/dashboard-pemakaian/hasil', [\App\Http\Controllers\DashboardPemakaianBarangController::class, 'show'])->name('stock-amprahan.dashboard-pemakaian.hasil')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/valuasi-pemakaian/excel', [\App\Http\Controllers\StockAmprahanController::class, 'valuasiPemakaianExcel'])->name('stock-amprahan.valuasi-pemakaian-excel')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/valuasi-pembelian/print', [\App\Http\Controllers\StockAmprahanController::class, 'valuasiPembelianPrint'])->name('stock-amprahan.valuasi-pembelian-print')->middleware('can:stock-amprahan-view');
    Route::get('stock-amprahan/{id}/history', [\App\Http\Controllers\StockAmprahanController::class, 'history'])->name('stock-amprahan.history')->middleware('can:stock-amprahan-view');
    Route::resource('stock-amprahan', \App\Http\Controllers\StockAmprahanController::class)
        ->names('stock-amprahan')
        ->middleware([
            'index' => 'can:stock-amprahan-view',
            'show' => 'can:stock-amprahan-view',
            'create' => 'can:stock-amprahan-create',
            'store' => 'can:stock-amprahan-create',
            'edit' => 'can:stock-amprahan-update',
            'update' => 'can:stock-amprahan-update',
            'destroy' => 'can:stock-amprahan-delete',
        ]);

    Route::patch('stock-amprahan/{id}/toggle-pranota-status', [\App\Http\Controllers\StockAmprahanController::class, 'togglePranotaStatus'])
        ->name('stock-amprahan.toggle-pranota-status')
        ->middleware('only.kiky');

    // 📊 Prospek Batam Management
    Route::get('prospek-batam', [ProspekBatamController::class, 'index'])->name('prospek-batam.index')
        ->middleware('can:prospek-batam-view');

    Route::get('prospek-batam/export-excel', [ProspekBatamController::class, 'exportExcel'])->name('prospek-batam.export-excel')
        ->middleware('can:prospek-batam-view');

    Route::get('prospek-batam/get-voyage-by-kapal', [ProspekBatamController::class, 'getVoyageByKapal'])->name('prospek-batam.get-voyage-by-kapal')
        ->middleware('can:prospek-batam-view');

    Route::get('prospek-batam/{id}', [ProspekBatamController::class, 'show'])->name('prospek-batam.show')
        ->middleware('can:prospek-batam-view');

    Route::get('prospek-batam/{id}/edit', [ProspekBatamController::class, 'edit'])->name('prospek-batam.edit')
        ->middleware('can:prospek-batam-edit');

    Route::put('prospek-batam/{id}', [ProspekBatamController::class, 'update'])->name('prospek-batam.update')
        ->middleware('can:prospek-batam-edit');

    Route::patch('prospek-batam/{id}/update-seal', [ProspekBatamController::class, 'updateSeal'])->name('prospek-batam.update-seal')
        ->middleware('can:prospek-batam-edit');

    Route::patch('prospek-batam/{id}/update-status', [ProspekBatamController::class, 'updateStatus'])->name('prospek-batam.update-status')
        ->middleware('can:prospek-batam-edit');

    Route::delete('prospek-batam/{id}', [ProspekBatamController::class, 'destroy'])->name('prospek-batam.destroy')
        ->middleware('can:prospek-batam-delete');

    // 📊 Prospek Management - Read Only

    Route::get('prospek', [ProspekController::class, 'index'])->name('prospek.index')
        ->middleware('can:prospek-view');

    Route::get('prospek/pilih-tujuan', [ProspekController::class, 'pilihTujuan'])->name('prospek.pilih-tujuan')
        ->middleware('can:prospek-edit');

    // Export prospek filtered list to Excel
    Route::get('prospek/export-excel', [ProspekController::class, 'exportExcel'])->name('prospek.export-excel')
        ->middleware('can:prospek-view');

    Route::get('prospek/proses-naik-kapal', [ProspekController::class, 'prosesNaikKapal'])->name('prospek.proses-naik-kapal')
        ->middleware('can:prospek-edit');

    Route::post('prospek/proses-naik-kapal', [ProspekController::class, 'prosesNaikKapal'])->name('prospek.proses-naik-kapal-batch')
        ->middleware('can:prospek-edit');

    Route::post('prospek/scan-surat-jalan', [ProspekController::class, 'scanSuratJalan'])->name('prospek.scan-surat-jalan')
        ->middleware('can:prospek-edit');

    Route::post('prospek/gabungkan-lcl', [ProspekController::class, 'gabungkanLCL'])->name('prospek.gabungkan-lcl')
        ->middleware('can:prospek-edit');

    Route::post('prospek/execute-naik-kapal', [ProspekController::class, 'executeNaikKapal'])->name('prospek.execute-naik-kapal')
        ->middleware('can:prospek-edit');

    Route::get('prospek/get-voyage-by-kapal', [ProspekController::class, 'getVoyageByKapal'])->name('prospek.get-voyage-by-kapal')
        ->middleware('can:prospek-view');

    // NOTE: Route dengan parameter harus di bawah route spesifik
    Route::get('prospek/{prospek}', [ProspekController::class, 'show'])->name('prospek.show')
        ->middleware('can:prospek-view');

    // Route untuk edit prospek
    Route::get('prospek/{prospek}/edit', [ProspekController::class, 'edit'])->name('prospek.edit')
        ->middleware('can:prospek-edit');

    // Route untuk update prospek
    Route::put('prospek/{prospek}', [ProspekController::class, 'update'])->name('prospek.update')
        ->middleware('can:prospek-edit');

    // Route untuk update seal (inline edit)
    Route::patch('prospek/{prospek}/update-seal', [ProspekController::class, 'updateSeal'])->name('prospek.update-seal')
        ->middleware('can:prospek-edit');

    // Route untuk update status
    Route::patch('prospek/{prospek}/update-status', [ProspekController::class, 'updateStatus'])->name('prospek.update-status')
        ->middleware('can:prospek-edit');

    // Route untuk sinkronisasi prospek dari surat jalan
    Route::post('prospek/{prospek}/sync-from-surat-jalan', [ProspekController::class, 'syncFromSuratJalan'])->name('prospek.sync-from-surat-jalan')
        ->middleware('can:prospek-edit');

    // Route untuk delete prospek
    Route::delete('prospek/{prospek}', [ProspekController::class, 'destroy'])->name('prospek.destroy')
        ->middleware('can:prospek-delete');

    // 📄 Dokumen Tanda Terima Management
    Route::get('dokumen-tanda-terima/select', [\App\Http\Controllers\DokumenTandaTerimaController::class, 'select'])
        ->name('dokumen-tanda-terima.select')
        ->middleware('can:dokumen-tanda-terima-view');

    Route::get('dokumen-tanda-terima/get-voyages', [\App\Http\Controllers\DokumenTandaTerimaController::class, 'getVoyages'])
        ->name('dokumen-tanda-terima.get-voyages')
        ->middleware('can:dokumen-tanda-terima-view');

    Route::get('dokumen-tanda-terima', [\App\Http\Controllers\DokumenTandaTerimaController::class, 'index'])
        ->name('dokumen-tanda-terima.index')
        ->middleware('can:dokumen-tanda-terima-view');

    // Pengisian tanggal proses dokumen BL / tanda terima
    Route::get('pengisian-tanggal-dokumen', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'index'])
        ->name('pengisian-tanggal-dokumen.index')->middleware('can:pengisian-tanggal-dokumen-manage');
    Route::get('pengisian-tanggal-dokumen/create', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'create'])
        ->name('pengisian-tanggal-dokumen.create')->middleware('can:pengisian-tanggal-dokumen-manage');
    Route::post('pengisian-tanggal-dokumen', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'store'])
        ->name('pengisian-tanggal-dokumen.store')->middleware('can:pengisian-tanggal-dokumen-manage');
    Route::get('pengisian-tanggal-dokumen/get-voyages', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'getVoyages'])
        ->name('pengisian-tanggal-dokumen.get-voyages')->middleware('can:pengisian-tanggal-dokumen-manage');
    Route::get('pengisian-tanggal-dokumen/get-documents', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'getDocuments'])
        ->name('pengisian-tanggal-dokumen.get-documents')->middleware('can:pengisian-tanggal-dokumen-manage');
    Route::get('pengisian-tanggal-dokumen/{pengisianTanggalDokumen}/edit', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'edit'])
        ->name('pengisian-tanggal-dokumen.edit')->middleware('can:pengisian-tanggal-dokumen-manage');
    Route::put('pengisian-tanggal-dokumen/{pengisianTanggalDokumen}', [\App\Http\Controllers\PengisianTanggalDokumenController::class, 'update'])
        ->name('pengisian-tanggal-dokumen.update')->middleware('can:pengisian-tanggal-dokumen-manage');

    // 🚢 Naik Kapal Management
    Route::get('naik-kapal/select', [NaikKapalController::class, 'select'])
        ->name('naik-kapal.select')
        ->middleware('can:prospek-view');

    Route::get('naik-kapal/get-voyages', [NaikKapalController::class, 'getVoyagesByKapal'])
        ->name('naik-kapal.get-voyages')
        ->middleware('can:prospek-view');

    Route::get('naik-kapal/print', [NaikKapalController::class, 'print'])
        ->name('naik-kapal.print')
        ->middleware('can:prospek-view');

    Route::get('naik-kapal/download-template', [NaikKapalController::class, 'downloadTemplate'])
        ->name('naik-kapal.download.template')
        ->middleware('can:prospek-view');

    Route::post('naik-kapal/bulk-action', [NaikKapalController::class, 'bulkAction'])
        ->name('naik-kapal.bulk-action')
        ->middleware('can:prospek-edit');

    Route::get('naik-kapal/export', [NaikKapalController::class, 'export'])
        ->name('naik-kapal.export')
        ->middleware('can:prospek-view');

    Route::patch('naik-kapal/{naikKapal}/update-size', [NaikKapalController::class, 'updateSize'])
        ->name('naik-kapal.update-size')
        ->middleware('can:prospek-edit');

    Route::post('naik-kapal/bulk-update-size', [NaikKapalController::class, 'bulkUpdateSize'])
        ->name('naik-kapal.bulk-update-size')
        ->middleware('can:prospek-edit');

    Route::delete('naik-kapal/voyage/SP18JB26', [NaikKapalController::class, 'destroyVoyageSp18jb26'])
        ->name('naik-kapal.destroy-voyage-sp18jb26')
        ->middleware('can:prospek-delete');

    Route::resource('naik-kapal', NaikKapalController::class)
        ->middleware('can:prospek-edit');

    // BL (Bill of Lading) Management
    Route::get('bl/get-voyage-by-kapal', [\App\Http\Controllers\BlController::class, 'getVoyageByKapal'])
        ->name('bl.get-voyage-by-kapal')
        ->middleware('can:bl-view');

    Route::get('bl/download-template', [\App\Http\Controllers\BlController::class, 'downloadTemplate'])
        ->name('bl.download.template')
        ->middleware('can:bl-view');

    Route::get('bl/export', [\App\Http\Controllers\BlController::class, 'export'])
        ->name('bl.export')
        ->middleware('can:bl-view');

    Route::get('bl/get-ships', [\App\Http\Controllers\BlController::class, 'getShips'])
        ->name('bl.get-ships')
        ->middleware('can:bl-view');

    Route::get('bl/get-voyages', [\App\Http\Controllers\BlController::class, 'getVoyages'])
        ->name('bl.get-voyages')
        ->middleware('can:bl-view');

    Route::post('bl/import', [\App\Http\Controllers\BlController::class, 'import'])
        ->name('bl.import')
        ->middleware('can:bl-create');

    Route::get('bl/rekap-bongkaran-kontainer/select', [\App\Http\Controllers\BlController::class, 'rekapBongkaranKontainerSelect'])->name('bl.rekap-bongkaran-kontainer.select')
        ->middleware('can:bl-view');

    Route::get('bl/rekap-bongkaran-kontainer', [\App\Http\Controllers\BlController::class, 'rekapBongkaranKontainer'])->name('bl.rekap-bongkaran-kontainer')
        ->middleware('can:bl-view');

    Route::get('bl/rekap-bongkaran-kontainer/print', [\App\Http\Controllers\BlController::class, 'rekapBongkaranKontainerPrint'])->name('bl.rekap-bongkaran-kontainer.print')
        ->middleware('can:bl-view');
    Route::get('bl/rekap-bongkaran/select', [\App\Http\Controllers\BlController::class, 'rekapBongkaranSelect'])->name('bl.rekap-bongkaran.select')
        ->middleware('can:bl-view');

    Route::get('bl/rekap-bongkaran', [\App\Http\Controllers\BlController::class, 'rekapBongkaran'])->name('bl.rekap-bongkaran')
        ->middleware('can:bl-view');

    Route::post('bl/rekap-bongkaran/units', [\App\Http\Controllers\BlController::class, 'saveRekapBongkaranUnits'])->name('bl.rekap-bongkaran.units')
        ->middleware('can:bl-edit');

    Route::get('bl/rekap-bongkaran/print', [\App\Http\Controllers\BlController::class, 'rekapBongkaranPrint'])->name('bl.rekap-bongkaran.print')
        ->middleware('can:bl-view');

    Route::get('bl/rekap-bongkaran-perincian/select', [\App\Http\Controllers\BlController::class, 'rekapBongkaranPerincianSelect'])->name('bl.rekap-bongkaran-perincian.select')
        ->middleware('can:bl-view');

    Route::get('bl/rekap-bongkaran-perincian', [\App\Http\Controllers\BlController::class, 'rekapBongkaranPerincian'])->name('bl.rekap-bongkaran-perincian')
        ->middleware('can:bl-view');

    Route::get('bl/rekap-bongkaran-perincian/print', [\App\Http\Controllers\BlController::class, 'rekapBongkaranPerincianPrint'])->name('bl.rekap-bongkaran-perincian.print')
        ->middleware('can:bl-view');

    Route::get('bl', [\App\Http\Controllers\BlController::class, 'select'])->name('bl.select')
        ->middleware('can:bl-view');

    Route::get('bl/index', [\App\Http\Controllers\BlController::class, 'index'])->name('bl.index')
        ->middleware('can:bl-view');

    Route::get('bl/create', [\App\Http\Controllers\BlController::class, 'create'])->name('bl.create')
        ->middleware('can:bl-create');

    Route::post('bl', [\App\Http\Controllers\BlController::class, 'store'])->name('bl.store')
        ->middleware('can:bl-create');

    Route::get('bl/{bl}', [\App\Http\Controllers\BlController::class, 'show'])->name('bl.show')
        ->middleware('can:bl-view');

    Route::get('bl/{bl}/edit', [\App\Http\Controllers\BlController::class, 'edit'])->name('bl.edit')
        ->middleware('can:bl-edit');
    Route::put('bl/{bl}', [\App\Http\Controllers\BlController::class, 'update'])->name('bl.update')
        ->middleware('can:bl-edit');

    Route::patch('bl/{bl}/nomor-bl', [\App\Http\Controllers\BlController::class, 'updateNomorBl'])->name('bl.update-nomor-bl')
        ->middleware('can:bl-edit');

    Route::patch('bl/{bl}/status-bongkar', [\App\Http\Controllers\BlController::class, 'updateStatusBongkar'])->name('bl.update-status-bongkar')
        ->middleware('can:bl-edit');

    Route::patch('bl/{bl}/size-kontainer', [\App\Http\Controllers\BlController::class, 'updateSizeKontainer'])->name('bl.update-size-kontainer')
        ->middleware('can:bl-edit');

    // BL Bulk Operations
    Route::post('bl/validate-containers', [\App\Http\Controllers\BlController::class, 'validateContainers'])->name('bl.validate-containers')
        ->middleware('can:bl-edit');

    Route::post('bl/get-pt-pengirim', [\App\Http\Controllers\BlController::class, 'getPtPengirim'])->name('bl.get-pt-pengirim')
        ->middleware('can:bl-edit');
    Route::post('bl/bulk-split', [\App\Http\Controllers\BlController::class, 'bulkSplit'])->name('bl.bulk-split')
        ->middleware('can:bl-edit');

    Route::post('bl/bulk-update-size', [\App\Http\Controllers\BlController::class, 'bulkUpdateSize'])->name('bl.bulk-update-size')
        ->middleware('can:bl-edit');
    Route::post('bl/bulk-update-tv', [\App\Http\Controllers\BlController::class, 'bulkUpdateVolumeTonnage'])->name('bl.bulk-update-tv')
        ->middleware('can:bl-edit');

    Route::get('bl-api/by-kapal-voyage', [\App\Http\Controllers\BlController::class, 'getByKapalVoyage'])->name('bl.api.by-kapal-voyage')
        ->middleware('can:bl-view');

    Route::delete('bl/{bl}', [\App\Http\Controllers\BlController::class, 'destroy'])->name('bl.destroy')
        ->middleware('can:bl-delete');

    // ═══════════════════════════════════════════════════════════════════════
    // 🔧 STOCK BAN MANAGEMENT
    // ═══════════════════════════════════════════════════════════════════════
    Route::get('stock-ban', [\App\Http\Controllers\StockBanController::class, 'index'])
        ->name('stock-ban.index')
        ->middleware('can:stock-ban-view');
    Route::get('stock-ban/create', [\App\Http\Controllers\StockBanController::class, 'create'])
        ->name('stock-ban.create')
        ->middleware('can:stock-ban-create');
    Route::post('stock-ban', [\App\Http\Controllers\StockBanController::class, 'store'])
        ->name('stock-ban.store')
        ->middleware('can:stock-ban-create');

    // Custom Actions for StockBan

    Route::put('stock-ban/{stock_ban}/masak', [\App\Http\Controllers\StockBanController::class, 'masak'])
        ->name('stock-ban.masak')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/return-masak', [\App\Http\Controllers\StockBanController::class, 'returnFromMasak'])
        ->name('stock-ban.return-masak')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/batal-masak', [\App\Http\Controllers\StockBanController::class, 'batalMasak'])
        ->name('stock-ban.batal-masak')
        ->middleware('can:stock-ban-update');
    Route::post('stock-ban/bulk-masak', [\App\Http\Controllers\StockBanController::class, 'bulkMasak'])
        ->name('stock-ban.bulk-masak')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/return-to-shop', [\App\Http\Controllers\StockBanController::class, 'returnToShop'])
        ->name('stock-ban.return-to-shop')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/hilang', [\App\Http\Controllers\StockBanController::class, 'hilang'])
        ->name('stock-ban.hilang')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/restore-to-stock', [\App\Http\Controllers\StockBanController::class, 'restoreToStock'])
        ->name('stock-ban.restore-to-stock')
        ->middleware('can:stock-ban-update');
    Route::post('stock-ban/{stock_ban}/use', [\App\Http\Controllers\StockBanController::class, 'storeUsage'])
        ->name('stock-ban.use')
        ->middleware('can:stock-ban-update');

    // Ban Dalam Routes
    Route::get('stock-ban/ban-dalam/{id}/use', [\App\Http\Controllers\StockBanController::class, 'useBanDalam'])
        ->name('stock-ban.ban-dalam.use')
        ->middleware('can:stock-ban-update');
    Route::post('stock-ban/ban-dalam/{id}/use', [\App\Http\Controllers\StockBanController::class, 'storeUsageBanDalam'])
        ->name('stock-ban.ban-dalam.store-usage')
        ->middleware('can:stock-ban-update');
    Route::get('stock-ban/ban-dalam/{id}', [\App\Http\Controllers\StockBanController::class, 'showBanDalam'])
        ->name('stock-ban.ban-dalam.show')
        ->middleware('can:stock-ban-view');
    Route::delete('stock-ban/ban-dalam/usage/{id}', [\App\Http\Controllers\StockBanController::class, 'destroyUsageBanDalam'])
        ->name('stock-ban.ban-dalam.destroy-usage')
        ->middleware('can:stock-ban-delete');

    Route::get('stock-ban/{stock_ban}', [\App\Http\Controllers\StockBanController::class, 'show'])
        ->name('stock-ban.show')
        ->middleware('can:stock-ban-view');
    Route::get('stock-ban/{stock_ban}/edit', [\App\Http\Controllers\StockBanController::class, 'edit'])
        ->name('stock-ban.edit')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}', [\App\Http\Controllers\StockBanController::class, 'update'])
        ->name('stock-ban.update')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/kirim', [\App\Http\Controllers\StockBanController::class, 'kirim'])
        ->name('stock-ban.kirim')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/{stock_ban}/kirim-tp', [\App\Http\Controllers\StockBanController::class, 'kirimTanjungPinang'])
        ->name('stock-ban.kirim-tp')
        ->middleware('can:stock-ban-update');
    Route::delete('stock-ban/{stock_ban}', [\App\Http\Controllers\StockBanController::class, 'destroy'])
        ->name('stock-ban.destroy')
        ->middleware('can:stock-ban-delete');

    // Other Stock Items Edit/Update/Delete Routes
    Route::get('stock-ban/velg-history/{type}/{id}', [\App\Http\Controllers\StockBanController::class, 'showVelgHistory'])
        ->name('stock-ban.velg-history')
        ->where('type', 'ring-velg|velg')
        ->middleware('can:stock-ban-view');
    Route::patch('stock-ban/velg-history/{type}/{id}/usage/{usageId}', [\App\Http\Controllers\StockBanController::class, 'updateVelgUsageDate'])
        ->name('stock-ban.velg-history.update-usage-date')
        ->where('type', 'ring-velg|velg')
        ->middleware('can:stock-ban-update');
    Route::delete('stock-ban/velg-history/{type}/{id}/usage/{usageId}', [\App\Http\Controllers\StockBanController::class, 'destroyVelgUsage'])
        ->name('stock-ban.velg-history.destroy-usage')
        ->where('type', 'ring-velg|velg')
        ->middleware('can:stock-ban-delete');
    Route::get('stock-ban/edit-lain/{type}/{id}', [\App\Http\Controllers\StockBanController::class, 'editStockLain'])
        ->name('stock-ban.edit-lain')
        ->middleware('can:stock-ban-update');
    Route::put('stock-ban/update-lain/{type}/{id}', [\App\Http\Controllers\StockBanController::class, 'updateStockLain'])
        ->name('stock-ban.update-lain')
        ->middleware('can:stock-ban-update');
    Route::delete('stock-ban/destroy-lain/{type}/{id}', [\App\Http\Controllers\StockBanController::class, 'destroyStockLain'])
        ->name('stock-ban.destroy-lain')
        ->middleware('can:stock-ban-delete');

    // Invoice Kanisir Ban
    Route::get('invoice-kanisir-ban/{invoice_kanisir_ban}/print', [\App\Http\Controllers\InvoiceKanisirBanController::class, 'print'])->name('invoice-kanisir-ban.print');
    Route::resource('invoice-kanisir-ban', \App\Http\Controllers\InvoiceKanisirBanController::class);

    // ═══════════════════════════════════════════════════════════════════════
    // 👥 KARYAWAN TIDAK TETAP MANAGEMENT
    // ═══════════════════════════════════════════════════════════════════════
    Route::get('karyawan-tidak-tetap/template', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'downloadTemplate'])
        ->name('karyawan-tidak-tetap.template')
        ->middleware('can:karyawan-tidak-tetap-create');

    Route::get('karyawan-tidak-tetap/{karyawan_tidak_tetap}/print', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'printSingle'])
        ->name('karyawan-tidak-tetap.print-single')
        ->middleware('can:karyawan-tidak-tetap-view');

    Route::post('karyawan-tidak-tetap/import', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'import'])
        ->name('karyawan-tidak-tetap.import')
        ->middleware('can:karyawan-tidak-tetap-create');

    Route::get('karyawan-tidak-tetap', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'index'])
        ->name('karyawan-tidak-tetap.index')
        ->middleware('can:karyawan-tidak-tetap-view');
    Route::get('karyawan-tidak-tetap/create', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'create'])
        ->name('karyawan-tidak-tetap.create')
        ->middleware('can:karyawan-tidak-tetap-create');
    Route::post('karyawan-tidak-tetap', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'store'])
        ->name('karyawan-tidak-tetap.store')
        ->middleware('can:karyawan-tidak-tetap-create');
    Route::get('karyawan-tidak-tetap/{karyawan_tidak_tetap}', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'show'])
        ->name('karyawan-tidak-tetap.show')
        ->middleware('can:karyawan-tidak-tetap-view');
    Route::get('karyawan-tidak-tetap/{karyawan_tidak_tetap}/edit', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'edit'])
        ->name('karyawan-tidak-tetap.edit')
        ->middleware('can:karyawan-tidak-tetap-update');
    Route::put('karyawan-tidak-tetap/{karyawan_tidak_tetap}', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'update'])
        ->name('karyawan-tidak-tetap.update')
        ->middleware('can:karyawan-tidak-tetap-update');
    Route::delete('karyawan-tidak-tetap/{karyawan_tidak_tetap}', [\App\Http\Controllers\KaryawanTidakTetapController::class, 'destroy'])
        ->name('karyawan-tidak-tetap.destroy')
        ->middleware('can:karyawan-tidak-tetap-delete');
    Route::post('tanda-terima-lcl/sync-prospek', [TandaTerimaLclController::class, 'syncProspek'])->name('tanda-terima-lcl.sync-prospek');
    Route::post('tanda-terima-lcl/sync-manifest', [TandaTerimaLclController::class, 'syncManifest'])
        ->name('tanda-terima-lcl.sync-manifest')
        ->middleware('only.kiky');

    // ═══════════════════════════════════════════════════════════════════════
    // 📄 MASTER DOKUMEN PERIJINAN KAPAL
    // ═══════════════════════════════════════════════════════════════════════
    Route::get('master-dokumen-perijinan-kapal', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'index'])
        ->name('master-dokumen-perijinan-kapal.index')
        ->middleware('can:master-dokumen-perijinan-kapal-view');
    Route::get('master-dokumen-perijinan-kapal/create', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'create'])
        ->name('master-dokumen-perijinan-kapal.create')
        ->middleware('can:master-dokumen-perijinan-kapal-create');
    Route::post('master-dokumen-perijinan-kapal', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'store'])
        ->name('master-dokumen-perijinan-kapal.store')
        ->middleware('can:master-dokumen-perijinan-kapal-create');
    Route::get('master-dokumen-perijinan-kapal/{master_dokumen_perijinan_kapal}', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'show'])
        ->name('master-dokumen-perijinan-kapal.show')
        ->middleware('can:master-dokumen-perijinan-kapal-view');
    Route::get('master-dokumen-perijinan-kapal/{master_dokumen_perijinan_kapal}/edit', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'edit'])
        ->name('master-dokumen-perijinan-kapal.edit')
        ->middleware('can:master-dokumen-perijinan-kapal-update');
    Route::put('master-dokumen-perijinan-kapal/{master_dokumen_perijinan_kapal}', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'update'])
        ->name('master-dokumen-perijinan-kapal.update')
        ->middleware('can:master-dokumen-perijinan-kapal-update');
    Route::delete('master-dokumen-perijinan-kapal/{master_dokumen_perijinan_kapal}', [\App\Http\Controllers\DokumenPerijinanKapalController::class, 'destroy'])
        ->name('master-dokumen-perijinan-kapal.destroy')
        ->middleware('can:master-dokumen-perijinan-kapal-delete');

    // ═══════════════════════════════════════════════════════════════════════
    // 🚛 MASTER PRICELIST BIAYA TRUCKING
    // ═══════════════════════════════════════════════════════════════════════
    Route::get('master-pricelist-biaya-trucking', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'index'])
        ->name('master.pricelist-biaya-trucking.index')
        ->middleware('can:master-pricelist-biaya-trucking-view');
    Route::get('master-pricelist-biaya-trucking/create', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'create'])
        ->name('master.pricelist-biaya-trucking.create')
        ->middleware('can:master-pricelist-biaya-trucking-create');
    Route::post('master-pricelist-biaya-trucking', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'store'])
        ->name('master.pricelist-biaya-trucking.store')
        ->middleware('can:master-pricelist-biaya-trucking-create');
    Route::get('master-pricelist-biaya-trucking/{pricelistBiayaTrucking}', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'show'])
        ->name('master.pricelist-biaya-trucking.show')
        ->middleware('can:master-pricelist-biaya-trucking-view');
    Route::get('master-pricelist-biaya-trucking/{pricelistBiayaTrucking}/edit', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'edit'])
        ->name('master.pricelist-biaya-trucking.edit')
        ->middleware('can:master-pricelist-biaya-trucking-update');
    Route::put('master-pricelist-biaya-trucking/{pricelistBiayaTrucking}', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'update'])
        ->name('master.pricelist-biaya-trucking.update')
        ->middleware('can:master-pricelist-biaya-trucking-update');
    Route::delete('master-pricelist-biaya-trucking/{pricelistBiayaTrucking}', [\App\Http\Controllers\MasterPricelistBiayaTruckingController::class, 'destroy'])
        ->name('master.pricelist-biaya-trucking.destroy')
        ->middleware('can:master-pricelist-biaya-trucking-delete');

    // ═══════════════════════════════════════════════════════════════════════
    // 🚛 MASTER PRICELIST LEMBUR
    // ═══════════════════════════════════════════════════════════════════════
    Route::get('master-pricelist-lembur', [\App\Http\Controllers\MasterPricelistLemburController::class, 'index'])
        ->name('master.pricelist-lembur.index')
        ->middleware('can:master-pricelist-lembur-view');
    Route::get('master-pricelist-lembur/create', [\App\Http\Controllers\MasterPricelistLemburController::class, 'create'])
        ->name('master.pricelist-lembur.create')
        ->middleware('can:master-pricelist-lembur-create');
    Route::post('master-pricelist-lembur', [\App\Http\Controllers\MasterPricelistLemburController::class, 'store'])
        ->name('master.pricelist-lembur.store')
        ->middleware('can:master-pricelist-lembur-create');
    Route::get('master-pricelist-lembur/{pricelistLembur}/edit', [\App\Http\Controllers\MasterPricelistLemburController::class, 'edit'])
        ->name('master.pricelist-lembur.edit')
        ->middleware('can:master-pricelist-lembur-update');
    Route::put('master-pricelist-lembur/{pricelistLembur}', [\App\Http\Controllers\MasterPricelistLemburController::class, 'update'])
        ->name('master.pricelist-lembur.update')
        ->middleware('can:master-pricelist-lembur-update');
    Route::delete('master-pricelist-lembur/{pricelistLembur}', [\App\Http\Controllers\MasterPricelistLemburController::class, 'destroy'])
        ->name('master.pricelist-lembur.destroy')
        ->middleware('can:master-pricelist-lembur-delete');

    // ═══════════════════════════════════════════════════════════════════════
    // 📜 MASTER SERTIFIKAT KAPAL
    // ═══════════════════════════════════════════════════════════════════════
    Route::get('master-sertifikat-kapal', [SertifikatKapalController::class, 'index'])
        ->name('master-sertifikat-kapal.index')
        ->middleware('can:master-sertifikat-kapal-view');
    Route::get('master-sertifikat-kapal/export-excel', [SertifikatKapalController::class, 'exportExcel'])
        ->name('master-sertifikat-kapal.export-excel')
        ->middleware('can:master-sertifikat-kapal-view');
    Route::get('master-sertifikat-kapal/create', [SertifikatKapalController::class, 'create'])
        ->name('master-sertifikat-kapal.create')
        ->middleware('can:master-sertifikat-kapal-create');
    Route::post('master-sertifikat-kapal', [SertifikatKapalController::class, 'store'])
        ->name('master-sertifikat-kapal.store')
        ->middleware('can:master-sertifikat-kapal-create');
    Route::get('master-sertifikat-kapal/{master_sertifikat_kapal}', [SertifikatKapalController::class, 'show'])
        ->name('master-sertifikat-kapal.show')
        ->middleware('can:master-sertifikat-kapal-view');
    Route::get('master-sertifikat-kapal/{master_sertifikat_kapal}/edit', [SertifikatKapalController::class, 'edit'])
        ->name('master-sertifikat-kapal.edit')
        ->middleware('can:master-sertifikat-kapal-update');
    Route::put('master-sertifikat-kapal/{master_sertifikat_kapal}', [SertifikatKapalController::class, 'update'])
        ->name('master-sertifikat-kapal.update')
        ->middleware('can:master-sertifikat-kapal-update');
    Route::delete('master-sertifikat-kapal/{master_sertifikat_kapal}', [SertifikatKapalController::class, 'destroy'])
        ->name('master-sertifikat-kapal.destroy')
        ->middleware('can:master-sertifikat-kapal-delete');

    // ═══════════════════════════════════════════════════════════════════════
    // 📋 MONITORING CEK KENDARAAN (ADMIN)
    // ═══════════════════════════════════════════════════════════════════════
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('cek-kendaraan', [\App\Http\Controllers\CekKendaraanController::class, 'index'])
            ->name('cek-kendaraan.index')
            ->middleware('can:monitoring-cek-kendaraan-view');

        Route::get('cek-kendaraan-daily', [\App\Http\Controllers\CekKendaraanController::class, 'dailyDashboard'])
            ->name('cek-kendaraan.daily')
            ->middleware('can:monitoring-cek-kendaraan-daily-view');

        Route::get('cek-kendaraan-daily/export', [\App\Http\Controllers\CekKendaraanController::class, 'exportDaily'])
            ->name('cek-kendaraan.daily.export')
            ->middleware('can:monitoring-cek-kendaraan-daily-view');

        Route::get('cek-kendaraan-weekly', [\App\Http\Controllers\CekKendaraanController::class, 'weeklyDashboard'])
            ->name('cek-kendaraan.weekly')
            ->middleware('can:monitoring-cek-kendaraan-weekly-view');

        Route::get('cek-kendaraan-weekly/export', [\App\Http\Controllers\CekKendaraanController::class, 'exportWeekly'])
            ->name('cek-kendaraan.weekly.export')
            ->middleware('can:monitoring-cek-kendaraan-weekly-view');

        Route::get('cek-kendaraan/{cekKendaraan}', [\App\Http\Controllers\CekKendaraanController::class, 'show'])
            ->name('cek-kendaraan.show')
            ->middleware('can:monitoring-cek-kendaraan-view');
    });

    // 🛡️ APPROVAL TANDA TERIMA (INSURANCE)
    Route::prefix('approval-tanda-terima-pelabuhan')->name('approval-tanda-terima-pelabuhan.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ApprovalTandaTerimaPelabuhanController::class, 'index'])
            ->name('index')->middleware('can:approval-tanda-terima-pelabuhan-view');
        Route::patch('/{tandaTerima}', [\App\Http\Controllers\ApprovalTandaTerimaPelabuhanController::class, 'approve'])
            ->name('approve')->middleware('can:approval-tanda-terima-pelabuhan-approve');
    });

    Route::prefix('approval-tanda-terima')->name('approval-tanda-terima.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TandaTerimaApprovalController::class, 'index'])
            ->name('index')
            ->middleware('can:approval-tanda-terima-view');
        Route::post('{sourceType}/{id}/upload', [\App\Http\Controllers\TandaTerimaApprovalController::class, 'upload'])
            ->name('upload')
            ->middleware('can:approval-tanda-terima-upload');
        Route::delete('{sourceType}/{id}/delete-document/{column}/{index}', [\App\Http\Controllers\TandaTerimaApprovalController::class, 'deleteDocument'])
            ->name('delete-document')
            ->middleware('can:approval-tanda-terima-upload');
        Route::post('{sourceType}/{id}/approve', [\App\Http\Controllers\TandaTerimaApprovalController::class, 'approve'])
            ->name('approve')
            ->middleware('can:approval-tanda-terima-approve');
        Route::post('{sourceType}/{id}/reject', [\App\Http\Controllers\TandaTerimaApprovalController::class, 'reject'])
            ->name('reject')
            ->middleware('can:approval-tanda-terima-approve');
    });

    Route::get('approval-tanda-terima-2', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'index'])
        ->name('approval-tanda-terima-2.index')
        ->middleware('can:approval-tanda-terima-2-view');
    Route::get('approval-tanda-terima-2/shippers', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'searchShippers'])
        ->name('approval-tanda-terima-2.shippers')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::post('approval-tanda-terima-2/ttsj', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'storeTtsj'])
        ->name('approval-tanda-terima-2.ttsj.store')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::post('approval-tanda-terima-2/{sourceType}/swap-order', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'swapOrder'])
        ->name('approval-tanda-terima-2.swap-order')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::post('approval-tanda-terima-2/{sourceType}/{id}/export', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'export'])
        ->name('approval-tanda-terima-2.export')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::post('approval-tanda-terima-2/{sourceType}/export-bulk', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'exportBulk'])
        ->name('approval-tanda-terima-2.export-bulk')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::post('approval-tanda-terima-2/{sourceType}/manifest-sugeng', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'sendToManifestSugeng'])
        ->name('approval-tanda-terima-2.manifest-sugeng')
        ->middleware('can:manifest-sugeng-manage');
    Route::get('manifest-sugeng', [\App\Http\Controllers\ManifestSugengController::class, 'index'])
        ->name('manifest-sugeng.index')
        ->middleware('can:manifest-sugeng-view');
    Route::get('manifest-sugeng/voyages/{namaKapal}', [\App\Http\Controllers\ManifestSugengController::class, 'voyages'])
        ->name('manifest-sugeng.voyages')
        ->middleware('can:manifest-sugeng-view');
    Route::post('manifest-sugeng/assign-voyage', [\App\Http\Controllers\ManifestSugengController::class, 'assignVoyage'])
        ->name('manifest-sugeng.assign-voyage')
        ->middleware('can:manifest-sugeng-manage');
    Route::get('manifest-sugeng/export', [\App\Http\Controllers\ManifestSugengController::class, 'export'])
        ->name('manifest-sugeng.export')
        ->middleware('can:manifest-sugeng-view');
    Route::get('manifest-sugeng/{manifestSugeng}', [\App\Http\Controllers\ManifestSugengController::class, 'show'])
        ->name('manifest-sugeng.show')
        ->middleware('can:manifest-sugeng-view');
    Route::delete('manifest-sugeng/{manifestSugeng}', [\App\Http\Controllers\ManifestSugengController::class, 'destroy'])
        ->name('manifest-sugeng.destroy')
        ->middleware('can:manifest-sugeng-manage');
    Route::put('manifest-sugeng/{manifestSugeng}', [\App\Http\Controllers\ManifestSugengController::class, 'update'])
        ->name('manifest-sugeng.update')
        ->middleware('can:manifest-sugeng-manage');
    Route::patch('manifest-sugeng/{manifestSugeng}/nomor-bl', [\App\Http\Controllers\ManifestSugengController::class, 'updateNomorBl'])
        ->name('manifest-sugeng.nomor-bl.update')
        ->middleware('can:manifest-sugeng-manage');
    Route::patch('manifest-sugeng/{manifestSugeng}/cell', [\App\Http\Controllers\ManifestSugengController::class, 'updateCell'])
        ->name('manifest-sugeng.cell.update')
        ->middleware('can:manifest-sugeng-manage');
    Route::delete('manifest-sugeng/rows/remove', [\App\Http\Controllers\ManifestSugengController::class, 'removeRows'])
        ->name('manifest-sugeng.rows.remove')
        ->middleware('can:manifest-sugeng-manage');
    Route::patch('manifest-sugeng/rows/mark', [\App\Http\Controllers\ManifestSugengController::class, 'markRows'])
        ->name('manifest-sugeng.rows.mark')
        ->middleware('can:manifest-sugeng-manage');
    Route::patch('manifest-sugeng/rows/move', [\App\Http\Controllers\ManifestSugengController::class, 'moveRows'])
        ->name('manifest-sugeng.rows.move')
        ->middleware('can:manifest-sugeng-manage');
    Route::delete('approval-tanda-terima-2/{sourceType}/export-bulk', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'clearExportBulk'])
        ->name('approval-tanda-terima-2.clear-export-bulk')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::delete('approval-tanda-terima-2/{sourceType}/{id}/export', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'clearExport'])
        ->name('approval-tanda-terima-2.clear-export')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::put('approval-tanda-terima-2/{sourceType}/{id}', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'update'])
        ->name('approval-tanda-terima-2.update')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::put('approval-tanda-terima-2/fcl/{id}/shippers', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'addFclShipper'])
        ->name('approval-tanda-terima-2.fcl-shippers.store')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::put('approval-tanda-terima-2/fcl/{id}/shippers/{detailId}', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'updateFclShipper'])
        ->name('approval-tanda-terima-2.fcl-shippers.update')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::put('approval-tanda-terima-2/fcl/{id}/shippers/{detailId}/goods', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'updateFclShipperGoods'])
        ->name('approval-tanda-terima-2.fcl-shippers.goods')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::delete('approval-tanda-terima-2/fcl/{id}/shippers/{detailId}', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'removeFclShipper'])
        ->name('approval-tanda-terima-2.fcl-shippers.destroy')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::put('approval-tanda-terima-2/{sourceType}/{id}/goods', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'updateGoods'])
        ->name('approval-tanda-terima-2.update-goods')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::put('approval-tanda-terima-2/{sourceType}/{id}/incomplete', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'setIncomplete'])
        ->name('approval-tanda-terima-2.set-incomplete')
        ->middleware('can:approval-tanda-terima-2-approve');
    Route::delete('approval-tanda-terima-2/{sourceType}/{id}', [\App\Http\Controllers\ApprovalTandaTerimaDuaController::class, 'destroy'])
        ->name('approval-tanda-terima-2.destroy')
        ->middleware('can:approval-tanda-terima-2-approve');

    // 🚚 TANDA TERIMA SURAT JALAN TARIK KOSONG BATAM
    Route::get('tanda-terima-surat-jalan-tarik-kosong-batam/print/{id}', [App\Http\Controllers\TandaTerimaSuratJalanTarikKosongBatamController::class, 'print'])->name('tanda-terima-surat-jalan-tarik-kosong-batam.print');
    Route::get('tanda-terima-surat-jalan-tarik-kosong-batam/get-surat-jalan-data', [App\Http\Controllers\TandaTerimaSuratJalanTarikKosongBatamController::class, 'getSuratJalanData'])->name('tanda-terima-surat-jalan-tarik-kosong-batam.get-surat-jalan-data');
    Route::resource('tanda-terima-surat-jalan-tarik-kosong-batam', App\Http\Controllers\TandaTerimaSuratJalanTarikKosongBatamController::class)->parameters([
        'tanda-terima-surat-jalan-tarik-kosong-batam' => 'tandaTerima',
    ]);

    // 📦 TANDA TERIMA BATAM
    Route::get('tanda-terima-batam/select-surat-jalan', [App\Http\Controllers\TandaTerimaBatamController::class, 'selectSuratJalan'])
        ->name('tanda-terima-batam.select-surat-jalan')
        ->middleware('can:tanda-terima-batam-view');
    Route::resource('tanda-terima-batam', App\Http\Controllers\TandaTerimaBatamController::class)
        ->middleware([
            'index' => 'can:tanda-terima-batam-view',
            'create' => 'can:tanda-terima-batam-create',
            'store' => 'can:tanda-terima-batam-create',
            'show' => 'can:tanda-terima-batam-view',
            'edit' => 'can:tanda-terima-batam-update',
            'update' => 'can:tanda-terima-batam-update',
            'destroy' => 'can:tanda-terima-batam-delete',
        ]);

    // 📦 KWITANSI MODULE
    Route::get('kwitansi/select-ship', [App\Http\Controllers\KwitansiController::class, 'selectShip'])->name('kwitansi.select-ship');
    Route::get('kwitansi/{kwitansi}/print', [App\Http\Controllers\KwitansiController::class, 'print'])->name('kwitansi.print');
    Route::resource('kwitansi', App\Http\Controllers\KwitansiController::class)->middleware([
        'index' => 'can:kwitansi-view',
        'create' => 'can:kwitansi-create',
        'store' => 'can:kwitansi-create',
        'show' => 'can:kwitansi-view',
        'edit' => 'can:kwitansi-update',
        'update' => 'can:kwitansi-update',
        'destroy' => 'can:kwitansi-delete',
    ]);

});

// =====================================================================
// Master Pricelist Freight - standalone routes (nama TIDAK pakai prefix master.)
// URL tetap /master/pricelist-freight/...
// =====================================================================
Route::middleware(['auth',
    \App\Http\Middleware\EnsureKaryawanPresent::class,
    \App\Http\Middleware\EnsureUserApproved::class,
    \App\Http\Middleware\EnsureCrewChecklistComplete::class,
])->prefix('master')->group(function () {
    Route::post('pricelist-freight/import', [\App\Http\Controllers\MasterPricelistFreightController::class, 'import'])->name('master-pricelist-freight.import')->middleware('can:master-pricelist-freight-create');
    Route::get('pricelist-freight/download-template', [\App\Http\Controllers\MasterPricelistFreightController::class, 'downloadTemplate'])->name('master-pricelist-freight.download-template')->middleware('can:master-pricelist-freight-view');

    Route::resource('pricelist-freight', \App\Http\Controllers\MasterPricelistFreightController::class)
        ->names('master-pricelist-freight')
        ->parameters([
            'pricelist-freight' => 'masterPricelistFreight',
        ])
        ->middleware([
            'index' => 'can:master-pricelist-freight-view',
            'show' => 'can:master-pricelist-freight-view',
            'create' => 'can:master-pricelist-freight-create',
            'store' => 'can:master-pricelist-freight-create',
            'edit' => 'can:master-pricelist-freight-update',
            'update' => 'can:master-pricelist-freight-update',
            'destroy' => 'can:master-pricelist-freight-delete',
        ]);

    Route::resource('pricelist-biaya-storage', \App\Http\Controllers\MasterPricelistBiayaStorageController::class)
        ->names('master-pricelist-biaya-storage')
        ->parameters([
            'pricelist-biaya-storage' => 'masterPricelistBiayaStorage',
        ])
        ->middleware([
            'index' => 'can:master-pricelist-biaya-storage-view',
            'show' => 'can:master-pricelist-biaya-storage-view',
            'create' => 'can:master-pricelist-biaya-storage-create',
            'store' => 'can:master-pricelist-biaya-storage-create',
            'edit' => 'can:master-pricelist-biaya-storage-update',
            'update' => 'can:master-pricelist-biaya-storage-update',
            'destroy' => 'can:master-pricelist-biaya-storage-delete',
        ]);

    Route::resource('pricelist-biaya-storage-pelindo', \App\Http\Controllers\MasterPricelistBiayaStoragePelindoController::class)
        ->names('master-pricelist-biaya-storage-pelindo')
        ->except(['show'])
        ->parameters([
            'pricelist-biaya-storage-pelindo' => 'pricelist',
        ])
        ->middleware([
            'index' => 'can:master-pricelist-biaya-storage-pelindo-view',
            'create' => 'can:master-pricelist-biaya-storage-pelindo-create',
            'store' => 'can:master-pricelist-biaya-storage-pelindo-create',
            'edit' => 'can:master-pricelist-biaya-storage-pelindo-update',
            'update' => 'can:master-pricelist-biaya-storage-pelindo-update',
            'destroy' => 'can:master-pricelist-biaya-storage-pelindo-delete',
        ]);

    Route::resource('pricelist-perijinan', \App\Http\Controllers\MasterPricelistPerijinanController::class)
        ->names('master.pricelist-perijinan')
        ->middleware([
            'index' => 'can:master-pricelist-perijinan-view',
            'show' => 'can:master-pricelist-perijinan-view',
            'create' => 'can:master-pricelist-perijinan-create',
            'store' => 'can:master-pricelist-perijinan-create',
            'edit' => 'can:master-pricelist-perijinan-update',
            'update' => 'can:master-pricelist-perijinan-update',
            'destroy' => 'can:master-pricelist-perijinan-delete',
        ]);

    Route::resource('pricelist-pelindo', \App\Http\Controllers\PricelistPelindoController::class)
        ->names('master.pricelist-pelindo')
        ->middleware([
            'index' => 'can:master-pricelist-pelindo-view',
            'show' => 'can:master-pricelist-pelindo-view',
            'create' => 'can:master-pricelist-pelindo-create',
            'store' => 'can:master-pricelist-pelindo-create',
            'edit' => 'can:master-pricelist-pelindo-update',
            'update' => 'can:master-pricelist-pelindo-update',
            'destroy' => 'can:master-pricelist-pelindo-delete',
        ]);

    Route::get('perbaikan-kontainer/generate-nomor-pranota', [\App\Http\Controllers\PerbaikanKontainerController::class, 'generateNomorPranota'])
        ->name('perbaikan-kontainer.generate-nomor-pranota')
        ->middleware('can:perbaikan-kontainer-view');

    Route::get('perbaikan-kontainer/excel', [\App\Http\Controllers\PerbaikanKontainerController::class, 'excel'])
        ->name('perbaikan-kontainer.excel')
        ->middleware('can:perbaikan-kontainer-view');

    Route::post('perbaikan-kontainer/masuk-pranota', [\App\Http\Controllers\PerbaikanKontainerController::class, 'masukPranota'])
        ->name('perbaikan-kontainer.masuk-pranota')
        ->middleware('can:perbaikan-kontainer-view');

    Route::post('perbaikan-kontainer/update-biaya-riil', [\App\Http\Controllers\PerbaikanKontainerController::class, 'updateBiayaRiil'])
        ->name('perbaikan-kontainer.update-biaya-riil')
        ->middleware('can:perbaikan-kontainer-update');

    Route::resource('perbaikan-kontainer', \App\Http\Controllers\PerbaikanKontainerController::class)
        ->names('perbaikan-kontainer')
        ->middleware([
            'index' => 'can:perbaikan-kontainer-view',
            'show' => 'can:perbaikan-kontainer-view',
            'create' => 'can:perbaikan-kontainer-update',
            'store' => 'can:perbaikan-kontainer-update',
            'edit' => 'can:perbaikan-kontainer-update',
            'update' => 'can:perbaikan-kontainer-update',
            'destroy' => 'can:perbaikan-kontainer-delete',
        ]);

    // Pranota Perbaikan Kontainer routes
    Route::get('pranota-perbaikan-kontainer', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'index'])
        ->name('pranota-perbaikan-kontainer.index')
        ->middleware('can:pranota-perbaikan-kontainer-view');
    Route::get('pranota-perbaikan-kontainer/create', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'create'])
        ->name('pranota-perbaikan-kontainer.create')
        ->middleware('can:pranota-perbaikan-kontainer-create');
    Route::post('pranota-perbaikan-kontainer', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'store'])
        ->name('pranota-perbaikan-kontainer.store')
        ->middleware('can:pranota-perbaikan-kontainer-create');
    Route::get('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'show'])
        ->name('pranota-perbaikan-kontainer.show')
        ->middleware('can:pranota-perbaikan-kontainer-view');
    Route::get('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}/edit', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'edit'])
        ->name('pranota-perbaikan-kontainer.edit')
        ->middleware('can:pranota-perbaikan-kontainer-update');
    Route::put('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'update'])
        ->name('pranota-perbaikan-kontainer.update')
        ->middleware('can:pranota-perbaikan-kontainer-update');
    Route::put('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}/update-item', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'updateItem'])
        ->name('pranota-perbaikan-kontainer.update-item')
        ->middleware('can:pranota-perbaikan-kontainer-update');
    Route::delete('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'destroy'])
        ->name('pranota-perbaikan-kontainer.destroy')
        ->middleware('can:pranota-perbaikan-kontainer-delete');
    Route::get('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}/print', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'print'])
        ->name('pranota-perbaikan-kontainer.print')
        ->middleware('can:pranota-perbaikan-kontainer-print');

    Route::get('pranota-perbaikan-kontainer/{pranotaPerbaikanKontainer}/excel', [\App\Http\Controllers\PranotaPerbaikanKontainerController::class, 'excel'])
        ->name('pranota-perbaikan-kontainer.excel')
        ->middleware('can:pranota-perbaikan-kontainer-print');

    // Payroll
    Route::get('/payroll', [\App\Http\Controllers\PayrollController::class, 'index'])->name('payroll.index')->middleware('can:payroll-view');
    Route::get('/payroll/uang-makan', [\App\Http\Controllers\PayrollController::class, 'uangMakan'])->name('payroll.uang-makan')->middleware('can:payroll-view');
    Route::post('/payroll/uang-makan', [\App\Http\Controllers\PayrollController::class, 'storeUangMakan'])->name('payroll.uang-makan.store')->middleware('can:payroll-view');
    Route::get('pranota-uang-makan/{id}/export-excel', [\App\Http\Controllers\PranotaUangMakanController::class, 'exportExcel'])->name('pranota-uang-makan.export-excel')->middleware('can:payroll-view');
    Route::get('pranota-uang-makan/{id}/export-auto-transfer', [\App\Http\Controllers\PranotaUangMakanController::class, 'exportAutoTransfer'])->name('pranota-uang-makan.export-auto-transfer')->middleware('can:payroll-view');
    Route::post('pranota-uang-makan/{id}/refresh-absensi', [\App\Http\Controllers\PranotaUangMakanController::class, 'refreshAbsensi'])->name('pranota-uang-makan.refresh-absensi')->middleware('can:payroll-view');

    // Restore PranotaUangMakan untuk menyimpan draft Kalkulasi Uang Makan
    Route::resource('pranota-uang-makan', \App\Http\Controllers\PranotaUangMakanController::class)->middleware('can:payroll-view');

    // Tambah controller baru untuk Pranota Gabungan PUML
    Route::post('pranota-puml/{id}/potongan', [\App\Http\Controllers\PranotaPumlController::class, 'storePotongan'])->name('pranota-puml.store-potongan')->middleware('can:pranota-puml-view');
    Route::post('pranota-puml/detach-uang-makan/{id}', [\App\Http\Controllers\PranotaPumlController::class, 'detachUangMakan'])->name('pranota-puml.detach-uang-makan')->middleware('can:pranota-puml-view');
    Route::post('pranota-puml/detach-lembur/{id}', [\App\Http\Controllers\PranotaPumlController::class, 'detachLembur'])->name('pranota-puml.detach-lembur')->middleware('can:pranota-puml-view');
    Route::get('pranota-puml/{id}/export-excel', [\App\Http\Controllers\PranotaPumlController::class, 'exportExcel'])->name('pranota-puml.export-excel')->middleware('can:pranota-puml-view');
    Route::get('pranota-puml/{id}/export-auto-transfer', [\App\Http\Controllers\PranotaPumlController::class, 'exportAutoTransfer'])->name('pranota-puml.export-auto-transfer')->middleware('can:pranota-puml-view');
    Route::get('pranota-puml/{id}/print', [\App\Http\Controllers\PranotaPumlController::class, 'print'])->name('pranota-puml.print')->middleware('can:pranota-puml-view');
    Route::resource('pranota-puml', \App\Http\Controllers\PranotaPumlController::class)->middleware('can:pranota-puml-view');

    // Perhitungan Lembur
    Route::get('/payroll/perhitungan-lembur', [\App\Http\Controllers\PerhitunganLemburController::class, 'index'])->name('payroll.perhitungan-lembur')->middleware('can:payroll-perhitungan-lembur-view');
    Route::get('/payroll/pranota-lembur-karyawan', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'index'])->name('pranota-lembur-karyawan.index')->middleware('can:payroll-view');
    Route::post('/payroll/pranota-lembur-karyawan', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'store'])->name('pranota-lembur-karyawan.store')->middleware('can:payroll-perhitungan-lembur-create');
    Route::get('/payroll/pranota-lembur-karyawan/{id}/employee-candidates', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'employeeCandidates'])->name('pranota-lembur-karyawan.employee-candidates')->middleware('can:payroll-view');
    Route::post('/payroll/pranota-lembur-karyawan/{id}/employees', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'addEmployees'])->name('pranota-lembur-karyawan.add-employees')->middleware('can:payroll-view');
    Route::get('/payroll/pranota-lembur-karyawan/{id}', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'show'])->name('pranota-lembur-karyawan.show')->middleware('can:payroll-view');
    Route::get('/payroll/pranota-lembur-karyawan/{id}/edit', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'edit'])->name('pranota-lembur-karyawan.edit')->middleware('can:payroll-view');
    Route::put('/payroll/pranota-lembur-karyawan/{id}', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'update'])->name('pranota-lembur-karyawan.update')->middleware('can:payroll-view');
    Route::post('/payroll/pranota-lembur-karyawan/{id}/refresh-attendance', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'refreshAttendance'])->name('pranota-lembur-karyawan.refresh-attendance')->middleware('can:payroll-view');
    Route::get('/payroll/pranota-lembur-karyawan/{id}/export', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'export'])->name('pranota-lembur-karyawan.export')->middleware('can:payroll-view');
    Route::delete('/payroll/pranota-lembur-karyawan/{id}', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'destroy'])->name('pranota-lembur-karyawan.destroy')->middleware('can:payroll-view');

    // Tunjangan UMKM
    Route::get('tunjangan-umkm', [\App\Http\Controllers\TunjanganUmkmController::class, 'index'])
        ->name('tunjangan-umkm.index')->middleware('can:tunjangan-umkm-view');

    Route::get('tunjangan-umkm/calculate', [\App\Http\Controllers\TunjanganUmkmController::class, 'calculate'])
        ->name('tunjangan-umkm.calculate')->middleware('can:tunjangan-umkm-view');

    // Master Tunjangan
    Route::resource('master/tunjangan', \App\Http\Controllers\MasterTunjanganController::class)
        ->names('master.tunjangan')
        ->middleware('can:master-tunjangan');

    // Data Karyawan (Cuti & Uang Makan)
    Route::get('cuti', [CutiController::class, 'index'])->name('cuti.index')->middleware('can:data-cuti-view');
    Route::get('cuti/create', [CutiController::class, 'create'])->name('cuti.create')->middleware('can:data-cuti-create');
    Route::post('cuti', [CutiController::class, 'store'])->name('cuti.store')->middleware('can:data-cuti-create');
    Route::get('cuti/{cuti}/edit', [CutiController::class, 'edit'])->name('cuti.edit')->middleware('can:data-cuti-edit');
    Route::put('cuti/{cuti}', [CutiController::class, 'update'])->name('cuti.update')->middleware('can:data-cuti-edit');
    Route::delete('cuti/{cuti}', [CutiController::class, 'destroy'])->name('cuti.destroy')->middleware('can:data-cuti-delete');

    Route::get('uang-lembur', [\App\Http\Controllers\UangLemburController::class, 'index'])->name('uang-lembur.index')->middleware('can:payroll-uang-karyawan-view');
    Route::get('uang-lembur/create', [\App\Http\Controllers\UangLemburController::class, 'create'])->name('uang-lembur.create')->middleware('can:payroll-uang-karyawan-create');
    Route::post('uang-lembur', [\App\Http\Controllers\UangLemburController::class, 'store'])->name('uang-lembur.store')->middleware('can:payroll-uang-karyawan-create');
    Route::get('uang-lembur/{uangLembur}/edit', [\App\Http\Controllers\UangLemburController::class, 'edit'])->name('uang-lembur.edit')->middleware('can:payroll-uang-karyawan-edit');
    Route::put('uang-lembur/{uangLembur}', [\App\Http\Controllers\UangLemburController::class, 'update'])->name('uang-lembur.update')->middleware('can:payroll-uang-karyawan-edit');
    Route::delete('uang-lembur/{uangLembur}', [\App\Http\Controllers\UangLemburController::class, 'destroy'])->name('uang-lembur.destroy')->middleware('can:payroll-uang-karyawan-delete');

    Route::delete('uang-makan/bulk-delete', [UangMakanController::class, 'bulkDelete'])->name('uang-makan.bulk-delete')->middleware('can:data-uang-makan-delete');
    Route::get('uang-makan/template', [UangMakanController::class, 'downloadTemplate'])->name('uang-makan.template')->middleware('can:data-uang-makan-create');
    Route::post('uang-makan/import', [UangMakanController::class, 'import'])->name('uang-makan.import')->middleware('can:data-uang-makan-create');
    Route::get('uang-makan/check-existing', [UangMakanController::class, 'checkExisting'])->name('uang-makan.check-existing')->middleware('can:data-uang-makan-create');
    Route::get('uang-makan', [UangMakanController::class, 'index'])->name('uang-makan.index')->middleware('can:data-uang-makan-view');
    Route::get('uang-makan/create', [UangMakanController::class, 'create'])->name('uang-makan.create')->middleware('can:data-uang-makan-create');
    Route::post('uang-makan', [UangMakanController::class, 'store'])->name('uang-makan.store')->middleware('can:data-uang-makan-create');
    Route::get('uang-makan/{uang_makan}/edit', [UangMakanController::class, 'edit'])->name('uang-makan.edit')->middleware('can:data-uang-makan-edit');
    Route::put('uang-makan/{uang_makan}', [UangMakanController::class, 'update'])->name('uang-makan.update')->middleware('can:data-uang-makan-edit');
    Route::delete('uang-makan/{uang_makan}', [UangMakanController::class, 'destroy'])->name('uang-makan.destroy')->middleware('can:data-uang-makan-delete');
    Route::post('uang-makan/bulk-delete', [UangMakanController::class, 'bulkDelete'])->name('uang-makan.bulk-delete')->middleware('can:data-uang-makan-delete');

    // Rekap Perbaikan Kontainer
    Route::get('rekap-perbaikan-kontainer/export', [\App\Http\Controllers\RekapPerbaikanKontainerController::class, 'export'])->name('rekap-perbaikan-kontainer.export');
    Route::delete('rekap-perbaikan-kontainer/{perbaikan}', [\App\Http\Controllers\RekapPerbaikanKontainerController::class, 'destroy'])->name('rekap-perbaikan-kontainer.destroy')->middleware('can:perbaikan-kontainer-delete');
    Route::get('rekap-perbaikan-kontainer', [\App\Http\Controllers\RekapPerbaikanKontainerController::class, 'index'])->name('rekap-perbaikan-kontainer.index');
    Route::get('rekap-perbaikan-kontainer/show', [\App\Http\Controllers\RekapPerbaikanKontainerController::class, 'show'])->name('rekap-perbaikan-kontainer.show');

    // Permintaan Amprahan
    Route::get('permohonan-amprahan', [\App\Http\Controllers\PermohonanAmprahanController::class, 'index'])->name('permohonan-amprahan.index')->middleware('can:permohonan-amprahan-view');
    Route::get('permohonan-amprahan/create', [\App\Http\Controllers\PermohonanAmprahanController::class, 'create'])->name('permohonan-amprahan.create')->middleware('can:permohonan-amprahan-create');
    Route::post('permohonan-amprahan', [\App\Http\Controllers\PermohonanAmprahanController::class, 'store'])->name('permohonan-amprahan.store')->middleware('can:permohonan-amprahan-create');
    Route::get('permohonan-amprahan/{id}', [\App\Http\Controllers\PermohonanAmprahanController::class, 'show'])->name('permohonan-amprahan.show')->middleware('can:permohonan-amprahan-view');
    Route::get('permohonan-amprahan/{id}/print', [\App\Http\Controllers\PermohonanAmprahanController::class, 'print'])->name('permohonan-amprahan.print')->middleware('can:permohonan-amprahan-view');
    Route::delete('permohonan-amprahan/{id}', [\App\Http\Controllers\PermohonanAmprahanController::class, 'destroy'])->name('permohonan-amprahan.destroy')->middleware('can:permohonan-amprahan-delete');

    // Approval Permintaan Amprahan
    Route::get('approval-permohonan-amprahan', [\App\Http\Controllers\PermohonanAmprahanController::class, 'approvalIndex'])->name('approval-permohonan-amprahan.index')->middleware('can:permohonan-amprahan-approve');
    Route::get('approval-permohonan-amprahan/{id}/process-form', [\App\Http\Controllers\PermohonanAmprahanController::class, 'approvalProcessForm'])->name('approval-permohonan-amprahan.process-form')->middleware('can:permohonan-amprahan-approve');
    Route::post('approval-permohonan-amprahan/{id}/process', [\App\Http\Controllers\PermohonanAmprahanController::class, 'process'])->name('approval-permohonan-amprahan.process')->middleware('can:permohonan-amprahan-approve');
    Route::post('approval-permohonan-amprahan/{id}/reject', [\App\Http\Controllers\PermohonanAmprahanController::class, 'reject'])->name('approval-permohonan-amprahan.reject')->middleware('can:permohonan-amprahan-approve');
    Route::post('approval-permohonan-amprahan/{id}/reset', [\App\Http\Controllers\PermohonanAmprahanController::class, 'resetApproval'])->name('approval-permohonan-amprahan.reset')->middleware('can:permohonan-amprahan-approve');

    // Tanggal Gerak Voyage
    Route::get('gerak-voyage/dashboard', [\App\Http\Controllers\GerakVoyageController::class, 'dashboard'])->name('gerak-voyage.dashboard')->middleware('can:gerak-voyage-view');
    Route::resource('gerak-voyage', \App\Http\Controllers\GerakVoyageController::class)->middleware('can:gerak-voyage-view');

    // Master Jadwal Kapal Berlabuh
    Route::get('master-jadwal-kapal-berlabuh/universal', [\App\Http\Controllers\MasterJadwalKapalBerlabuhController::class, 'universal'])
        ->name('master-jadwal-kapal-berlabuh.universal');
    Route::post('master-jadwal-kapal-berlabuh/universal', [\App\Http\Controllers\MasterJadwalKapalBerlabuhController::class, 'storeUniversal'])
        ->name('master-jadwal-kapal-berlabuh.universal.store');
    Route::put('master-jadwal-kapal-berlabuh/universal/{id}', [\App\Http\Controllers\MasterJadwalKapalBerlabuhController::class, 'updateUniversal'])
        ->name('master-jadwal-kapal-berlabuh.universal.update');
    Route::delete('master-jadwal-kapal-berlabuh/universal/{id}', [\App\Http\Controllers\MasterJadwalKapalBerlabuhController::class, 'destroyUniversal'])
        ->name('master-jadwal-kapal-berlabuh.universal.destroy');
    Route::get('master-jadwal-kapal-berlabuh/export', [\App\Http\Controllers\MasterJadwalKapalBerlabuhController::class, 'export'])
        ->name('master-jadwal-kapal-berlabuh.export')
        ->middleware('can:master-jadwal-kapal-berlabuh-export');
    Route::resource('master-jadwal-kapal-berlabuh', \App\Http\Controllers\MasterJadwalKapalBerlabuhController::class);

    // =========================================================
    // Berita & Pamflet (Konten PWA)
    // =========================================================
    Route::get('berita/{berita}/toggle-active', [\App\Http\Controllers\BeritaController::class, 'toggleActive'])->name('berita.toggle-active');
    Route::post('berita/{berita}/toggle-active', [\App\Http\Controllers\BeritaController::class, 'toggleActive']);
    Route::resource('berita', \App\Http\Controllers\BeritaController::class)->parameters(['berita' => 'berita']);
});

Route::middleware([
    'auth',
    \App\Http\Middleware\EnsureKaryawanPresent::class,
    \App\Http\Middleware\EnsureUserApproved::class,
    \App\Http\Middleware\EnsureCrewChecklistComplete::class,
])->prefix('ob-palka-pipa')->name('ob-palka-pipa.')->group(function () {
    $controller = \App\Http\Controllers\ObPalkaPipaController::class;
    Route::get('/', [$controller, 'index'])->name('index')->middleware('can:ob-palka-pipa-view');
    Route::get('/create', [$controller, 'create'])->name('create')->middleware('can:ob-palka-pipa-create');
    Route::post('/', [$controller, 'store'])->name('store')->middleware('can:ob-palka-pipa-create');
    Route::post('/pranota', [$controller, 'storePranota'])->name('pranota.store')->middleware('can:ob-palka-pipa-update');
    Route::get('/pranota', [\App\Http\Controllers\PranotaObPalkaPipaController::class, 'index'])->name('pranota.index')->middleware('can:ob-palka-pipa-view');
    Route::get('/pranota/{pranotaObPalkaPipa}/print', [\App\Http\Controllers\PranotaObPalkaPipaController::class, 'print'])->name('pranota.print')->middleware('can:ob-palka-pipa-view');
    Route::get('/pranota/{pranotaObPalkaPipa}', [\App\Http\Controllers\PranotaObPalkaPipaController::class, 'show'])->name('pranota.show')->middleware('can:ob-palka-pipa-view');
    Route::get('/{obPalkaPipa}/edit', [$controller, 'edit'])->name('edit')->middleware('can:ob-palka-pipa-update');
    Route::put('/{obPalkaPipa}', [$controller, 'update'])->name('update')->middleware('can:ob-palka-pipa-update');
    Route::delete('/{obPalkaPipa}', [$controller, 'destroy'])->name('destroy')->middleware('can:ob-palka-pipa-delete');
});

// Route alias payroll pranota lembur tanpa prefix master
Route::middleware(['auth'])->group(function () {
    Route::get('/payroll/perhitungan-lembur', [\App\Http\Controllers\PerhitunganLemburController::class, 'index'])->middleware('can:payroll-perhitungan-lembur-view');
    Route::get('/payroll/pranota-lembur-karyawan', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'index'])->middleware('can:payroll-view');
    Route::post('/payroll/pranota-lembur-karyawan', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'store'])->middleware('can:payroll-perhitungan-lembur-create');
    Route::get('/payroll/pranota-lembur-karyawan/{id}/employee-candidates', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'employeeCandidates'])->middleware('can:payroll-view');
    Route::post('/payroll/pranota-lembur-karyawan/{id}/employees', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'addEmployees'])->middleware('can:payroll-view');
    Route::get('/payroll/pranota-lembur-karyawan/{id}', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'show'])->middleware('can:payroll-view');
    Route::get('/payroll/pranota-lembur-karyawan/{id}/edit', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'edit'])->middleware('can:payroll-view');
    Route::put('/payroll/pranota-lembur-karyawan/{id}', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'update'])->middleware('can:payroll-view');
    Route::post('/payroll/pranota-lembur-karyawan/{id}/refresh-attendance', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'refreshAttendance'])->middleware('can:payroll-view');
    Route::get('/payroll/pranota-lembur-karyawan/{id}/export', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'export'])->middleware('can:payroll-view');
    Route::delete('/payroll/pranota-lembur-karyawan/{id}', [\App\Http\Controllers\PranotaLemburKaryawanController::class, 'destroy'])->middleware('can:payroll-view');
});
