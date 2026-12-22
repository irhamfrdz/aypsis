    // PREPARE DATA FOR EDIT MODE
    @php
        $editKapalSections = [];
        $editAirSections = [];
        $editTkbmSections = [];
        $editOppOptSections = [];
        $editOperasionalSections = [];
        $editMeratusSections = [];
        $editTemasSections = [];
        $editTantoSections = [];

        // Group Buruh (Jakarta & Batam)
        if($biayaKapal->barangDetails->count() > 0 || $biayaKapal->tenagaKerjaDetails->count() > 0 || ($biayaKapal->buruhBatamDetails && $biayaKapal->buruhBatamDetails->count() > 0)) {
            
            // Collect all unique kapal/voyage combinations across Jakarta and Batam models
            $allCombinations = collect([]);
            
            if ($biayaKapal->barangDetails) {
                $allCombinations = $allCombinations->merge($biayaKapal->barangDetails->map(function($i) { return $i->kapal . '|||' . $i->voyage; }));
            }
            if ($biayaKapal->tenagaKerjaDetails) {
                $allCombinations = $allCombinations->merge($biayaKapal->tenagaKerjaDetails->map(function($i) { return $i->kapal . '|||' . $i->voyage; }));
            }
            if ($biayaKapal->buruhBatamDetails) {
                $allCombinations = $allCombinations->merge($biayaKapal->buruhBatamDetails->map(function($i) { return $i->kapal . '|||' . $i->voyage; }));
            }
            
            $allCombinations = $allCombinations->unique();

            foreach($allCombinations as $key) {
                $parts = explode('|||', $key);
                if(count($parts) == 2) {
                    $kapal = $parts[0];
                    $voyage = $parts[1];
                    
                    $barangItems = $biayaKapal->barangDetails ? $biayaKapal->barangDetails->where('kapal', $kapal)->where('voyage', $voyage) : collect([]);
                    $tenagaKerjaItems = $biayaKapal->tenagaKerjaDetails ? $biayaKapal->tenagaKerjaDetails->where('kapal', $kapal)->where('voyage', $voyage) : collect([]);
                    $batamItem = $biayaKapal->buruhBatamDetails ? $biayaKapal->buruhBatamDetails->where('kapal', $kapal)->where('voyage', $voyage)->first() : null;
                    
                    $isBatam = $batamItem ? true : false;
                    
                    $sectionData = [
                        'kapal' => $kapal,
                        'voyage' => $voyage,
                        'is_batam' => $isBatam,
                        'tanggal_bayar' => optional($biayaKapal->tanggalBayarDetails->first(function ($item) use ($kapal, $voyage) {
                            return $item->kapal === $kapal && $item->voyage === $voyage;
                        }))->tanggal_bayar?->format('Y-m-d'),
                        'adjustment' => $batamItem ? $batamItem->adjustment : ($barangItems->first()->adjustment ?? 0),
                        'notes_adjustment' => $batamItem ? $batamItem->notes_adjustment : ($barangItems->first()->notes_adjustment ?? ''),
                        'total_nominal' => $batamItem ? $batamItem->total_nominal : 0,
                        'nominal' => $batamItem ? $batamItem->nominal : 0,
                        'nomor_bukti' => $batamItem ? $batamItem->nomor_bukti : '',
                        'nama_vendor' => $batamItem ? '' : ($biayaKapal->nama_vendor ?? ''),
                        'penerima' => $batamItem ? $batamItem->penerima : ($biayaKapal->penerima ?? ''),
                        'master_customer_buruh_id' => $batamItem ? $batamItem->master_customer_buruh_id : '',
                        'bank_id' => $batamItem ? $batamItem->bank_id : ($biayaKapal->bank_id ?? ''),
                        'nomor_rekening' => $batamItem ? $batamItem->nomor_rekening : ($biayaKapal->nomor_rekening ?? ''),
                        'pph_percent' => $batamItem ? $batamItem->pph_percent : 0,
                        'pph_amount' => $batamItem ? $batamItem->pph_amount : 0,
                        'barang' => $barangItems->whereNotNull('pricelist_buruh_id')->map(function($i){ return ['barang_id' => $i->pricelist_buruh_id, 'jumlah' => (float)$i->jumlah]; })->values(),
                        'tenaga_kerja' => $tenagaKerjaItems->map(function($i){ return ['buruh_id' => $i->buruh_id, 'nominal' => $i->nominal]; })->values(),
                        'kontainer' => []
                    ];
                    
                    if ($batamItem && $batamItem->kontainer_ids) {
                        $kontainerIds = is_string($batamItem->kontainer_ids) ? json_decode($batamItem->kontainer_ids, true) : $batamItem->kontainer_ids;
                        if (is_array($kontainerIds)) {
                            foreach ($kontainerIds as $k) {
                                $sectionData['kontainer'][] = [
                                    'bl_id' => $k['bl_id'] ?? '',
                                    'nomor_kontainer' => $k['nomor_kontainer'] ?? '',
                                    'size' => $k['size'] ?? '',
                                    'nominal' => $k['nominal'] ?? 0
                                ];
                            }
                        }
                    }
                    
                    $editKapalSections[] = $sectionData;
                }
            }
        }

        if ($biayaKapal->jenis_biaya === 'KB054') {
            foreach ($biayaKapal->buruhBongkarDetails as $item) {
                $editKapalSections[] = [
                    'kapal' => $item->kapal,
                    'voyage' => $item->voyage,
                    'is_batam' => true,
                    'kontainer' => $item->kontainer_ids ?? [],
                    'nominal' => $item->nominal,
                    'adjustment' => $item->adjustment,
                    'notes_adjustment' => $item->notes_adjustment,
                    'total_nominal' => $item->total_nominal,
                    'nomor_bukti' => $item->nomor_bukti,
                    'penerima' => $item->penerima,
                    'master_customer_buruh_id' => $item->master_customer_buruh_id,
                    'bank_id' => $item->bank_id,
                    'nomor_rekening' => $item->nomor_rekening,
                    'pph_percent' => $item->pph_percent,
                    'pph_amount' => $item->pph_amount,
                    'penerima_bukti_potong_pph_id' => $item->penerima_bukti_potong_pph_id,
                    'npwp' => $item->npwp,
                ];
            }
        }

        // Map Air
        if($biayaKapal->airDetails->count() > 0) {
            $groupedAir = $biayaKapal->airDetails->groupBy(function($item) {
                $tgl = $item->tanggal_invoice_vendor ? \Carbon\Carbon::parse($item->tanggal_invoice_vendor)->format('Y-m-d') : '';
                return $item->kapal . '|||' . $item->voyage . '|||' . $item->vendor . '|||' . ($item->lokasi ?? '') . '|||' . ($item->jasa_air ?? 0) . '|||' . ($item->penerima ?? '') . '|||' . ($item->nomor_rekening ?? '') . '|||' . ($item->nomor_referensi ?? '') . '|||' . $tgl . '|||' . ($item->bank_id ?? '');
            });
            foreach($groupedAir as $key => $items) {
                 $parts = explode('|||', $key);
                 if(count($parts) >= 9) {
                     $firstItem = $items->first();
                     $editAirSections[] = [
                         'kapal' => $parts[0],
                         'voyage' => $parts[1],
                         'vendor' => $parts[2],
                         'lokasi' => $parts[3],
                         'penerima' => $parts[5],
                         'nomor_rekening' => $parts[6],
                         'nomor_referensi' => $parts[7],
                         'tanggal_invoice_vendor' => $parts[8],
                         'bank_id' => $firstItem->bank_id,
                         'pph_active' => ($items->sum('sub_total') > 0 && $items->sum('pph') == 0) ? false : true,
                         'types' => $items->map(function($i){
                             return [
                                 'type_id' => $i->type_id,
                                 'type_keterangan' => $i->type_keterangan,
                                 'is_lumpsum' => $i->is_lumpsum,
                                 'kuantitas' => $i->kuantitas,
                                 'harga' => $i->harga
                             ];
                         })->toArray()
                     ];
                 }
            }
        }

        // Group TKBM
        if(old('tkbm_sections')) {
            foreach(old('tkbm_sections') as $sectionIndex => $section) {
                $editTkbmSections[] = [
                    'kapal' => $section['kapal'] ?? '',
                    'voyage' => $section['voyage'] ?? '',
                    'no_referensi' => $section['no_referensi'] ?? '',
                    'tanggal_invoice_vendor' => $section['tanggal_invoice_vendor'] ?? '',
                    'adjustment' => $section['adjustment'] ?? 0,
                    'total_nominal' => $section['total_nominal'] ?? 0,
                    'pph' => $section['pph'] ?? 0,
                    'grand_total' => $section['grand_total'] ?? 0,
                    'barang' => collect($section['barang'] ?? [])->map(function($i){ 
                        return ['barang_id' => $i['barang_id'] ?? null, 'jumlah' => (float)($i['jumlah'] ?? 0)]; 
                    })->values()
                ];
            }
        } else if($biayaKapal->tkbmDetails->count() > 0) {
            $grouped = $biayaKapal->tkbmDetails->groupBy(function($item) {
                $tgl = $item->tanggal_invoice_vendor ? \Carbon\Carbon::parse($item->tanggal_invoice_vendor)->format('Y-m-d') : '';
                return $item->kapal . '|||' . $item->voyage . '|||' . ($item->no_referensi ?? '') . '|||' . $tgl;
            });
            foreach($grouped as $key => $items) {
                 $parts = explode('|||', $key); 
                 if(count($parts) >= 2) {
                     $firstItem = $items->first();
                     $editTkbmSections[] = [
                         'kapal' => $parts[0],
                         'voyage' => $parts[1],
                         'no_referensi' => $parts[2] ?? '',
                         'tanggal_invoice_vendor' => $parts[3] ?? '',
                         'adjustment' => $firstItem->adjustment ?? 0,
                         'total_nominal' => $firstItem->total_nominal ?? 0,
                         'pph' => $firstItem->pph ?? 0,
                         'grand_total' => $firstItem->grand_total ?? 0,
                         'barang' => $items->map(function($i){ return ['barang_id' => $i->pricelist_tkbm_id, 'jumlah' => (float)$i->jumlah]; })->values()
                     ];
                 }
            }
        }
        
        // Group OPP/OPT
        if(old('opp_opt_sections')) {
            foreach(old('opp_opt_sections') as $sectionIndex => $section) {
                $editOppOptSections[] = [
                    'kapal' => $section['kapal'] ?? '',
                    'voyage' => $section['voyage'] ?? '',
                    'total_nominal' => $section['total_nominal'] ?? 0,
                    'dp' => $section['dp'] ?? 0,
                    'sisa_pembayaran' => $section['sisa_pembayaran'] ?? 0,
                    'barang' => collect($section['barang'] ?? [])->map(function($i) use ($section) { 
                        return [
                            'klasifikasi_biaya_id' => $i['klasifikasi_biaya_id'] ?? null,
                            'klasifikasi' => $section['klasifikasi'] ?? null,
                            'manifest_id' => $i['manifest_id'] ?? null,
                            'jenis_ukuran' => $i['jenis_ukuran'] ?? null,
                            'jumlah' => (float)($i['jumlah'] ?? 0),
                            'tarif' => (float)($i['tarif'] ?? 0), 
                            'vendor' => $i['vendor'] ?? '', 
                            'catatan' => $i['catatan'] ?? ''
                        ]; 
                    })->values()
                ];
            }
        } else if(isset($biayaKapal->oppOptDetails) && $biayaKapal->oppOptDetails->count() > 0) {
            $grouped = $biayaKapal->oppOptDetails->groupBy(function($item) {
                return $item->kapal . '|||' . $item->voyage;
            });
            foreach($grouped as $key => $items) {
                 $parts = explode('|||', $key); 
                 if(count($parts) >= 2) {
                     $firstItem = $items->first();
                     $editOppOptSections[] = [
                         'kapal' => $parts[0],
                         'voyage' => $parts[1],
                         'total_nominal' => $firstItem->total_nominal ?? 0,
                         'dp' => $firstItem->dp ?? 0,
                         'sisa_pembayaran' => $firstItem->sisa_pembayaran ?? 0,
                         'barang' => $items->map(function($i){
                             // Ambil label dari relasi manifest jika ada
                             $manifestIds = [];
                             $manifestLabels = [];
                             
                             if (isset($i->manifests) && $i->manifests->count() > 0) {
                                 foreach ($i->manifests as $manifest) {
                                     $label = '';
                                     if (!empty($manifest->nomor_kontainer)) $label .= 'Kontainer: ' . $manifest->nomor_kontainer;
                                     if (!empty($manifest->nomor_bl)) $label .= ($label ? ' / ' : '') . 'BL: ' . $manifest->nomor_bl;
                                     if (empty($label)) $label = 'Manifest ID: ' . $manifest->id;
                                     $label .= ' (' . ($manifest->size_kontainer ?: '-') . ' ' . ($manifest->tipe_kontainer ?: '-') . ')';
                                     
                                     $manifestIds[] = $manifest->id;
                                     $manifestLabels[] = $label;
                                 }
                             }
                             
                             return [
                                 'klasifikasi_biaya_id' => $i->klasifikasi_biaya_id ?? null,
                                 'klasifikasi' => $i->klasifikasi ?? null,
                                 'jenis_ukuran' => $i->jenis_ukuran ?? null,
                                 'jumlah' => (float)($i->jumlah ?? 0),
                                 'manifest_id' => $manifestIds,
                                 'manifest_label' => implode(' | ', $manifestLabels),
                                 'tarif' => (float)$i->tarif,
                                 'vendor' => $i->vendor ?? '',
                                 'tanggal_mulai_penumpukan' => $i->tanggal_mulai_penumpukan?->format('Y-m-d'),
                                 'tanggal_selesai_penumpukan' => $i->tanggal_selesai_penumpukan?->format('Y-m-d'),
                                 'massa' => $i->massa,
                                 'status_kontainer' => $i->status_kontainer,
                                 'catatan' => $i->catatan ?? ''
                             ];
                         })->values()
                     ];
                 }
            }
        }

        // Map Operasional
        if(old('operasional_sections')) {
            foreach(old('operasional_sections') as $oldOp) {
                // Nominal in old input might be formatted (e.g. 1.000.000)
                // We need to clean it for the JS to integers properly
                $rawNominal = isset($oldOp['nominal']) ? str_replace('.', '', $oldOp['nominal']) : 0;
                
                $editOperasionalSections[] = [
                    'kapal' => $oldOp['kapal'] ?? '',
                    'voyage' => $oldOp['voyage'] ?? '',
                    'nominal' => $rawNominal
                ];
            }
        } else {
            foreach($biayaKapal->operasionalDetails as $op) {
                $editOperasionalSections[] = [
                    'kapal' => $op->kapal,
                    'voyage' => $op->voyage,
                    'nominal' => $op->nominal
                ];
            }
        }

        // Map Stuffing
        $editStuffingSections = [];
        foreach($biayaKapal->stuffingDetails as $stuff) {
            $editStuffingSections[] = [
                'kapal' => $stuff->kapal,
                'voyage' => $stuff->voyage,
                'tanda_terima_ids' => $stuff->tanda_terima_ids ?? [],
                'subtotal' => $stuff->subtotal,
                'total_biaya' => $stuff->total_biaya,
            ];
        }

        // Map Trucking
        $editTruckingSections = [];
        foreach($biayaKapal->truckingDetails as $truck) {
            $editTruckingSections[] = [
                'kapal' => $truck->kapal,
                'voyage' => $truck->voyage,
                'nama_vendor' => $truck->nama_vendor,
                'no_bl_ids' => $truck->no_bl ?? [], 
                'container_adjustments' => $truck->container_adjustments ?? [],
                'container_dooring_dates' => $truck->container_dooring_dates ?? [],
                'total_biaya_20ft' => $truck->total_biaya_20ft,
                'total_biaya_40ft' => $truck->total_biaya_40ft,
                'adjustment' => $truck->adjustment,
                'notes_adjustment' => $truck->notes_adjustment,
                'pph_percent' => $truck->pph_percent ?? 2,
                'subtotal' => $truck->subtotal,
            ];
        }

        // Map Labuh Tambat - group by kapal+voyage+vendor
        $editLabuhTambatSections = [];
        $labuhTambatGrouped = [];
        foreach($biayaKapal->labuhTambatDetails as $labuh) {
            $key = ($labuh->kapal ?? '') . '|' . ($labuh->voyage ?? '') . '|' . ($labuh->vendor ?? '');
            if (!isset($labuhTambatGrouped[$key])) {
                $labuhTambatGrouped[$key] = [
                    'kapal' => $labuh->kapal,
                    'voyage' => $labuh->voyage,
                    'nomor_referensi' => $labuh->nomor_referensi,
                    'vendor' => $labuh->vendor,
                    'lokasi' => $labuh->lokasi,
                    'sub_total' => $labuh->sub_total,
                    'ppn' => $labuh->ppn,
                    'biaya_materai' => $labuh->biaya_materai,
                    'adjustment' => 0,
                    'adjustment_reason' => '',
                    'grand_total' => $labuh->grand_total,
                    'penerima' => $labuh->penerima,
                    'nomor_rekening' => $labuh->nomor_rekening,
                    'bank_id' => $labuh->bank_id,
                    'tanggal_invoice_vendor' => $labuh->tanggal_invoice_vendor ? \Carbon\Carbon::parse($labuh->tanggal_invoice_vendor)->format('Y-m-d') : null,
                    'types' => [],
                ];
            }
            $labuhTambatGrouped[$key]['adjustment'] += (float) ($labuh->adjustment ?? 0);
            if (!empty($labuh->adjustment_reason)) {
                $labuhTambatGrouped[$key]['adjustment_reason'] = trim($labuhTambatGrouped[$key]['adjustment_reason']."\n".$labuh->adjustment_reason);
            }
            $labuhTambatGrouped[$key]['types'][] = [
                'type_id' => $labuh->type_id,
                'type_keterangan' => $labuh->type_keterangan,
                'is_lumpsum' => $labuh->is_lumpsum,
                'kuantitas' => $labuh->kuantitas,
                'harga' => $labuh->harga,
            ];
        }
        $editLabuhTambatSections = array_values($labuhTambatGrouped);
        // Map Perijinan
        $editPerijinanSections = [];
        if($biayaKapal->perijinanDetails->count() > 0) {
            foreach($biayaKapal->perijinanDetails as $p) {
                $editPerijinanSections[] = [
                    'mode' => $p->mode ?? 'perijinan',
                    'karantina_source_type' => $p->karantina_source_type,
                    'karantina_source_id' => $p->karantina_source_id,
                    'karantina_nomor_dokumen' => $p->karantina_nomor_dokumen,
                    'karantina_items' => $p->karantinaItems->map(function($item) {
                        return [
                            'source_type' => $item->source_type,
                            'source_id' => $item->source_id,
                            'nomor_dokumen' => $item->nomor_dokumen,
                            'nominal' => $item->nominal,
                        ];
                    })->toArray(),
                    'nama_kapal' => $p->nama_kapal,
                    'no_voyage' => $p->no_voyage,
                    'lokasi' => $p->lokasi,
                    'jumlah_biaya' => $p->jumlah_biaya,
                    'sub_total' => $p->sub_total,
                    'grand_total' => $p->grand_total,
                    'penerima' => $p->penerima,
                    'nomor_rekening' => $p->nomor_rekening,
                    'bank_id' => $p->bank_id,
                    'tanggal_invoice_vendor' => $p->tanggal_invoice_vendor ? \Carbon\Carbon::parse($p->tanggal_invoice_vendor)->format('Y-m-d') : null,
                    'keterangan' => $p->keterangan,
                    'items' => $p->details->map(function($d) {
                        return [
                            'pricelist_perijinan_id' => $d->pricelist_perijinan_id,
                            'nama_perijinan' => $d->nama_perijinan,
                            'tarif' => $d->tarif
                        ];
                    })->toArray()
                ];
            }
        }

        // Map Meratus
        if($biayaKapal->meratusDetails->count() > 0) {
            $legacyMeratusBls = \App\Models\Bl::whereIn('id', $biayaKapal->meratusDetails->pluck('bl_id')->filter())
                ->pluck('nomor_bl', 'id');
            $groupedMeratus = $biayaKapal->meratusDetails->groupBy(function($item) {
                $tgl = $item->tanggal_invoice_vendor ? \Carbon\Carbon::parse($item->tanggal_invoice_vendor)->format('Y-m-d') : '';
                return ($item->kapal ?? '') . '|||' . ($item->voyage ?? '') . '|||' . ($item->penerima ?? '') . '|||' . ($item->nomor_rekening ?? '') . '|||' . $tgl . '|||' . ($item->keterangan ?? '') . '|||' . ($item->meratus_stage_id ?? '');
            });
            foreach($groupedMeratus as $key => $items) {
                 $parts = explode('|||', $key);
                 if(count($parts) >= 2) {
                     $firstItem = $items->first();
                     $editMeratusSections[] = [
                         'payment_mode' => $firstItem->stage?->payment_mode ?? 'lunas',
                         'nominal_dibayar' => $firstItem->stage?->nominal_dibayar ?? 0,
                         'dp_stage_id' => $firstItem->stage?->dp_stage_id,
                         'biaya_kapal_id' => $biayaKapal->id,
                         'dp_references' => $firstItem->stage?->sharedDpStages->map(fn ($dp) => ['id' => app(\App\Services\SharedShippingDpService::class)->key($dp), 'kapal' => $dp->kapal, 'voyage' => $dp->voyage, 'nominal_dibayar' => $dp->nominal_dibayar, 'saldo_dp' => app(\App\Services\MeratusBillingService::class)->balanceCents($dp, $biayaKapal->id) / 100, 'tanggal_dp' => $dp->tanggal_dp?->format('Y-m-d') ?? $dp->biayaKapal->tanggal?->format('Y-m-d')])->values()->all() ?? [],
                         'dp_diperhitungkan' => $firstItem->stage?->dp_diperhitungkan ?? 0,
                         'tanggal_dp' => $firstItem->stage?->tanggal_dp?->format('Y-m-d'),
                         'nama_bank' => $firstItem->stage?->nama_bank,
                         'keterangan_dp' => $firstItem->stage?->keterangan_dp,
                         'kapal' => $parts[0],
                         'voyage' => $parts[1],
                         'penerima' => $parts[2],
                         'nomor_rekening' => $parts[3],
                         'tanggal_invoice_vendor' => $parts[4],
                         'keterangan' => $parts[5],
                         'types' => $items->map(function($i) use ($legacyMeratusBls){
                             return [
                                 'type_id' => $i->pricelist_meratus_id ?? 'MANUAL',
                                 'manual_name' => $i->jenis_biaya,
                                 'lokasi' => $i->lokasi,
                                 'size' => $i->size,
                                 'harga' => $i->harga,
                                 'kuantitas' => $i->kuantitas,
                                 'is_muat' => $i->is_muat,
                                 'is_bongkar' => $i->is_bongkar,
                                 'is_per_container' => $i->is_per_container,
                                 'is_storage' => $i->is_storage,
                                 'tanggal_mulai_storage' => $i->tanggal_mulai_storage?->format('Y-m-d'),
                                 'tanggal_selesai_storage' => $i->tanggal_selesai_storage?->format('Y-m-d'),
                                  'nomor_kontainer' => $i->nomor_kontainer,
                                  'nomor_bl' => $i->nomor_bl ?: ($legacyMeratusBls[$i->bl_id] ?? null),
                                 'nomor_referensi' => $i->nomor_referensi,
                                  'bl_id' => $i->bl_id
                             ];
                         })->toArray(),
                         'sub_total' => $firstItem->sub_total ?? 0,
                         'pph' => $firstItem->pph ?? 0,
                         'ppn' => $firstItem->ppn ?? 0,
                         'pph_reimburse' => (bool)($firstItem->pph_reimburse ?? false),
                         'pph_active' => (bool)($firstItem->pph_active ?? false),
                         'ppn_active' => (bool)($firstItem->ppn_active ?? false),
                         'biaya_materai' => $firstItem->biaya_materai ?? 0,
                         'adjustment' => $firstItem->adjustment ?? 0,
                         'biaya_admin' => $firstItem->biaya_admin ?? 0,
                         'grand_total' => $firstItem->grand_total ?? 0,
                     ];
                 }
            }
        }

        // Map Temas
        if($biayaKapal->temasDetails->count() > 0) {
            $groupedTemas = $biayaKapal->temasDetails->groupBy(function($item) {
                $tgl = $item->tanggal_invoice_vendor ? \Carbon\Carbon::parse($item->tanggal_invoice_vendor)->format('Y-m-d') : '';
                return ($item->kapal ?? '') . '|||' . ($item->voyage ?? '') . '|||' . ($item->penerima ?? '') . '|||' . ($item->nomor_rekening ?? '') . '|||' . ($item->nomor_referensi ?? '') . '|||' . $tgl . '|||' . ($item->keterangan ?? '') . '|||' . ($item->temas_stage_id ?? '');
            });
            foreach($groupedTemas as $key => $items) {
                 $parts = explode('|||', $key);
                 if(count($parts) >= 2) {
                     $firstItem = $items->first();
                     $editTemasSections[] = [
                         'payment_mode' => $firstItem->stage?->payment_mode ?? 'lunas',
                         'nominal_dibayar' => $firstItem->stage?->nominal_dibayar ?? 0,
                         'dp_stage_id' => $firstItem->stage?->dp_stage_id,
                         'biaya_kapal_id' => $biayaKapal->id,
                         'dp_references' => $firstItem->stage?->sharedDpStages->map(fn ($dp) => ['id' => app(\App\Services\SharedShippingDpService::class)->key($dp), 'kapal' => $dp->kapal, 'voyage' => $dp->voyage, 'nominal_dibayar' => $dp->nominal_dibayar, 'saldo_dp' => app(\App\Services\TemasBillingService::class)->balanceCents($dp, $biayaKapal->id) / 100, 'tanggal_dp' => $dp->tanggal_dp?->format('Y-m-d') ?? $dp->biayaKapal->tanggal?->format('Y-m-d')])->values()->all() ?? [],
                         'dp_diperhitungkan' => $firstItem->stage?->dp_diperhitungkan ?? 0,
                         'tanggal_dp' => $firstItem->stage?->tanggal_dp?->format('Y-m-d'),
                         'nama_bank' => $firstItem->stage?->nama_bank,
                         'keterangan_dp' => $firstItem->stage?->keterangan_dp,
                         'kapal' => $parts[0],
                         'voyage' => $parts[1],
                         'penerima' => $parts[2],
                         'nomor_rekening' => $parts[3],
                         'nomor_referensi' => $parts[4],
                         'tanggal_invoice_vendor' => $parts[5],
                         'keterangan' => $parts[6],
                         'types' => $items->map(function($i){
                             return [
                                 'type_id' => $i->pricelist_temas_id ?? 'MANUAL',
                                 'manual_name' => $i->jenis_biaya,
                                 'lokasi' => $i->lokasi,
                                 'size' => $i->size,
                                 'harga' => $i->harga,
                                 'kuantitas' => $i->kuantitas,
                                 'is_muat' => $i->is_muat,
                                 'is_bongkar' => $i->is_bongkar,
                                  'is_per_container' => $i->is_per_container,
                                  'nomor_kontainer' => $i->nomor_kontainer,
                                  'nomor_bl' => $i->nomor_bl,
                                  'bl_id' => $i->bl_id
                             ];
                         })->toArray(),
                         'sub_total' => $firstItem->sub_total ?? 0,
                         'pph' => $firstItem->pph ?? 0,
                         'ppn' => $firstItem->ppn ?? 0,
                         'pph_reimburse' => (bool)($firstItem->pph_reimburse ?? false),
                         'pph_active' => (bool)($firstItem->pph_active ?? false),
                         'ppn_active' => (bool)($firstItem->ppn_active ?? false),
                         'biaya_materai' => $firstItem->biaya_materai ?? 0,
                         'adjustment' => $firstItem->adjustment ?? 0,
                         'biaya_admin' => $firstItem->biaya_admin ?? 0,
                         'grand_total' => $firstItem->grand_total ?? 0,
                     ];
                 }
            }
        }

        // Map Tanto
        if($biayaKapal->tantoDetails->count() > 0) {
            $groupedTanto = $biayaKapal->tantoDetails->groupBy(function($item) {
                $tgl = $item->tanggal_invoice_vendor ? \Carbon\Carbon::parse($item->tanggal_invoice_vendor)->format('Y-m-d') : '';
                return ($item->kapal ?? '') . '|||' . ($item->voyage ?? '') . '|||' . ($item->penerima ?? '') . '|||' . ($item->nomor_rekening ?? '') . '|||' . ($item->nomor_referensi ?? '') . '|||' . $tgl . '|||' . ($item->keterangan ?? '');
            });
            foreach($groupedTanto as $key => $items) {
                 $parts = explode('|||', $key);
                 if(count($parts) >= 2) {
                     $firstItem = $items->first();
                     $editTantoSections[] = [
                         'kapal' => $parts[0],
                         'voyage' => $parts[1],
                         'penerima' => $parts[2],
                         'nomor_rekening' => $parts[3],
                         'nomor_referensi' => $parts[4],
                         'tanggal_invoice_vendor' => $parts[5],
                         'keterangan' => $parts[6],
                         'types' => $items->map(function($i){
                             return [
                                 'type_id' => $i->pricelist_tanto_id ?? 'MANUAL',
                                 'manual_name' => $i->jenis_biaya,
                                 'lokasi' => $i->lokasi,
                                 'size' => $i->size,
                                 'harga' => $i->harga,
                                 'kuantitas' => $i->kuantitas,
                                 'is_muat' => $i->is_muat,
                                 'is_bongkar' => $i->is_bongkar,
                                  'nomor_kontainer' => $i->nomor_kontainer,
                                  'bl_id' => $i->bl_id
                             ];
                         })->toArray(),
                         'sub_total' => $firstItem->sub_total ?? 0,
                         'pph' => $firstItem->pph ?? 0,
                         'ppn' => $firstItem->ppn ?? 0,
                         'pph_active' => (bool)($firstItem->pph_active ?? false),
                         'ppn_active' => (bool)($firstItem->ppn_active ?? false),
                         'biaya_materai' => $firstItem->biaya_materai ?? 0,
                         'adjustment' => $firstItem->adjustment ?? 0,
                         'biaya_admin' => $firstItem->biaya_admin ?? 0,
                         'grand_total' => $firstItem->grand_total ?? 0,
                     ];
                 }
            }
        }
        // Map Nota Retur
        $editNotaReturSections = [];
        if($biayaKapal->notaReturDetails->count() > 0) {
            foreach($biayaKapal->notaReturDetails as $nr) {
                // Map kontainer_ids to be structurally compatible with frontend {bl_id, nomor_kontainer, size, hari}
                $kontainers = [];
                if (is_array($nr->kontainer_ids)) {
                    foreach ($nr->kontainer_ids as $k) {
                        $kontainers[] = [
                            'bl_id' => $k['bl_id'] ?? null,
                            'nomor_kontainer' => $k['nomor_kontainer'] ?? null,
                            'size' => $k['size'] ?? null,
                            'hari' => $k['hari'] ?? 1
                        ];
                    }
                }
                $editNotaReturSections[] = [
                    'kapal' => $nr->kapal,
                    'voyage' => $nr->voyage,
                    'lokasi' => $nr->lokasi,
                    'vendor' => $nr->vendor,
                    'penerima' => $nr->penerima,
                    'rekening' => $nr->rekening,
                    'kontainer' => $kontainers,
                    'subtotal' => $nr->subtotal,
                    'biaya_materai' => $nr->biaya_materai,
                    'ppn' => $nr->ppn,
                    'pph' => $nr->pph,
                    'adjustment' => $nr->adjustment,
                    'notes_adjustment' => $nr->notes_adjustment,
                    'total_biaya' => $nr->total_biaya,
                ];
            }
        }
        $editUmumSections = [];
        if($biayaKapal->umumDetails && $biayaKapal->umumDetails->count() > 0) {
            foreach($biayaKapal->umumDetails as $um) {
                $editUmumSections[] = [
                    'kapal' => $um->kapal,
                    'voyage' => $um->voyage,
                    'nama_vendor' => $um->nama_vendor,
                    'penerima' => $um->penerima,
                    'nomor_rekening' => $um->nomor_rekening,
                    'bank_id' => $um->bank_id,
                    'keterangan' => $um->keterangan,
                    'nominal' => $um->nominal ? number_format($um->nominal, 0, '', '') : 0,
                    'pph' => $um->pph ? number_format($um->pph, 0, '', '') : 0
                ];
            }
        }
        
        // Map Perlengkapan
        $editPerlengkapanSections = [];
        if($biayaKapal->perlengkapanDetails && $biayaKapal->perlengkapanDetails->count() > 0) {
            foreach($biayaKapal->perlengkapanDetails as $prl) {
                $editPerlengkapanSections[] = [
                    'id' => $prl->id,
                    'nama_kapal' => $prl->nama_kapal,
                    'no_voyage' => $prl->no_voyage,
                    'tanggal' => $prl->tanggal?->format('Y-m-d'),
                    'keterangan' => $prl->keterangan,
                    'jumlah_biaya' => $prl->jumlah_biaya
                ];
            }
        }

    @endphp

    var existingKapalSections = @json($editKapalSections);
    var existingAirSections = @json($editAirSections);
    var existingTkbmSections = @json($editTkbmSections);
    var existingOppOptSections = @json($editOppOptSections);
    var existingOperasionalSections = @json($editOperasionalSections);
    var existingStuffingSections = @json($editStuffingSections);
    var existingTruckingSections = @json($editTruckingSections);
    var existingLabuhTambatSections = @json($editLabuhTambatSections);
    var existingPerijinanSections = @json($editPerijinanSections);
    var existingMeratusSections = @json($editMeratusSections);
    var existingTemasSections = @json($editTemasSections);
    var existingTantoSections = @json($editTantoSections);
    var existingNotaReturSections = @json($editNotaReturSections);
    var existingUmumSections = @json($editUmumSections);
    var existingPerlengkapanSections = @json($editPerlengkapanSections);

    // Restore a select value reliably, including values entered through Select2 tags.
    function restoreEditSelectValue(select, value) {
        if (!select || value === null || value === undefined || value === '') return;

        const stringValue = String(value);
        const optionExists = Array.from(select.options).some(option => option.value === stringValue);
        if (!optionExists) {
            select.add(new Option(stringValue, stringValue, false, false));
        }

        select.value = stringValue;
        if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
            jQuery(select).val(stringValue).trigger('change');
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(initializeEditMode, 500);
    });

    function initializeEditMode() {
        console.log("Initializing Edit Mode Data...");
        
        // Set flag to prevent initializeKapalSections from running during edit init
        window.isEditModeInitializing = true;
        
        // 1. Jenis Biaya
        const currentJenis = @json(old('jenis_biaya', $biayaKapal->jenis_biaya));
        const jbOption = Array.from(document.querySelectorAll('.jenis-biaya-option')).find(o => o.getAttribute('data-kode') === currentJenis);
        if(jbOption) {
            jbOption.click();
        }

        // 2. BURUH SECTIONS
        if(existingKapalSections.length > 0) {
            clearAllKapalSections();
            
            // Check if any section is Batam to set the global location toggle
            const hasBatam = existingKapalSections.some(s => s.is_batam);
            const lokasiSelect = document.getElementById('lokasi_buruh_select');
            if (lokasiSelect && hasBatam) {
                lokasiSelect.value = 'batam';
                if (typeof currentLokasi !== 'undefined') {
                    currentLokasi = 'batam';
                }
                const inputLokasiHidden = document.getElementById('input_lokasi_hidden');
                if (inputLokasiHidden) {
                    inputLokasiHidden.value = 'batam';
                }
            }
            
            existingKapalSections.forEach(myData => {
                (async function() {
                    const section = addKapalSection();
                    const sectionIndex = section.getAttribute('data-section-index');
                    
                    if(section) {
                        const kapalSel = section.querySelector('.kapal-select');
                        if (kapalSel && myData.kapal) {
                            kapalSel.value = myData.kapal;
                        }

                        const tanggalBayarInput = section.querySelector('.tanggal-bayar-input');
                        if (tanggalBayarInput) tanggalBayarInput.value = myData.tanggal_bayar || '';
                        
                        const voySel = section.querySelector('.voyage-select');
                        if (myData.kapal) {
                            try {
                                const res = await fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(myData.kapal)}`);
                                const vData = await res.json();
                                voySel.disabled = false;
                                let opt = '<option value="">-- Pilih Voyage --</option>';
                                if (vData && vData.success && vData.voyages) {
                                    vData.voyages.forEach(v => opt += `<option value="${v}">${v}</option>`);
                                }
                                voySel.innerHTML = opt;
                                    if (myData.voyage) {
                                    // Check if the voyage exists in the options
                                    const optionExists = Array.from(voySel.options).some(opt => opt.value === myData.voyage);
                                    
                                    if (optionExists) {
                                        voySel.value = myData.voyage;
                                    } else {
                                        // Switch to manual input
                                        const manualBtn = section.querySelector('.voyage-manual-btn');
                                        if (manualBtn) manualBtn.click();
                                        
                                        const voyInput = section.querySelector('.voyage-input');
                                        if (voyInput) voyInput.value = myData.voyage;
                                    }
                                    
                                    // Trigger change to load containers if batam
                                    if (myData.is_batam) {
                                        const event = new Event('change');
                                        voySel.dispatchEvent(event);
                                        const voyInput = section.querySelector('.voyage-input');
                                        if (voyInput && !voyInput.classList.contains('hidden')) {
                                            voyInput.dispatchEvent(event);
                                        }
                                    }
                                }
                            } catch(e) {
                                voySel.innerHTML = `<option value="${myData.voyage}">${myData.voyage}</option>`;
                                voySel.value = myData.voyage;
                                voySel.disabled = false;
                                $(voySel).trigger('change');
                            }
                        }
                        
                        // Populate Jakarta data
                        if (!myData.is_batam) {
                            const barangContainer = section.querySelector('.barang-container-section');
                            if (barangContainer) barangContainer.innerHTML = '';
                            if (myData.barang) {
                                myData.barang.forEach(b => {
                                    addBarangToSectionWithValue(sectionIndex, b.barang_id, b.jumlah);
                                });
                            }
    
                            if (myData.tenaga_kerja && myData.tenaga_kerja.length > 0) {
                                myData.tenaga_kerja.forEach(tk => {
                                    addBuruhToSectionWithValue(sectionIndex, tk.buruh_id, tk.nominal);
                                });
                            }

                            const namaVendorInput = section.querySelector('.nama-vendor-input');
                            if (namaVendorInput) namaVendorInput.value = myData.nama_vendor || '';

                            restoreEditSelectValue(section.querySelector('.penerima-select'), myData.penerima);
                            restoreEditSelectValue(section.querySelector('.bank-select'), myData.bank_id);

                            const nomorRekeningInput = section.querySelector('.nomor-rekening-input');
                            if (nomorRekeningInput) nomorRekeningInput.value = myData.nomor_rekening || '';
                        } else {
                            // Populate Batam data - directly create container rows with saved data
                            // Don't depend on async container fetch; use stored data instead
                            setTimeout(() => {
                                const kontainerContainer = section.querySelector('.kontainer-container-section');
                                if (kontainerContainer) kontainerContainer.innerHTML = '';
                                
                                if (myData.kontainer && myData.kontainer.length > 0) {
                                    myData.kontainer.forEach((k, idx) => {
                                        // Create kontainer row directly with saved data
                                        const inputGroup = document.createElement('div');
                                        inputGroup.className = 'flex items-end gap-2 mb-2 animate-fade-in';
                                        
                                        // Build options from sectionContainers if available, otherwise use saved data
                                        let kontainerOptions = '<option value="">Pilih Kontainer</option>';
                                        if (window.sectionContainers && window.sectionContainers[sectionIndex]) {
                                            window.sectionContainers[sectionIndex].forEach(c => {
                                                const selected = c.id == k.bl_id ? 'selected' : '';
                                                kontainerOptions += `<option value="${c.id}" data-nomor="${c.nomor_kontainer}" data-size="${c.size_kontainer || ''}" ${selected}>${c.nomor_kontainer} (BL: ${c.no_bl || '-'})</option>`;
                                            });
                                        }
                                        // If bl_id not found in options, add it manually
                                        if (k.bl_id && (!window.sectionContainers || !window.sectionContainers[sectionIndex] || !window.sectionContainers[sectionIndex].find(c => c.id == k.bl_id))) {
                                            kontainerOptions += `<option value="${k.bl_id}" data-nomor="${k.nomor_kontainer || ''}" data-size="${k.size || ''}" selected>${k.nomor_kontainer || 'Kontainer'} ${k.size ? '(' + k.size + ')' : ''}</option>`;
                                        }
                                        
                                        inputGroup.innerHTML = `
                                            <div class="flex-1">
                                                <select name="kapal_sections[${sectionIndex}][kontainer][${idx}][bl_id]" class="kontainer-select-item w-full px-2 py-1.5 border border-gray-300 rounded text-sm focus:ring-2 focus:ring-indigo-500" required>
                                                    ${kontainerOptions}
                                                </select>
                                                <input type="hidden" name="kapal_sections[${sectionIndex}][kontainer][${idx}][nomor_kontainer]" class="kontainer-nomor-hidden" value="${k.nomor_kontainer || ''}">
                                                <input type="hidden" name="kapal_sections[${sectionIndex}][kontainer][${idx}][size]" class="kontainer-size-hidden" value="${k.size || ''}">
                                            </div>
                                            <div class="w-32">
                                                <input type="text" name="kapal_sections[${sectionIndex}][kontainer][${idx}][nominal]" class="kontainer-nominal-item w-full px-2 py-1.5 border border-gray-300 rounded text-sm focus:ring-2 focus:ring-indigo-500" placeholder="Rp 0" value="${Math.round(k.nominal || 0).toLocaleString('id-ID')}" required>
                                            </div>
                                            <button type="button" onclick="removeKontainerFromSection(this)" class="px-2 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded text-sm transition">
                                                <i class="fas fa-trash text-xs"></i>
                                            </button>
                                        `;
                                        
                                        if (kontainerContainer) kontainerContainer.appendChild(inputGroup);
                                        
                                        // Add change listener for kontainer select
                                        const kontainerSelect = inputGroup.querySelector('.kontainer-select-item');
                                        const nomorHidden = inputGroup.querySelector('.kontainer-nomor-hidden');
                                        const sizeHidden = inputGroup.querySelector('.kontainer-size-hidden');
                                        
                                        if (typeof jQuery !== 'undefined' && $.fn.select2) {
                                            $(kontainerSelect).select2({
                                                placeholder: "Pilih Kontainer",
                                                allowClear: true,
                                                width: '100%'
                                            });
                                        } else {
                                            kontainerSelect.addEventListener('change', function() {
                                                const selectedOption = this.options[this.selectedIndex];
                                                nomorHidden.value = selectedOption.getAttribute('data-nomor') || '';
                                                sizeHidden.value = selectedOption.getAttribute('data-size') || '';
                                            });
                                        }
                                        
                                        // Add currency formatting to nominal
                                        const nominalInput = inputGroup.querySelector('.kontainer-nominal-item');
                                        nominalInput.addEventListener('input', function() {
                                            let val = this.value.replace(/\D/g, '');
                                            if (val !== '') {
                                                this.value = parseInt(val).toLocaleString('id-ID');
                                            }
                                        });
                                    });
                                }
                                
                                const nomBukti = section.querySelector('.nomor-bukti-input');
                                if (nomBukti && myData.nomor_bukti !== null && myData.nomor_bukti !== undefined) {
                                    nomBukti.value = myData.nomor_bukti;
                                }
                                
                                const penerimaSel = section.querySelector('.penerima-select');
                                restoreEditSelectValue(penerimaSel, myData.penerima);

                                const custSel = section.querySelector('.customer-select');
                                restoreEditSelectValue(custSel, myData.master_customer_buruh_id);

                                const bankSel = section.querySelector('.bank-select');
                                restoreEditSelectValue(bankSel, myData.bank_id);
                                
                                const nomRek = section.querySelector('.nomor-rekening-input');
                                if (nomRek && myData.nomor_rekening !== null && myData.nomor_rekening !== undefined) {
                                    nomRek.value = myData.nomor_rekening;
                                }

                                const pphPercent = section.querySelector('.pph-percent-select');
                                restoreEditSelectValue(pphPercent, myData.pph_percent ?? '0');

                                const pphRecipient = section.querySelector('.pph-recipient-select');
                                restoreEditSelectValue(pphRecipient, myData.penerima_bukti_potong_pph_id);
                                const pphNpwp = section.querySelector('.pph-npwp-input');
                                if (pphNpwp) pphNpwp.value = myData.npwp || '';

                                const pphAmount = section.querySelector('.pph-amount-input');
                                if (pphAmount && myData.pph_amount !== null && myData.pph_amount !== undefined) {
                                    pphAmount.value = Math.round(myData.pph_amount).toLocaleString('id-ID');
                                }
                                
                                // Set nominal (manual input field)
                                const nominalManualInput = section.querySelector('.nominal-manual-input');
                                if (nominalManualInput && myData.nominal !== null && myData.nominal !== undefined) {
                                    nominalManualInput.value = parseInt(myData.nominal).toLocaleString('id-ID');
                                }
                                
                                // Set total nominal display
                                const nominalDisplay = section.querySelector('.section-nominal-display');
                                if (nominalDisplay && myData.total_nominal !== null && myData.total_nominal !== undefined) {
                                    nominalDisplay.textContent = 'Rp ' + parseInt(myData.total_nominal).toLocaleString('id-ID');
                                }
                            }, 1500);
                        }
                        
                        // Set adjustment values
                        const adjInput = section.querySelector('.adjustment-input');
                        const notesInput = section.querySelector('input[name="kapal_sections['+sectionIndex+'][notes_adjustment]"]');
                        
                        if(adjInput && myData.adjustment !== null && myData.adjustment !== undefined && myData.adjustment !== '') {
                            adjInput.value = Math.round(myData.adjustment).toLocaleString('id-ID');
                        }
                        if(notesInput && myData.notes_adjustment !== null && myData.notes_adjustment !== undefined) {
                            notesInput.value = myData.notes_adjustment;
                        }
                        
                        calculateTotalFromAllSections();
                    }
                })();
            });
        }

        // 3. AIR SECTIONS
        if(existingAirSections.length > 0) {
             const airContainer = document.getElementById('air_sections_container');
             if(airContainer) airContainer.innerHTML = '';
             
             existingAirSections.forEach(data => {
                (async function() {
                    const sec = addAirSection();
                    const sectionIndex = sec.getAttribute('data-section-index');
                    
                    const kapalSel = sec.querySelector('.kapal-select-air');
                    if (kapalSel && data.kapal) {
                        kapalSel.value = data.kapal;
                    }
                    
                    // Load voyages async and set saved value
                    const voyageSelect = sec.querySelector('.voyage-select-air');
                    if (data.kapal) {
                        try {
                            const res = await fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(data.kapal)}`);
                            const vData = await res.json();
                            voyageSelect.disabled = false;
                            let opt = '<option value="">-- Pilih Voyage --</option><option value="DOCK">DOCK</option>';
                            if (vData && vData.success && vData.voyages) {
                                vData.voyages.forEach(v => opt += `<option value="${v}">${v}</option>`);
                            }
                            voyageSelect.innerHTML = opt;
                            if (data.voyage) voyageSelect.value = data.voyage;
                        } catch(e) {
                            voyageSelect.innerHTML = `<option value="${data.voyage}">${data.voyage}</option>`;
                            voyageSelect.value = data.voyage;
                            voyageSelect.disabled = false;
                        }
                    }
                    
                    if(data.lokasi) {
                        sec.querySelector('.lokasi-select-air').value = data.lokasi;
                        updateVendorsForLokasi(sectionIndex, data.lokasi);
                    } else {
                        sec.querySelector('.lokasi-select-air').value = '';
                        updateVendorsForLokasi(sectionIndex, '');
                    }
                    
                    if (data.vendor) {
                        sec.querySelector('.vendor-select-air').value = data.vendor;
                        loadTypesForVendor(sectionIndex, data.vendor); 
                    }
                    
                    const penerimaAirInput = sec.querySelector('.penerima-input-air');
                    if(penerimaAirInput && data.penerima) penerimaAirInput.value = data.penerima;
                    const rekAirInput = sec.querySelector('.nomor-rekening-input-air');
                    if(rekAirInput && data.nomor_rekening) rekAirInput.value = data.nomor_rekening;
                    if(data.bank_id) {
                        const bankSel = sec.querySelector('.bank-select-air');
                        if(bankSel) bankSel.value = data.bank_id;
                    }
                    if(data.nomor_referensi) sec.querySelector('input[name="air['+sectionIndex+'][nomor_referensi]"]').value = data.nomor_referensi;
                    if(data.tanggal_invoice_vendor) sec.querySelector('input[name="air['+sectionIndex+'][tanggal_invoice_vendor]"]').value = data.tanggal_invoice_vendor;
                    
                    const typesList = sec.querySelector('.types-list-air');
                    typesList.innerHTML = ''; // clear default template
                    data.types.forEach((t) => {
                        addTypeToAirSectionWithValue(sectionIndex, t.type_id, t.type_keterangan, t.is_lumpsum, t.kuantitas, t.harga);
                    });
                    
                    const pphActiveCheckbox = sec.querySelector('.pph-active-air');
                    if (pphActiveCheckbox) {
                        pphActiveCheckbox.checked = data.pph_active !== false;
                    }
                    
                    const adjustmentDisplay = sec.querySelector('.adjustment-display');
                    if (adjustmentDisplay && data.adjustment !== undefined) {
                        adjustmentDisplay.value = data.adjustment;
                        formatAdjustmentAirEdit(adjustmentDisplay, sectionIndex);
                    }
                    
                    calculateAirSectionTotal(sectionIndex);
                })();
             });

             // Populate global penerima/rekening/bank from first air section (backward compat)
             const firstAirData = existingAirSections[0];
             if (firstAirData) {
                 const globalPenerima = document.getElementById('penerima');
                 if (globalPenerima && firstAirData.penerima && !globalPenerima.value) {
                     globalPenerima.value = firstAirData.penerima;
                 }
                 const globalRekening = document.getElementById('nomor_rekening');
                 if (globalRekening && firstAirData.nomor_rekening && !globalRekening.value) {
                     globalRekening.value = firstAirData.nomor_rekening;
                 }
                 const globalBank = document.getElementById('bank_id');
                 if (globalBank && firstAirData.bank_id && !globalBank.value) {
                     globalBank.value = firstAirData.bank_id;
                 }
             }
        }

        // 4. TKBM SECTIONS
        if(existingTkbmSections.length > 0) {
            clearAllTkbmSections();
            existingTkbmSections.forEach(data => {
                (async function() {
                    const sec = addTkbmSection();
                    const sectionIndex = sec.getAttribute('data-tkbm-section-index');
                    
                    // Set initializing flag to prevent voyage change listener from clearing saved barang
                    sec.setAttribute('data-initializing', 'true');
                    
                    const kapalSel = sec.querySelector('.tkbm-kapal-select');
                    if (kapalSel && data.kapal) {
                        kapalSel.value = data.kapal;
                    }
                    
                    const voySel = sec.querySelector('.tkbm-voyage-select');
                    if (data.kapal) {
                        try {
                            const res = await fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(data.kapal)}`);
                            const vData = await res.json();
                            voySel.disabled = false;
                            let opt = '<option value="">-- Pilih Voyage --</option>';
                            if (vData && vData.success && vData.voyages) {
                                vData.voyages.forEach(v => opt += `<option value="${v}">${v}</option>`);
                            }
                            voySel.innerHTML = opt;
                            
                            // Always ensure the saved voyage is available as an option
                            if (data.voyage) {
                                let found = Array.from(voySel.options).some(o => o.value === data.voyage);
                                if (!found) {
                                    voySel.innerHTML += `<option value="${data.voyage}">${data.voyage}</option>`;
                                }
                                voySel.value = data.voyage;
                            }
                        } catch(e) {
                            voySel.innerHTML = `<option value="${data.voyage}">${data.voyage}</option>`;
                            voySel.value = data.voyage;
                            voySel.disabled = false;
                        }
                    } else if (data.voyage) {
                        // No kapal but has voyage - add it directly
                        voySel.innerHTML = `<option value="">-- Pilih Voyage --</option><option value="${data.voyage}" selected>${data.voyage}</option>`;
                        voySel.disabled = false;
                    }
                    
                    const noRefInput = sec.querySelector('input[name="tkbm_sections['+sectionIndex+'][no_referensi]"]');
                    if (noRefInput) noRefInput.value = data.no_referensi || '';
                    
                    const tglInput = sec.querySelector('input[name="tkbm_sections['+sectionIndex+'][tanggal_invoice_vendor]"]');
                    if (tglInput) tglInput.value = data.tanggal_invoice_vendor || '';
                    
                    const adjInput = sec.querySelector('.tkbm-adjustment-input');
                    if(adjInput) {
                        adjInput.value = data.adjustment || 0;
                    }

                    // Pre-populate hidden fields to avoid validation errors if submitted before calculation
                    const totalHidden = sec.querySelector('.tkbm-section-total-hidden');
                    const pphHidden = sec.querySelector('.tkbm-section-pph-hidden');
                    const grandTotalHidden = sec.querySelector('.tkbm-grand-total-value');
                    
                    if (totalHidden && data.total_nominal !== undefined) totalHidden.value = data.total_nominal;
                    if (pphHidden && data.pph !== undefined) pphHidden.value = data.pph;
                    if (grandTotalHidden && data.grand_total !== undefined) grandTotalHidden.value = data.grand_total;
                    
                    const barangContainer = sec.querySelector('.tkbm-barang-container');
                    if (barangContainer) {
                        barangContainer.innerHTML = '';
                        data.barang.forEach(b => {
                            addBarangToTkbmSectionWithValue(sectionIndex, b.barang_id, b.jumlah);
                        });
                    }
                    calculateTotalFromAllTkbmSections();
                    
                    // Remove initializing flag - now voyage change listener can work normally
                    sec.removeAttribute('data-initializing');
                })();
            });
        }

        // 5. OPERASIONAL SECTIONS
        if (existingOperasionalSections.length > 0) {
            initializeOperasionalSections();
        }

        // 5.1 OPP/OPT SECTIONS
        if (typeof existingOppOptSections !== 'undefined' && existingOppOptSections.length > 0) {
            initializeOppOptSections();
        }

        // 6. STUFFING SECTIONS
        if (existingStuffingSections.length > 0) {
            clearAllStuffingSections();
            existingStuffingSections.forEach(myData => {
                (async function() {
                    const section = addStuffingSection();
                    const sectionIndex = section.getAttribute('data-stuffing-section-index');
                    
                    if (section) {
                        const kapalSel = section.querySelector('.stuffing-kapal-select');
                        if (kapalSel && myData.kapal) {
                            kapalSel.value = myData.kapal;
                        }
                        
                        const voySel = section.querySelector('.stuffing-voyage-select');
                        if (myData.kapal) {
                            try {
                                const res = await fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(myData.kapal)}`);
                                const vData = await res.json();
                                voySel.disabled = false;
                                let opt = '<option value="">-- Pilih Voyage --</option>';
                                if (vData && vData.success && vData.voyages) {
                                    vData.voyages.forEach(v => opt += `<option value="${v}">${v}</option>`);
                                }
                                voySel.innerHTML = opt;
                                if (myData.voyage) voySel.value = myData.voyage;
                            } catch(e) {
                                voySel.innerHTML = `<option value="${myData.voyage}">${myData.voyage}</option>`;
                                voySel.value = myData.voyage;
                                voySel.disabled = false;
                            }
                        }
                        
                        // Load Tanda Terimas
                        const ttContainer = section.querySelector('.stuffing-tt-container');
                        if (ttContainer) ttContainer.innerHTML = '';
                        
                        if (myData.tanda_terima_ids && myData.tanda_terima_ids.length > 0) {
                            myData.tanda_terima_ids.forEach(ttId => {
                                addTandaTerimaToSectionWithId(sectionIndex, ttId);
                            });
                        } else {
                            addTandaTerimaToSection(sectionIndex);
                        }

                        if (myData.subtotal !== undefined) {
                            const subtotalInput = section.querySelector('.stuffing-subtotal-input');
                            if (subtotalInput) {
                                subtotalInput.value = new Intl.NumberFormat('id-ID').format(myData.subtotal);
                            }
                            const totalInput = section.querySelector('.stuffing-total-input');
                            if (totalInput) {
                                totalInput.value = new Intl.NumberFormat('id-ID').format(myData.total_biaya || myData.subtotal);
                            }
                        }
                    }
                })();
            });
            calculateTotalFromAllStuffingSections();
        }
        // 7. TRUCKING SECTIONS
        if (existingTruckingSections.length > 0) {
            clearAllTruckingSections();
            const truckingShipGroups = new Map();
            existingTruckingSections.forEach(myData => {
                const groupKey = JSON.stringify([myData.kapal || '', myData.voyage || '']);
                const existingGroup = truckingShipGroups.get(groupKey);
                (async function() {
                    const section = addTruckingSection(existingGroup || null);
                    if (!existingGroup) {
                        const group = section.closest('.trucking-ship-group');
                        truckingShipGroups.set(groupKey, group);
                        const groupRows = existingTruckingSections.filter(row => JSON.stringify([row.kapal || '', row.voyage || '']) === groupKey);
                        const adjustment = groupRows.reduce((sum, row) => sum + Number(row.adjustment || 0), 0);
                        group.querySelector('.trucking-ship-adjustment-input').value = new Intl.NumberFormat('id-ID').format(adjustment);
                        group.querySelector('.trucking-ship-notes-input').value = groupRows.map(row => row.notes_adjustment).filter(Boolean).join('; ');
                        group.querySelector('.trucking-ship-pph-half-input').checked = parseFloat(myData.pph_percent || 2) === 0.5;
                    }
                    const sectionIndex = section.getAttribute('data-trucking-section-index');
                    
                    if (section) {
                        // Preserve persisted amounts while the voyage and BL options load asynchronously.
                        section.dataset.truckingUseSavedTotals = 'true';
                        const formatTruckingAmount = amount => new Intl.NumberFormat('id-ID').format(amount || 0);
                        section.querySelector('.trucking-total-20ft-input').value = formatTruckingAmount(myData.total_biaya_20ft);
                        section.querySelector('.trucking-total-40ft-input').value = formatTruckingAmount(myData.total_biaya_40ft);
                        section.querySelector('.trucking-subtotal-input').value = formatTruckingAmount(myData.subtotal);

                        const truckingVendor = section.querySelector('.trucking-vendor-select');
                        truckingVendor.value = String(myData.nama_vendor || '').trim().toUpperCase() === 'CARGO'
                            ? 'CARGO'
                            : myData.nama_vendor;
                        toggleTruckingCargoCost(sectionIndex);
                        if (truckingVendor.value === 'CARGO') {
                            section.querySelector('.trucking-cargo-cost-input').value = formatTruckingAmount(myData.subtotal);
                        }
                        applyTruckingShipSettings(section.closest('.trucking-ship-group'));

                        const kapalSel = section.querySelector('.trucking-kapal-select');
                        if (kapalSel && myData.kapal) {
                            kapalSel.value = myData.kapal;
                        }
                        
                        const voyageSelect = section.querySelector('.trucking-voyage-select');
                        if (myData.kapal) {
                            try {
                                const res = await fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(myData.kapal)}`);
                                const vData = await res.json();
                                voyageSelect.disabled = false;
                                let opt = '<option value="">-- Pilih Voyage --</option>';
                                if (vData && vData.success && vData.voyages) {
                                    vData.voyages.forEach(v => opt += `<option value="${v}">${v}</option>`);
                                }
                                voyageSelect.innerHTML = opt;
                                if (myData.voyage) voyageSelect.value = myData.voyage;
                            } catch(e) {
                                voyageSelect.innerHTML = `<option value="${myData.voyage}">${myData.voyage}</option>`;
                                voyageSelect.value = myData.voyage;
                                voyageSelect.disabled = false;
                            }
                        }
                        
                        if (myData.voyage) {
                            try {
                                await loadBlsForTruckingSection(sectionIndex, myData.voyage);
                            } catch(e) {
                                console.error('Gagal memuat kontainer trucking', e);
                            }
                        }

                        if (section.dataset.truckingUseSavedTotals !== 'true') return;
                        
                        if (myData.no_bl_ids && myData.no_bl_ids.length > 0) {
                            const blDropdown = section.querySelector('.trucking-bl-dropdown');
                            myData.no_bl_ids.forEach(blId => {
                                addBlChipToTruckingSection(sectionIndex, blId, myData.container_adjustments?.[blId] || 0, myData.container_dooring_dates?.[blId] || '');
                                if (blDropdown) {
                                    const opt = blDropdown.querySelector(`.trucking-bl-option[data-id="${blId}"]`);
                                    if (opt) {
                                        opt.classList.add('selected');
                                        opt.classList.add('bg-blue-100');
                                    }
                                }
                            });
                        }
                        
                        applyTruckingShipSettings(section.closest('.trucking-ship-group'));
                    }
                })();
            });
        }

        // 8. LABUH TAMBAT SECTIONS
        if (existingLabuhTambatSections.length > 0) {
            clearAllLabuhTambatSections();
            existingLabuhTambatSections.forEach(myData => {
                (async function() {
                    const section = addLabuhTambatSection();
                    const sectionIndex = section.getAttribute('data-section-index');
                    
                    // Set kapal (don't dispatch change to avoid triggering async voyage reload)
                    const kapalSel = section.querySelector('.kapal-select-labuh-tambat');
                    if (kapalSel && myData.kapal) {
                        kapalSel.value = myData.kapal;
                    }
                    
                    // Load voyages async and set saved value
                    const voyageSelect = section.querySelector('.voyage-select-labuh-tambat');
                    if (myData.kapal) {
                        try {
                            const res = await fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(myData.kapal)}`);
                            const data = await res.json();
                            voyageSelect.disabled = false;
                            let opt = '<option value="">-- Pilih Voyage --</option><option value="DOCK">DOCK</option>';
                            if (data && data.success && data.voyages) {
                                data.voyages.forEach(v => opt += `<option value="${v}">${v}</option>`);
                            }
                            voyageSelect.innerHTML = opt;
                            if (myData.voyage) voyageSelect.value = myData.voyage;
                        } catch(e) {
                            // Fallback: just show saved voyage
                            voyageSelect.innerHTML = `<option value="${myData.voyage}">${myData.voyage}</option>`;
                            voyageSelect.value = myData.voyage;
                            voyageSelect.disabled = false;
                        }
                    }
                    
                    // Set lokasi first, then update vendors
                    if (myData.lokasi) {
                        section.querySelector('.lokasi-select-labuh-tambat').value = myData.lokasi;
                        updateLabuhTambatVendorsForLokasi(sectionIndex, myData.lokasi);
                    }
                    
                    // Set vendor and load types
                    if (myData.vendor) {
                        section.querySelector('.vendor-select-labuh-tambat').value = myData.vendor;
                        loadTypesForLabuhTambatVendor(sectionIndex, myData.vendor);
                    }
                    
                    // Set No. Referensi
                    if (myData.nomor_referensi) section.querySelector('.no-referensi-input-labuh-tambat').value = myData.nomor_referensi;
                    
                    // Set Penerima, Bank, Rekening, Invoice date
                    if (myData.penerima) section.querySelector('.penerima-input-labuh-tambat').value = myData.penerima;
                    if (myData.bank_id) section.querySelector('.bank-select-labuh-tambat').value = myData.bank_id;
                    if (myData.nomor_rekening) section.querySelector('.nomor-rekening-input-labuh-tambat').value = myData.nomor_rekening;
                    if (myData.tanggal_invoice_vendor) section.querySelector('.tanggal-invoice-vendor-input-labuh-tambat').value = myData.tanggal_invoice_vendor;
                    section.querySelector('.adjustment-input-labuh-tambat').value = myData.adjustment || 0;
                    section.querySelector('.adjustment-reason-input-labuh-tambat').value = myData.adjustment_reason || '';
                    if (myData.biaya_materai) {
                        const materaiField = section.querySelector('.biaya-materai-input-labuh-tambat');
                        if (materaiField) materaiField.value = parseInt(myData.biaya_materai).toLocaleString('id-ID');
                    }
                    
                    // Clear default type row and add the saved types
                    const typesList = section.querySelector('.types-list-labuh-tambat');
                    typesList.innerHTML = '';
                    if (myData.types && myData.types.length > 0) {
                        myData.types.forEach(typeItem => {
                            addTypeToLabuhTambatSectionWithValue(sectionIndex, typeItem.type_id, typeItem.type_keterangan, typeItem.is_lumpsum, typeItem.kuantitas, typeItem.harga);
                        });
                    }
                })();
            });
            calculateTotalFromAllLabuhTambatSections();
        }

        // 9. PERIJINAN SECTIONS
        if (existingPerijinanSections.length > 0) {
            clearAllPerijinanSections();
            existingPerijinanSections.forEach(myData => {
                addPerijinanSection(myData);
            });
        }

        // 10. MERATUS SECTIONS
        if (existingMeratusSections.length > 0) {
            if (typeof clearAllMeratusSections === 'function') clearAllMeratusSections();
            existingMeratusSections.forEach(myData => {
                if (typeof addMeratusSection === 'function') addMeratusSection(myData);
            });
        }
        
        // 11. TEMAS SECTIONS
        if (existingTemasSections.length > 0) {
            if (typeof clearAllTemasSections === 'function') clearAllTemasSections();
            existingTemasSections.forEach(myData => {
                if (typeof addTemasSection === 'function') addTemasSection(myData);
            });
        }
        
        // 12. TANTO SECTIONS
        if (existingTantoSections.length > 0) {
            if (typeof clearAllTantoSections === 'function') clearAllTantoSections();
            existingTantoSections.forEach(myData => {
                if (typeof addTantoSection === 'function') addTantoSection(myData);
            });
        }
        
        // 13. NOTA RETUR SECTIONS
        if (existingNotaReturSections.length > 0) {
            if (typeof clearAllNotaReturSections === 'function') clearAllNotaReturSections();
            existingNotaReturSections.forEach(myData => {
                if (typeof addNotaReturSection === 'function') addNotaReturSection(myData);
            });
        }
        
        // 14. UMUM SECTIONS
        if (existingUmumSections && existingUmumSections.length > 0) {
            if (typeof clearAllUmumSections === 'function') clearAllUmumSections();
            existingUmumSections.forEach(myData => {
                if (typeof addUmumSection === 'function') addUmumSection(myData);
            });
        }
        
        // 15. PERLENGKAPAN SECTIONS
        if (existingPerlengkapanSections && existingPerlengkapanSections.length > 0) {
            if (typeof populatePerlengkapanData === 'function') {
                populatePerlengkapanData(existingPerlengkapanSections);
            }
        }
        
        // Reset the flag so future interactions work normally
        window.isEditModeInitializing = false;
    }

    // New helper for TKBM
    window.addBarangToTkbmSectionWithValue = function(sectionIndex, barangId, jumlah) {
        const section = document.querySelector(`[data-tkbm-section-index="${sectionIndex}"]`);
        const container = section.querySelector('.tkbm-barang-container');
        const barangIndex = container.children.length;
        
        // Use TKBM pricelist
        let barangOptions = '<option value="">Pilih Nama Barang</option>';
        pricelistTkbmData.forEach(pricelist => {
            const selected = pricelist.id == barangId ? 'selected' : '';
            barangOptions += `<option value="${pricelist.id}" data-tarif="${pricelist.tarif}" ${selected}>${pricelist.nama_barang}</option>`;
        });
        
        const inputGroup = document.createElement('div');
        inputGroup.className = 'flex items-end gap-2 mb-2';
        inputGroup.innerHTML = `
            <div class="flex-1">
                <select name="tkbm_sections[${sectionIndex}][barang][${barangIndex}][barang_id]" class="tkbm-barang-select-item w-full px-2 py-1.5 border border-gray-300 rounded text-sm focus:ring-2 focus:ring-amber-500" required>
                    ${barangOptions}
                </select>
            </div>
            <div class="w-24">
                <input type="number" step="any" name="tkbm_sections[${sectionIndex}][barang][${barangIndex}][jumlah]" value="${jumlah}" class="tkbm-jumlah-input-item w-full px-2 py-1.5 border border-gray-300 rounded text-sm focus:ring-2 focus:ring-amber-500" placeholder="0" required>
            </div>
            <button type="button" onclick="removeBarangFromTkbmSection(this)" class="px-2 py-1.5 bg-red-500 hover:bg-red-600 text-white rounded text-sm transition">
                <i class="fas fa-trash text-xs"></i>
            </button>
        `;
        
        container.appendChild(inputGroup);
        
        // Event listeners
        const barangSelect = inputGroup.querySelector('.tkbm-barang-select-item');
        const jumlahInput = inputGroup.querySelector('.tkbm-jumlah-input-item');
        
        barangSelect.addEventListener('change', function() {
            calculateTotalFromAllTkbmSections();
        });
        
        jumlahInput.addEventListener('input', function() {
            calculateTotalFromAllTkbmSections();
        });
    };

    // Original Script Follows
