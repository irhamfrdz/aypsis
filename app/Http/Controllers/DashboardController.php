<?php

namespace App\Http\Controllers;

use App\Models\Kontainer;
use App\Models\Mobil;
use App\Models\Prospek;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use AuthorizesRequests;

    /**
     * Menampilkan halaman dashboard dengan data ringkasan.
     *
     * @return \Illuminate\View\View|\Illuminate\Http\RedirectResponse
     */
    public function index()
    {
        $user = Auth::user();

        // Check if user is a driver (supir) - redirect to supir dashboard
        if ($user->isSupir()) {
            return redirect()->route('supir.dashboard');
        }

        // Check if user is HRD - redirect to hrd dashboard if they have permission
        if ($user->karyawan) {
            $divisi = strtoupper(trim($user->karyawan->divisi ?? ''));
            $pekerjaan = strtoupper(trim($user->karyawan->pekerjaan ?? ''));

            if (in_array('HRD', [$divisi, $pekerjaan]) && $user->can('hrd-dashboard-view')) {
                return redirect()->route('hrd.dashboard');
            }
        }

        // Check if user has any meaningful permissions (exclude basic auth permissions)
        $meaningfulPermissions = $user->permissions
            ->whereNotIn('name', ['login', 'logout']) // Exclude basic auth permissions
            ->count();

        // If user has no meaningful permissions, show special dashboard
        if ($meaningfulPermissions == 0) {
            return view('dashboard_no_permissions');
        }

        // Only check dashboard permission if user has meaningful permissions
        if (! $user->can('dashboard')) {
            return view('welcome');
        }

        // Parameter Tanggal Filter
        $filterDate = request('tanggal_dashboard', Carbon::today()->format('Y-m-d'));
        $hariIni = Carbon::parse($filterDate)->startOfDay();

        // Data prospek berdasarkan kombinasi tujuan dan ukuran kontainer
        $prospekData = [
            'Jakarta' => [
                '20ft' => $this->getProspekByTujuanUkuran('Jakarta', '20'),
                '40ft' => $this->getProspekByTujuanUkuran('Jakarta', '40'),
                'Cargo' => $this->getProspekByTujuanTipe('Jakarta', 'CARGO'),
            ],
            'Batam' => [
                '20ft' => $this->getProspekByTujuanUkuran('Batam', '20'),
                '40ft' => $this->getProspekByTujuanUkuran('Batam', '40'),
                'Cargo' => $this->getProspekByTujuanTipe('Batam', 'CARGO'),
            ],
            'Pinang' => [
                '20ft' => $this->getProspekByTujuanUkuran('Pinang', '20'),
                '40ft' => $this->getProspekByTujuanUkuran('Pinang', '40'),
                'Cargo' => $this->getProspekByTujuanTipe('Pinang', 'CARGO'),
            ],
        ];

        // Data Asset Asuransi
        $oneMonthLater = $hariIni->copy()->addMonth();

        // Asset yang asuransinya sudah lewat (expired)
        $assetsExpired = Mobil::whereNotNull('tanggal_jatuh_tempo_asuransi')
            ->whereDate('tanggal_jatuh_tempo_asuransi', '<', $hariIni)
            ->orderBy('tanggal_jatuh_tempo_asuransi', 'asc')
            ->get();

        // Asset yang asuransinya akan jatuh tempo dalam 1 bulan
        $assetsExpiringSoon = Mobil::whereNotNull('tanggal_jatuh_tempo_asuransi')
            ->whereDate('tanggal_jatuh_tempo_asuransi', '>=', $hariIni)
            ->whereDate('tanggal_jatuh_tempo_asuransi', '<=', $oneMonthLater)
            ->orderBy('tanggal_jatuh_tempo_asuransi', 'asc')
            ->get();

        // Ambil daftar nama supir Non-AYP (Customer + Vendor)
        $supirNonAypNames = DB::table('surat_jalans')
            ->leftJoin('tagihan_supir_vendors', 'surat_jalans.id', '=', 'tagihan_supir_vendors.surat_jalan_id')
            ->where(function ($q) {
                $q->where('surat_jalans.is_supir_customer', true)
                    ->orWhereNotNull('tagihan_supir_vendors.id');
            })
            ->whereNotIn('surat_jalans.status', ['cancelled', 'draft'])
            ->whereNotNull('surat_jalans.supir')
            ->where('surat_jalans.supir', '!=', '')
            ->whereDate('surat_jalans.tanggal_surat_jalan', '<=', $hariIni)
            ->distinct()
            ->pluck('surat_jalans.supir')
            ->toArray();

        // Surat jalan yang belum selesai approval tanda terima pelabuhan (hanya yang sudah bayar uang jalan)
        $perPage = request('per_page', 10);
        $suratJalanBelumTandaTerima = \App\Models\SuratJalan::with(['pengirimRelation', 'tujuanPengirimanRelation', 'uangJalan'])
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->where('status_pembayaran_uang_jalan', 'dibayar')
            ->whereDate('tanggal_surat_jalan', '<=', $hariIni)
            ->whereDoesntHave('tandaTerima', function ($q) use ($hariIni) {
                $q->where('approval_pelabuhan_status', 'approved')
                    ->whereDate('created_at', '<=', $hariIni);
            })
            ->when(request('supir'), function ($q) use ($supirNonAypNames) {
                if (request('supir') === 'NON_AYP') {
                    return $q->whereIn('supir', $supirNonAypNames);
                }

                return $q->where('supir', request('supir'));
            })
            ->orderBy('tanggal_surat_jalan', 'desc')
            ->get();

        $driverService = app(\App\Services\DashboardDriverService::class);
        $bongkarans = $driverService->bongkaran($hariIni);
        $pendingBongkarans = $bongkarans->filter(fn ($sj) => ! $driverService->completed($sj, $hariIni));
        $selectedBongkarans = $pendingBongkarans->filter(function ($sj) use ($supirNonAypNames) {
            return ! request('supir') || (request('supir') === 'NON_AYP'
                ? in_array($sj->supir, $supirNonAypNames) : $sj->supir === request('supir'));
        });
        $allPending = $suratJalanBelumTandaTerima->toBase()->concat($selectedBongkarans)
            ->sortByDesc('tanggal_surat_jalan')->values();
        $perPage = max(1, min(100, (int) $perPage));
        $page = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $suratJalanBelumTandaTerima = new \Illuminate\Pagination\LengthAwarePaginator(
            $allPending->forPage($page, $perPage)->values(), $allPending->count(), $perPage, $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        $lastBongkaran = \App\Models\SuratJalanBongkaran::whereNotIn('status', ['cancelled', 'draft'])
            ->whereDate('tanggal_surat_jalan', '<=', $hariIni)
            ->select('supir', DB::raw('MAX(tanggal_surat_jalan) as last_date'))->groupBy('supir')->get()->keyBy('supir');

        // Rekap jumlah surat jalan per supir yang belum selesai approval pelabuhan
        $pendingTandaTerima = \App\Models\SuratJalan::leftJoin('uang_jalans', 'surat_jalans.id', '=', 'uang_jalans.surat_jalan_id')
            ->whereNotIn('surat_jalans.status', ['cancelled', 'draft'])
            ->where('surat_jalans.status_pembayaran_uang_jalan', 'dibayar')
            ->whereDate('surat_jalans.tanggal_surat_jalan', '<=', $hariIni)
            ->whereDoesntHave('tandaTerima', function ($q) use ($hariIni) {
                $q->where('approval_pelabuhan_status', 'approved')
                    ->whereDate('created_at', '<=', $hariIni);
            })
            ->select('surat_jalans.supir', DB::raw('count(surat_jalans.id) as total'), DB::raw('MIN(uang_jalans.tanggal_uang_jalan) as oldest_uang_jalan'))
            ->groupBy('surat_jalans.supir')
            ->get();

        $bongkaranCounts = $pendingBongkarans->groupBy('supir')->map(fn ($rows, $supir) => (object) [
            'supir' => $supir, 'total' => $rows->count(),
            'oldest_uang_jalan' => $rows->min(fn ($sj) => $sj->uangJalan?->tanggal_uang_jalan?->toDateString()),
        ]);
        $pendingTandaTerima = $pendingTandaTerima->toBase()->concat($bongkaranCounts)->groupBy('supir')
            ->map(fn ($rows, $supir) => (object) [
                'supir' => $supir, 'total' => $rows->sum('total'),
                'oldest_uang_jalan' => $rows->pluck('oldest_uang_jalan')->filter()->min(),
            ])->values();

        // Ambil semua supir Jakarta untuk melihat siapa yang tidak kerja
        $supirJakarta = DB::table('karyawans')
            ->where('karyawans.divisi', 'LIKE', '%SUPIR%')
            ->whereIn('karyawans.pekerjaan', ['SUPIR TRUCK', 'SUPIR TRAILER'])
            ->where('karyawans.cabang', 'LIKE', '%JAKARTA%')
            ->where('karyawans.status', 'active')
            ->whereNull('karyawans.tanggal_berhenti')
            ->where('karyawans.nama_panggilan', '!=', 'IBP')
            ->leftJoin('surat_jalans', function ($join) use ($hariIni) {
                $join->on('karyawans.nama_panggilan', '=', 'surat_jalans.supir')
                    ->whereNotIn('surat_jalans.status', ['cancelled', 'draft'])
                    ->whereDate('surat_jalans.tanggal_surat_jalan', '<=', $hariIni);
            })
            ->select(
                'karyawans.nama_panggilan',
                'karyawans.nama_lengkap',
                DB::raw('MAX(surat_jalans.tanggal_surat_jalan) as terakhir_surat_jalan')
            )
            ->groupBy('karyawans.id', 'karyawans.nama_panggilan', 'karyawans.nama_lengkap')
            ->get()
            ->keyBy('nama_panggilan');

        foreach ($supirJakarta as $nama => $data) {
            $bDate = $lastBongkaran->get($nama)?->last_date;
            if ($bDate && (! $data->terakhir_surat_jalan || $bDate > $data->terakhir_surat_jalan)) {
                $data->terakhir_surat_jalan = $bDate;
            }
        }
        $mutasiAllDrivers = $driverService->mutasi($hariIni);

        $rekapSupirBelumTandaTerima = collect();

        $getMutasi = function ($nama) use ($mutasiAllDrivers) {
            $m = $mutasiAllDrivers->get($nama);
            $debitSeb = $m ? $m->debit_sebelumnya : 0;
            $kreditSeb = $m ? $m->kredit_sebelumnya : 0;
            $totalDebit = $m ? $m->total_debit : 0;
            $totalKredit = $m ? $m->total_kredit : 0;

            $saldoAkhir = $totalDebit - $totalKredit;
            $saldoAwal = $debitSeb - $kreditSeb;

            // Jika saldo akhir lunas (0), reset semua tampilan menjadi 0
            if ($saldoAkhir <= 0) {
                $saldoAwal = 0;
                $totalDebit = 0;
                $totalKredit = 0;
                $saldoAkhir = 0;
            }

            return (object) [
                'saldo_awal' => $saldoAwal,
                'debit' => $totalDebit,
                'kredit' => $totalKredit,
                'saldo_akhir' => $saldoAkhir,
            ];
        };

        // 1. Masukkan semua supir Jakarta
        foreach ($supirJakarta as $nama => $data) {
            // Jangan masukkan jika dia termasuk supir Non-AYP
            if (in_array($nama, $supirNonAypNames)) {
                continue;
            }

            $pending = $pendingTandaTerima->firstWhere('supir', $nama);
            $rekapSupirBelumTandaTerima->push((object) [
                'supir' => $nama,
                'nama_lengkap' => $data->nama_lengkap,
                'total' => $pending ? $pending->total : 0,
                'oldest_uang_jalan' => $pending ? $pending->oldest_uang_jalan : null,
                'terakhir_surat_jalan' => $data->terakhir_surat_jalan,
                'is_jakarta' => true,
                'mutasi' => $getMutasi($nama),
            ]);
        }

        // 2. Masukkan supir lain (non-Jakarta) yang punya pending tanda terima
        $totalPendingNonAyp = 0;
        $oldestUjNonAyp = null;

        foreach ($pendingTandaTerima as $pending) {
            if (in_array($pending->supir, $supirNonAypNames)) {
                $totalPendingNonAyp += $pending->total;
                if (! $oldestUjNonAyp || $pending->oldest_uang_jalan < $oldestUjNonAyp) {
                    $oldestUjNonAyp = $pending->oldest_uang_jalan;
                }

                continue;
            }

            if (! isset($supirJakarta[$pending->supir])) {
                $lastSj = \App\Models\SuratJalan::where('supir', $pending->supir)
                    ->whereNotIn('status', ['cancelled', 'draft'])
                    ->whereDate('tanggal_surat_jalan', '<=', $hariIni)
                    ->max('tanggal_surat_jalan');

                $rekapSupirBelumTandaTerima->push((object) [
                    'supir' => $pending->supir,
                    'nama_lengkap' => $pending->supir,
                    'total' => $pending->total,
                    'oldest_uang_jalan' => $pending->oldest_uang_jalan,
                    'terakhir_surat_jalan' => max($lastSj ?? '', $lastBongkaran->get($pending->supir)?->last_date ?? '') ?: null,
                    'is_jakarta' => false,
                    'is_customer' => false,
                    'is_vendor' => false,
                    'mutasi' => $getMutasi($pending->supir),
                ]);
            }
        }

        // 3. Masukkan grup Supir Non-AYP (Customer & Vendor) sebagai satu card
        if (! empty($supirNonAypNames)) {
            $terakhirSjNonAyp = \App\Models\SuratJalan::whereIn('supir', $supirNonAypNames)
                ->whereNotIn('status', ['cancelled', 'draft'])
                ->whereDate('tanggal_surat_jalan', '<=', $hariIni)
                ->max('tanggal_surat_jalan');

            $debitSebNonAyp = 0;
            $kreditSebNonAyp = 0;
            $totalDebitNonAyp = 0;
            $totalKreditNonAyp = 0;

            foreach ($supirNonAypNames as $nama) {
                $m = $mutasiAllDrivers->get($nama);
                $debitSebNonAyp += $m ? $m->debit_sebelumnya : 0;
                $kreditSebNonAyp += $m ? $m->kredit_sebelumnya : 0;
                $totalDebitNonAyp += $m ? $m->total_debit : 0;
                $totalKreditNonAyp += $m ? $m->total_kredit : 0;
            }

            $saldoAkhirNonAyp = $totalDebitNonAyp - $totalKreditNonAyp;
            $saldoAwalNonAyp = $debitSebNonAyp - $kreditSebNonAyp;

            if ($saldoAkhirNonAyp <= 0) {
                $saldoAwalNonAyp = 0;
                $totalDebitNonAyp = 0;
                $totalKreditNonAyp = 0;
                $saldoAkhirNonAyp = 0;
            }

            $rekapSupirBelumTandaTerima->push((object) [
                'supir' => 'NON_AYP', // Used for filtering
                'nama_lengkap' => 'SUPIR NON-AYP',
                'total' => $totalPendingNonAyp,
                'oldest_uang_jalan' => $oldestUjNonAyp,
                'terakhir_surat_jalan' => max($terakhirSjNonAyp ?? '', $lastBongkaran->whereIn('supir', $supirNonAypNames)->max('last_date') ?? '') ?: null,
                'is_jakarta' => false,
                'is_customer' => false,
                'is_vendor' => false,
                'is_non_ayp_group' => true,
                'mutasi' => (object) [
                    'saldo_awal' => $saldoAwalNonAyp,
                    'debit' => $totalDebitNonAyp,
                    'kredit' => $totalKreditNonAyp,
                    'saldo_akhir' => $saldoAkhirNonAyp,
                ],
            ]);
        }

        // Sorting: Yang punya pending SJ paling banyak di atas, lalu yang paling lama nganggur
        $rekapSupirBelumTandaTerima = $rekapSupirBelumTandaTerima->sortByDesc(function ($item) use ($hariIni) {
            // Prioritas 1: Jumlah pending (desc)
            // Prioritas 2: Jika 0, maka urutkan berdasarkan paling lama tidak SJ
            $score = $item->total * 100000;
            if ($item->total == 0) {
                if (! $item->terakhir_surat_jalan) {
                    $score = 99999; // Belum pernah dapat SJ, taruh di atas yang nol
                } else {
                    $days = \Carbon\Carbon::parse($item->terakhir_surat_jalan)->startOfDay()->diffInDays($hariIni);
                    $score = $days; // Semakin lama tidak SJ, semakin atas
                }
            }

            return $score;
        })->values();

        // Mutasi Uang Jalan per supir (jika supir dipilih)
        $mutasiUangJalan = null;
        if (request('supir')) {
            $selectedSupir = request('supir');
            $selectedData = $rekapSupirBelumTandaTerima->firstWhere('supir', $selectedSupir);

            if ($selectedData) {
                $mutasiUangJalan = (object) [
                    'supir' => $selectedData->supir,
                    'total_debit' => $selectedData->mutasi->debit,
                    'total_kredit' => $selectedData->mutasi->kredit,
                    'saldo_awal' => $selectedData->mutasi->saldo_awal,
                    'saldo_akhir' => $selectedData->mutasi->saldo_akhir,
                ];
            } else {
                $mutasiUangJalan = (object) [
                    'supir' => $selectedSupir,
                    'total_debit' => 0,
                    'total_kredit' => 0,
                    'saldo_awal' => 0,
                    'saldo_akhir' => 0,
                ];
            }
        }

        // Mengirim semua data ke view 'dashboard'
        return view('dashboard', compact('prospekData', 'assetsExpired', 'assetsExpiringSoon', 'suratJalanBelumTandaTerima', 'rekapSupirBelumTandaTerima', 'filterDate', 'mutasiUangJalan'));
    }

    /**
     * Menghitung jumlah prospek berdasarkan tujuan dan ukuran kontainer
     */
    private function getProspekByTujuanUkuran($tujuan, $ukuran)
    {
        return Prospek::where('tujuan_pengiriman', 'like', "%{$tujuan}%")
            ->where('ukuran', $ukuran)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhere('status', 'aktif');
            })
            ->count();
    }

    /**
     * Menghitung jumlah prospek berdasarkan tujuan dan tipe (untuk cargo)
     */
    private function getProspekByTujuanTipe($tujuan, $tipe)
    {
        return Prospek::where('tujuan_pengiriman', 'like', "%{$tujuan}%")
            ->where('tipe', $tipe)
            ->where(function ($query) {
                $query->whereNull('status')
                    ->orWhere('status', '')
                    ->orWhere('status', 'aktif');
            })
            ->count();
    }
}
