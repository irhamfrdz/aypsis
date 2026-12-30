<section class="mb-6 rounded-xl border border-blue-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="clipboard-title">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 id="clipboard-title" class="font-bold text-slate-900"><i class="fas fa-paste mr-2 text-blue-600" aria-hidden="true"></i>Tempel Data dari Excel</h2>
            <p class="mt-1 text-sm text-slate-500">Salin beberapa baris dari Excel, lalu tekan Ctrl+V pada kolom di bawah.</p>
        </div>
        <button id="copy-premi-format" type="button" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"><i class="far fa-copy mr-1" aria-hidden="true"></i>Salin Format Excel</button>
    </div>
    <p id="clipboard-help" class="mt-4 rounded-lg bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
        Urutan kolom: <strong>NIK/Nama ABK &rarr; Jumlah &rarr; Tanggal &rarr; No. KBJ &rarr; Kapal &rarr; Keterangan</strong>.<br>
        Format Excel dengan <strong>Jabatan setelah Nama ABK</strong> juga diterima. Pada format ini, penanda angka di akhir baris boleh disertakan dan tidak disimpan.<br>
        Contoh jumlah: <strong>125000</strong> atau <strong>Rp 125.000,50</strong>. Tanggal: <strong>28/12/2026</strong>, <strong>2026-12-28</strong>, atau <strong>30 Dec 26</strong> (tahun 2026).
        Nomor KBJ dan Keterangan boleh kosong. Tetap sertakan kolom No. KBJ saat menyalin dari Excel. Gunakan NIK jika terdapat nama ABK yang sama. Maksimal 50 premi termasuk isian yang sudah ada.
    </p>
    <div id="copy-format-fallback" class="mt-3 hidden">
        <label for="premi-format-text" class="mb-1 block text-xs text-slate-600">Salin judul kolom ini dengan Ctrl+C, lalu tempel ke Excel.</label>
        <textarea id="premi-format-text" readonly rows="2" class="w-full rounded-lg border-slate-300 text-xs"></textarea>
    </div>
    <label for="premi-paste-input" class="mt-4 mb-2 block text-sm font-medium text-slate-700">Data dari Excel</label>
    <textarea id="premi-paste-input" rows="4" maxlength="200000" spellcheck="false" aria-describedby="clipboard-help" placeholder="Klik di sini, lalu tempel baris data yang disalin dari Excel..." class="w-full rounded-lg border-slate-300 font-mono text-xs focus:border-blue-500 focus:ring-blue-500"></textarea>
    <p id="clipboard-status" role="status" aria-live="polite" class="mt-2 text-sm text-slate-600">Pratinjau akan muncul setelah data ditempel.</p>
    <div id="clipboard-preview" class="mt-4 hidden">
        <h3 class="mb-2 text-sm font-semibold text-slate-800">Periksa data sebelum dimasukkan</h3>
        <div class="max-h-80 overflow-auto rounded-lg border border-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <caption class="sr-only">Pratinjau premi yang ditempel dari Excel</caption>
                <thead class="sticky top-0 bg-slate-50 text-left text-slate-600">
                    <tr>@foreach(['Baris', 'ABK / NIK', 'Jumlah', 'Tanggal', 'No. KBJ', 'Kapal', 'Keterangan', 'Hasil pemeriksaan'] as $heading)<th scope="col" class="whitespace-nowrap px-3 py-3 font-semibold">{{ $heading }}</th>@endforeach</tr>
                </thead>
                <tbody id="clipboard-preview-body" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-2">
        <button id="apply-premi-paste" type="button" disabled class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-40">Masukkan ke Formulir</button>
        <button id="clear-premi-paste" type="button" class="rounded-lg px-4 py-2 text-sm text-slate-600 hover:bg-slate-100">Bersihkan Tempelan</button>
    </div>
    <p class="mt-3 text-xs text-slate-500">Data tempelan ditambahkan ke isian premi. Setelah diperiksa, klik Simpan Semua Premi untuk menyimpan.</p>
</section>
