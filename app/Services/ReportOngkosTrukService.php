<?php

namespace App\Services;

use App\Models\InvoiceAktivitasLain;
use App\Models\PembayaranAktivitasLain;
use App\Models\SuratJalan;
use App\Models\SuratJalanBongkaran;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ReportOngkosTrukService
{
    public function rows(CarbonInterface $startDate, CarbonInterface $endDate, ?array $noPlat = null, ?string $statusPranota = null): Collection
    {
        $querySj = SuratJalan::whereHas('tandaTerima', function ($tt) use ($startDate, $endDate) {
            $tt->whereBetween('tanggal', [$startDate, $endDate]);
        });

        $querySjb = SuratJalanBongkaran::whereHas('tandaTerima', function ($tt) use ($startDate, $endDate) {
            $tt->whereBetween('tanggal_tanda_terima', [$startDate, $endDate]);
        });

        if ($noPlat && count($noPlat) > 0) {
            $querySj->whereIn('no_plat', $noPlat);
            $querySjb->whereIn('no_plat', $noPlat);
        }

        if ($statusPranota !== null && $statusPranota !== '') {
            if ($statusPranota === 'sudah') {
                $querySj->whereIn('id', function ($q) {
                    $q->select('surat_jalan_id')->from('pranota_ongkos_truk_items')->whereNotNull('surat_jalan_id');
                });
                $querySjb->whereIn('id', function ($q) {
                    $q->select('surat_jalan_bongkaran_id')->from('pranota_ongkos_truk_items')->whereNotNull('surat_jalan_bongkaran_id');
                });
            } elseif ($statusPranota === 'belum') {
                $querySj->whereNotIn('id', function ($q) {
                    $q->select('surat_jalan_id')->from('pranota_ongkos_truk_items')->whereNotNull('surat_jalan_id');
                });
                $querySjb->whereNotIn('id', function ($q) {
                    $q->select('surat_jalan_bongkaran_id')->from('pranota_ongkos_truk_items')->whereNotNull('surat_jalan_bongkaran_id');
                });
            }
        }

        $pranotaSjIds = \App\Models\PranotaOngkosTrukItem::whereNotNull('surat_jalan_id')->pluck('surat_jalan_id')->toArray();
        $pranotaSjbIds = \App\Models\PranotaOngkosTrukItem::whereNotNull('surat_jalan_bongkaran_id')->pluck('surat_jalan_bongkaran_id')->toArray();

        $suratJalans = $querySj->with(['tandaTerima', 'order', 'tujuanPengambilanRelation', 'uangJalan'])->get();
        $suratJalanBongkarans = $querySjb->with(['tandaTerima', 'tujuanPengambilanRelation', 'uangJalan'])->get();

        // Fetch all adjustments in bulk to avoid N+1
        $sjIds = $suratJalans->pluck('id');
        $sjbIds = $suratJalanBongkarans->pluck('id');
        $allNoSjs = $suratJalans->pluck('no_surat_jalan')->merge($suratJalanBongkarans->pluck('nomor_surat_jalan'))->unique();

        $adjInvoices = InvoiceAktivitasLain::with(['pembayarans', 'suratJalan'])->whereIn('surat_jalan_id', $sjIds->merge($sjbIds))
            ->where(function ($q) {
                $q->where('jenis_aktivitas', 'like', '%Adjusment%')
                    ->orWhere('jenis_aktivitas', 'like', '%Adjustment%');
            })->where('tipe_penyesuaian', 'not like', '%krani%')->get()->groupBy('surat_jalan_id');

        $adjPembayarans = PembayaranAktivitasLain::whereIn('no_surat_jalan', $allNoSjs)
            ->where('tipe_penyesuaian', 'not like', '%krani%')
            ->get();

        // Fetch direct payments that link to invoices via invoice_ids (globally, because payment might lack no_surat_jalan)
        $directPayments = PembayaranAktivitasLain::whereNotNull('invoice_ids')->get();
        // Pre-build invoice to direct payment mapping
        $dpByInvoiceId = [];
        foreach ($directPayments as $dp) {
            // Handle comma-separated string (e.g. "1,2,3")
            $ids = explode(',', $dp->invoice_ids);
            foreach ($ids as $id) {
                $trimmedId = trim($id);
                if ($trimmedId) {
                    $dpByInvoiceId[$trimmedId][] = $dp;
                }
            }

            // Also handle JSON format just in case
            try {
                $jsonIds = json_decode($dp->invoice_ids, true);
                if (is_array($jsonIds)) {
                    foreach ($jsonIds as $id) {
                        $dpByInvoiceId[$id][] = $dp;
                    }
                }
            } catch (\Exception $e) {
            }
        }

        $adjPembayaransGrouped = $adjPembayarans->filter(function ($dp) {
            $type = strtolower($dp->jenis_aktivitas ?? '');

            return str_contains($type, 'adjusment') || str_contains($type, 'adjustment');
        })->groupBy('no_surat_jalan');

        $data = collect();

        foreach ($suratJalans as $sj) {
            $ongkosTruk = $this->calculateOngkosTruk($sj);
            $totalUangJalan = $sj->uangJalan ? $sj->uangJalan->jumlah_total : 0;

            // Collect adjustments for this SJ
            $sjAdjs = collect();
            if (isset($adjInvoices[$sj->id])) {
                $filteredInvoices = $adjInvoices[$sj->id]->filter(function ($adj) use ($sj) {
                    return ! $adj->suratJalan || $adj->suratJalan->no_surat_jalan === $sj->no_surat_jalan;
                });
                $sjAdjs = $sjAdjs->merge($filteredInvoices);
            }
            if (isset($adjPembayaransGrouped[$sj->no_surat_jalan])) {
                $sjAdjs = $sjAdjs->merge($adjPembayaransGrouped[$sj->no_surat_jalan]);
            }

            // Calculate total addition applied to Uang Jalan in DB
            // Only 'penambahan' invoices of specific type increment the DB
            $appliedAdjNominal = 0;
            foreach ($sjAdjs as $adj) {
                $isInvoice = ($adj instanceof \App\Models\InvoiceAktivitasLain);
                $isAddition = (strtolower($adj->jenis_penyesuaian ?? '') === 'penambahan');
                $isUjType = ($adj->jenis_aktivitas === 'Pembayaran Adjustment Uang Jalan');

                if ($isInvoice && $isAddition && $isUjType) {
                    $nominal = (float) ($adj->grand_total ?: ($adj->total ?: 0));
                    $appliedAdjNominal += $nominal;
                }
            }

            $tanggal = ($sj->tandaTerima && $sj->tandaTerima->tanggal) ? $sj->tandaTerima->tanggal : $sj->tanggal_surat_jalan;

            $mainNomorBukti = '-';
            if ($sj->uangJalan && count($sj->uangJalan->pranotaUangJalan) > 0) {
                $buktis = collect();
                foreach ($sj->uangJalan->pranotaUangJalan as $pranota) {
                    if ($pranota->pembayaranPranotaUangJalans) {
                        $buktis = $buktis->merge($pranota->pembayaranPranotaUangJalans->pluck('nomor_accurate'));
                    }
                }
                $mainNomorBukti = $buktis->filter()->unique()->implode(', ') ?: '-';
            }

            // Main Row (Base Amount - Before Adjustment)
            $data->push([
                'tanggal' => $tanggal,
                'no_surat_jalan' => $sj->no_surat_jalan,
                'no_plat' => $sj->no_plat,
                'supir' => $sj->supir ?: ($sj->supir2 ?: '-'),
                'keterangan' => ($sj->pengirim ?? '-').' ke '.($sj->tujuan_pengiriman ?? '-'),
                'kegiatan_str' => 'Uang Jalan Muat',
                'muatan_str' => $sj->jenis_barang ?? '-',
                'pt_str' => $sj->pengirim ?? $sj->tujuan_pengiriman ?? '-',
                'keterangan_lengkap' => 'kegiatan muat barang '.($sj->jenis_barang ?? '').' ke '.($sj->tujuan_pengambilan ?? '').' '.($sj->pengirim ?? $sj->tujuan_pengiriman ?? ''),
                'tujuan' => $sj->tujuan_pengambilan ?? '-',
                'rit' => $sj->rit,
                'ongkos_truck' => $ongkosTruk,
                'uang_jalan' => $totalUangJalan - $appliedAdjNominal,
                'nomor_bukti' => $mainNomorBukti,
                'type' => 'regular',
                'has_tanda_terima' => $sj->tandaTerima ? true : false,
                'id' => $sj->id,
                'model_type' => 'SuratJalan',
                'is_pranota' => in_array($sj->id, $pranotaSjIds),
            ]);

            // Adjustment Rows
            foreach ($sjAdjs as $adj) {
                $nominal = (float) ($adj->grand_total ?: ($adj->total ?: (isset($adj->jumlah) ? $adj->jumlah : 0)));

                $adjDate = $adj->tanggal_invoice ?? ($adj->tanggal ?? $tanggal);
                $adjNomorAccurate = '';
                if ($adj->nomor_accurate) {
                    $adjNomorAccurate = $adj->nomor_accurate;
                }

                if ($adj instanceof \App\Models\InvoiceAktivitasLain) {
                    $accNums = collect();
                    if ($adj->nomor_accurate) {
                        $accNums->push($adj->nomor_accurate);
                    }

                    // From many-to-many relationship
                    $accNums = $accNums->merge($adj->pembayarans->pluck('nomor_accurate'));

                    // From direct payments (invoice_ids link)
                    if (isset($dpByInvoiceId[$adj->id])) {
                        foreach ($dpByInvoiceId[$adj->id] as $dp) {
                            if ($dp->nomor_accurate) {
                                $accNums->push($dp->nomor_accurate);
                            }
                        }
                    }
                    $adjNomorAccurate = $accNums->filter()->unique()->implode(', ');
                }

                // Priority: Specific Payment > Parent Payment > Internal ID
                if ($adjNomorAccurate) {
                    $nomorBukti = $adjNomorAccurate;
                } elseif ($mainNomorBukti !== '-') {
                    $nomorBukti = $mainNomorBukti;
                } else {
                    $nomorBukti = $adj->nomor_invoice ?: ($adj->nomor ?: '-');
                }

                $data->push([
                    'tanggal' => $adjDate,
                    'no_surat_jalan' => $sj->no_surat_jalan,
                    'no_plat' => $sj->no_plat,
                    'supir' => $sj->supir ?: ($sj->supir2 ?: '-'),
                    'keterangan' => $adj->jenis_aktivitas,
                    'kegiatan_str' => $adj->jenis_aktivitas,
                    'muatan_str' => $sj->jenis_barang ?? '-',
                    'pt_str' => $sj->pengirim ?? $sj->tujuan_pengiriman ?? '-',
                    'tujuan' => '-',
                    'rit' => '-',
                    'ongkos_truck' => 0,
                    'uang_jalan' => $nominal,
                    'nomor_bukti' => $nomorBukti,
                    'type' => 'regular_adj',
                    'has_tanda_terima' => $sj->tandaTerima ? true : false,
                    'id' => $adj->id,
                    'model_type' => ($adj instanceof \App\Models\InvoiceAktivitasLain) ? 'InvoiceAktivitasLain' : 'PembayaranAktivitasLain',
                ]);
            }
        }

        foreach ($suratJalanBongkarans as $sjb) {
            $ongkosTruk = $this->calculateOngkosTruk($sjb);
            $totalUangJalan = $sjb->uangJalan ? $sjb->uangJalan->jumlah_total : 0;

            // Collect adjustments for this SJB
            $sjbAdjs = collect();
            if (isset($adjInvoices[$sjb->id])) {
                $filteredInvoices = $adjInvoices[$sjb->id]->filter(function ($adj) use ($sjb) {
                    if ($adj->suratJalan && $adj->suratJalan->no_surat_jalan !== $sjb->nomor_surat_jalan) {
                        return false;
                    }

                    return true;
                });
                $sjbAdjs = $sjbAdjs->merge($filteredInvoices);
            }
            if (isset($adjPembayaransGrouped[$sjb->nomor_surat_jalan])) {
                $sjbAdjs = $sjbAdjs->merge($adjPembayaransGrouped[$sjb->nomor_surat_jalan]);
            }

            $appliedAdjNominal = 0;
            foreach ($sjbAdjs as $adj) {
                $isInvoice = ($adj instanceof \App\Models\InvoiceAktivitasLain);
                $isAddition = (strtolower($adj->jenis_penyesuaian ?? '') === 'penambahan');
                $isUjType = ($adj->jenis_aktivitas === 'Pembayaran Adjustment Uang Jalan');

                if ($isInvoice && $isAddition && $isUjType) {
                    $nominal = (float) ($adj->grand_total ?: ($adj->total ?: 0));
                    $appliedAdjNominal += $nominal;
                }
            }

            $tanggal = ($sjb->tandaTerima && $sjb->tandaTerima->tanggal_tanda_terima) ? $sjb->tandaTerima->tanggal_tanda_terima : $sjb->tanggal_surat_jalan;

            $mainNomorBukti = '-';
            if ($sjb->uangJalan && count($sjb->uangJalan->pranotaUangJalan) > 0) {
                $buktis = collect();
                foreach ($sjb->uangJalan->pranotaUangJalan as $pranota) {
                    if ($pranota->pembayaranPranotaUangJalans) {
                        $buktis = $buktis->merge($pranota->pembayaranPranotaUangJalans->pluck('nomor_accurate'));
                    }
                }
                $mainNomorBukti = $buktis->filter()->unique()->implode(', ') ?: '-';
            }

            // Main Row
            $data->push([
                'tanggal' => $tanggal,
                'no_surat_jalan' => $sjb->nomor_surat_jalan,
                'no_plat' => $sjb->no_plat,
                'supir' => $sjb->supir ?: ($sjb->supir2 ?: '-'),
                'keterangan' => ($sjb->pengirim ?? '-').' ke '.($sjb->tujuan_pengiriman ?? '-'),
                'tujuan' => $sjb->tujuan_pengambilan ?? '-',
                'rit' => $sjb->rit,
                'ongkos_truck' => $ongkosTruk,
                'uang_jalan' => $totalUangJalan - $appliedAdjNominal,
                'nomor_bukti' => $mainNomorBukti,
                'type' => 'bongkaran',
                'has_tanda_terima' => $sjb->tandaTerima ? true : false,
                'id' => $sjb->id,
                'model_type' => 'SuratJalanBongkaran',
                'is_pranota' => in_array($sjb->id, $pranotaSjbIds),
            ]);

            // Adjustment Rows
            foreach ($sjbAdjs as $adj) {
                $nominal = (float) ($adj->grand_total ?: ($adj->total ?: (isset($adj->jumlah) ? $adj->jumlah : 0)));

                $adjDate = $adj->tanggal_invoice ?? ($adj->tanggal ?? $tanggal);
                $adjNomorAccurate = '';
                if ($adj->nomor_accurate) {
                    $adjNomorAccurate = $adj->nomor_accurate;
                }

                if ($adj instanceof \App\Models\InvoiceAktivitasLain) {
                    $accNums = collect();
                    if ($adj->nomor_accurate) {
                        $accNums->push($adj->nomor_accurate);
                    }

                    // From many-to-many relationship
                    $accNums = $accNums->merge($adj->pembayarans->pluck('nomor_accurate'));

                    // From direct payments (invoice_ids link)
                    if (isset($dpByInvoiceId[$adj->id])) {
                        foreach ($dpByInvoiceId[$adj->id] as $dp) {
                            if ($dp->nomor_accurate) {
                                $accNums->push($dp->nomor_accurate);
                            }
                        }
                    }
                    $adjNomorAccurate = $accNums->filter()->unique()->implode(', ');
                }

                // Priority: Specific Payment > Parent Payment > Internal ID
                if ($adjNomorAccurate) {
                    $nomorBukti = $adjNomorAccurate;
                } elseif ($mainNomorBukti !== '-') {
                    $nomorBukti = $mainNomorBukti;
                } else {
                    $nomorBukti = $adj->nomor_invoice ?: ($adj->nomor ?: '-');
                }

                $data->push([
                    'tanggal' => $adjDate,
                    'no_surat_jalan' => $sjb->nomor_surat_jalan,
                    'no_plat' => $sjb->no_plat,
                    'supir' => $sjb->supir ?: ($sjb->supir2 ?: '-'),
                    'keterangan' => $adj->jenis_aktivitas,
                    'tujuan' => '-',
                    'rit' => '-',
                    'ongkos_truck' => 0,
                    'uang_jalan' => $nominal,
                    'nomor_bukti' => $nomorBukti,
                    'type' => 'bongkaran_adj',
                    'has_tanda_terima' => $sjb->tandaTerima ? true : false,
                    'id' => $adj->id,
                    'model_type' => ($adj instanceof \App\Models\InvoiceAktivitasLain) ? 'InvoiceAktivitasLain' : 'PembayaranAktivitasLain',
                ]);
            }
        }

        $data = $data->sortBy('tanggal');

        return $data;
    }

    private function calculateOngkosTruk($item)
    {
        $ongkosTruk = 0;
        if ($item->tujuanPengambilanRelation) {
            $size = strtolower($item->size ?? '');
            if (str_contains($size, '40')) {
                $ongkosTruk = $item->tujuanPengambilanRelation->ongkos_truk_40ft ?? 0;
            } else {
                $ongkosTruk = $item->tujuanPengambilanRelation->ongkos_truk_20ft ?? 0;
            }
        }

        // Hardcoded override for specific destination
        if ($item->tujuan_pengambilan == 'PULO GADUNG ( BESI SCRAP )') {
            $ongkosTruk = 1050000;
        }

        return $ongkosTruk;
    }

}
