<article class="premi-card overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" data-index="{{ $index }}" data-bpjs-url="{{ route('rekap-premi-abk.bpjs-preview') }}" data-premi-id="{{ ($editing ?? false) ? ($premi['id'] ?? '') : '' }}">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-6 py-4">
        <h2 class="font-bold text-slate-900">{{ ($editing ?? false) ? 'Detail Premi' : 'Premi' }} <span class="premi-number"></span></h2>
        @unless($editing ?? false)
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" class="copy-premi rounded-lg px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50" aria-label="Salin premi"><i class="far fa-copy mr-1" aria-hidden="true"></i>Salin</button>
            <button type="button" class="paste-premi rounded-lg px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Tempel ke premi" disabled><i class="fas fa-paste mr-1" aria-hidden="true"></i>Tempel</button>
            <button type="button" class="remove-premi rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 disabled:cursor-not-allowed disabled:opacity-40" aria-label="Hapus premi"><i class="fas fa-trash mr-1" aria-hidden="true"></i>Hapus</button>
        </div>
        @endunless
    </div>
        <section class="border-b border-slate-200 p-6 sm:p-8" aria-labelledby="penerima-title-{{ $index }}">
        <h2 id="penerima-title-{{ $index }}" class="text-base font-bold text-slate-900">1. Penerima premi</h2>
        <p class="mt-1 mb-5 text-sm text-slate-500">Pilih ABK untuk mengisi NIK dan bagian secara otomatis.</p>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="premi-{{ $index }}-karyawan_id" class="mb-1 block text-sm font-medium text-slate-700">Nama ABK *</label>
                <select id="premi-{{ $index }}-karyawan_id" data-field="karyawan_id" name="premis[{{ $index }}][karyawan_id]" required class="w-full rounded-lg border-slate-300 text-sm">
                    <option value="">-- Pilih ABK --</option>
                    @foreach($abks as $abk)
                        <option value="{{ $abk->id }}" data-nik="{{ $abk->nik }}" data-nama="{{ $abk->nama_lengkap }}" data-pekerjaan="{{ $abk->pekerjaan }}" @selected(($premi['karyawan_id'] ?? '') == $abk->id)>{{ $abk->nik }} - {{ $abk->nama_lengkap }}</option>
                    @endforeach
                </select>
                @if($abks->isEmpty())<p class="mt-1 text-sm text-amber-700">Belum ada karyawan ABK aktif. Lengkapi data karyawan terlebih dahulu.</p>@endif
                @error("premis.$index.karyawan_id")<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="premi-{{ $index }}-nik" class="mb-1 block text-sm font-medium text-slate-700">NIK</label>
                <input id="premi-{{ $index }}-nik" data-field="nik" type="text" readonly class="w-full rounded-lg border-slate-300 bg-slate-50 text-sm" placeholder="Otomatis mengikuti ABK">
            </div>
            <div>
                <label for="premi-{{ $index }}-bagian" class="mb-1 block text-sm font-medium text-slate-700">Bagian</label>
                <input id="premi-{{ $index }}-bagian" data-field="bagian" type="text" readonly class="w-full rounded-lg border-slate-300 bg-slate-50 text-sm" placeholder="Otomatis mengikuti pekerjaan ABK">
            </div>
        </div>
        </section>
        <section class="p-6 sm:p-8" aria-labelledby="premi-title-{{ $index }}">
        <h2 id="premi-title-{{ $index }}" class="text-base font-bold text-slate-900">2. Premi &amp; dokumen pelayaran</h2>
        <p class="mt-1 mb-5 text-sm text-slate-500">Masukkan nominal dalam rupiah dan referensi dokumen premi.</p>
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div>
                <label for="premi-{{ $index }}-jumlah" class="mb-1 block text-sm font-medium text-slate-700">Jumlah premi (Rp) *</label>
                <input id="premi-{{ $index }}-jumlah" data-field="jumlah" name="premis[{{ $index }}][jumlah]" type="number" min="0.01" max="9999999999999.99" step="0.01" value="{{ $premi['jumlah'] ?? '' }}" placeholder="Contoh: 125000.50" required class="w-full rounded-lg border-slate-300 text-sm">
                @error("premis.$index.jumlah")<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="premi-{{ $index }}-tanggal" class="mb-1 block text-sm font-medium text-slate-700">Tanggal premi *</label>
                <input id="premi-{{ $index }}-tanggal" data-field="tanggal" name="premis[{{ $index }}][tanggal]" type="date" value="{{ $premi['tanggal'] ?? now()->format('Y-m-d') }}" required class="w-full rounded-lg border-slate-300 text-sm">
                @error("premis.$index.tanggal")<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="premi-{{ $index }}-no_kbj" class="mb-1 block text-sm font-medium text-slate-700">Nomor KBJ (opsional)</label>
                <input id="premi-{{ $index }}-no_kbj" data-field="no_kbj" name="premis[{{ $index }}][no_kbj]" value="{{ $premi['no_kbj'] ?? '' }}" placeholder="Contoh: KBJ-001" maxlength="100" class="w-full rounded-lg border-slate-300 text-sm">
                @error("premis.$index.no_kbj")<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="premi-{{ $index }}-nama_kapal" class="mb-1 block text-sm font-medium text-slate-700">Nama kapal <span class="text-red-600">*</span></label>
                <input id="premi-{{ $index }}-nama_kapal" data-field="nama_kapal" name="premis[{{ $index }}][nama_kapal]" type="text" value="{{ $premi['nama_kapal'] ?? '' }}" required maxlength="255" placeholder="Contoh: KM. Alexindo Jaya" class="w-full rounded-lg border-slate-300 text-sm" aria-describedby="kapal-help-{{ $index }}">
                <p id="kapal-help-{{ $index }}" class="mt-2 text-xs text-slate-500">Ketik nama kapal sesuai dokumen KBJ.</p>
                @error("premis.$index.nama_kapal")<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="premi-{{ $index }}-masa" class="mb-1 block text-sm font-medium text-slate-700">Masa (bulan)</label>
                <input id="premi-{{ $index }}-masa" data-field="masa" type="text" readonly placeholder="Otomatis dari tanggal premi" class="w-full rounded-lg border-slate-300 bg-slate-50 text-sm">
            </div>
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 md:col-span-2">
                <input type="hidden" name="premis[{{ $index }}][bpjs_tk_aktif]" value="0">
                <label class="flex items-center gap-2 text-sm font-semibold text-slate-800" for="bpjs-{{ $index }}">
                    <input id="bpjs-{{ $index }}" type="checkbox" data-field="bpjs_tk_aktif" name="premis[{{ $index }}][bpjs_tk_aktif]" value="1" @checked($premi['bpjs_tk_aktif'] ?? false) class="rounded border-slate-300 text-blue-600">Aktifkan potongan BPJS TK
                </label>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">Nominal mengikuti DPP dan Master Rumus BPJS karyawan. Jika master belum tersedia, gunakan tanggungan karyawan pada pranota BPJS terbaru sampai tanggal premi. Potongan hanya diterapkan jika diaktifkan.</p>
                <p class="mt-2 text-sm font-semibold text-slate-700">Nominal BPJS TK tersedia: <span data-bpjs-available>Memuat...</span></p>
                <p data-bpjs-status role="status" aria-live="polite" class="mt-2 text-xs text-slate-600"></p>
                @error("premis.$index.bpjs_tk_aktif")<p role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                <div class="mt-3 grid gap-3 sm:grid-cols-3 text-sm">
                    <div>Premi bruto<p data-bpjs-bruto class="mt-1 font-semibold">Rp 0,00</p></div>
                    <div>Potongan BPJS TK<p data-bpjs-potongan class="mt-1 font-semibold">Rp 0,00</p></div>
                    <div>Premi bersih<p data-bpjs-netto class="mt-1 font-bold text-blue-800">Rp 0,00</p></div>
                </div>
            </div>
            <div class="md:col-span-2">
                <label for="premi-{{ $index }}-keterangan" class="mb-1 block text-sm font-medium text-slate-700">Keterangan (opsional)</label>
                <textarea id="premi-{{ $index }}-keterangan" data-field="keterangan" name="premis[{{ $index }}][keterangan]" rows="3" maxlength="2000" placeholder="Tambahkan catatan jika diperlukan" class="w-full rounded-lg border-slate-300 text-sm">{{ $premi['keterangan'] ?? '' }}</textarea>
                @error("premis.$index.keterangan")<p role="alert" class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>
        </section>
</article>
