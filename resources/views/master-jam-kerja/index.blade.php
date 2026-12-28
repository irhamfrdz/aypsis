@extends('layouts.app')

@section('title', 'Kelola Jam Kerja')
@section('page_title', 'Kelola Jam Kerja')

@push('styles')
    <style>
        .working-hours-page { color: #334155; }
        .working-hours-page label { font-size: 13px; text-transform: none; letter-spacing: normal; line-height: 1.5; }
        .working-hours-page input:not([type="checkbox"]), .working-hours-page select { min-width: 0; min-height: 44px; font-size: 14px; border-radius: 8px; }
        .working-hours-page input[type="time"] { font-variant-numeric: tabular-nums; }
        .working-hours-page input:disabled { background: #f1f5f9; color: #64748b; cursor: not-allowed; }
        .wh-page-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 24px; padding: 20px 24px; background: white; border: 1px solid #e2e8f0; border-radius: 12px; }
        .wh-list-section { display: flex; flex-direction: column; gap: 16px; }
        .wh-card { padding: 24px; border: 1px solid #e2e8f0; border-radius: 12px; background: white; box-shadow: 0 1px 2px rgb(15 23 42 / 3%); }
        .wh-edit-button { display: inline-flex; align-items: center; gap: 8px; min-height: 40px; padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 8px; color: #334155; font-size: 13px; font-weight: 600; background: white; }
        .wh-edit-button:hover { border-color: #93c5fd; color: #1d4ed8; background: #eff6ff; }
        .wh-section { margin-top: 16px; padding: 16px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; }
        .wh-section > div + div { margin-top: 12px; }
        .wh-section-title { margin-bottom: 12px; color: #0f172a; font-size: 14px; font-weight: 600; }
        .wh-dialog { width: min(640px, calc(100vw - 32px)); max-height: calc(100dvh - 32px); padding: 0; border: 0; border-radius: 14px; color: #334155; box-shadow: 0 20px 60px rgb(15 23 42 / 20%); }
        .wh-dialog::backdrop { background: rgb(15 23 42 / 45%); }
        .wh-dialog-header { position: sticky; top: 0; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px; background: white; border-bottom: 1px solid #e2e8f0; }
        .wh-schedule-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 20px; }
        .wh-time-panel { padding: 16px 18px; border-radius: 10px; border: 1px solid #e2e8f0; background: #f8fafc; }
        .wh-time-panel h5 { font-size: 13px; font-weight: 600; color: #475569; margin-bottom: 16px; }
        .wh-time-panel dl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .wh-time-panel dt { color: #64748b; font-size: 12px; margin-bottom: 4px; }
        .wh-time-panel dd { color: #0f172a; font-weight: 600; font-size: 24px; font-variant-numeric: tabular-nums; line-height: 1.4; overflow-wrap: anywhere; }
        .wh-time-panel small { display: block; color: #64748b; font-size: 12px; margin-top: 10px; }
        .wh-time-panel.wh-overtime { background: #f0f7ff; border-color: #dbeafe; }
        .wh-rules { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin: 12px 0 20px; padding: 16px; border: 1px solid #edf0f4; border-radius: 10px; }
        .wh-rules dt { font-size: 12px; color: #64748b; margin-bottom: 5px; }
        .wh-rules dd { font-size: 13px; font-weight: 600; color: #334155; line-height: 1.6; }
        .wh-rules small { display: block; font-size: 12px; color: #64748b; font-weight: 400; }
        .wh-department { min-height: 64px; padding: 14px 4px; gap: 12px; }
        .wh-department .wh-rules { margin-bottom: 0; padding: 0; border: 0; }
        .wh-department button { min-height: 36px; padding: 8px 10px; font-size: 12px; font-weight: 500; }
        .wh-department-list { max-height: 280px; overflow-y: auto; padding-right: 8px; scrollbar-width: thin; scrollbar-color: #cbd5e1 #f8fafc; scrollbar-gutter: stable; }
        .wh-department-list::-webkit-scrollbar { width: 6px; }
        .wh-department-list::-webkit-scrollbar-track { background: #f8fafc; }
        .wh-department-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; }
        .wh-department-list:focus-visible, .wh-edit-button:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; border-radius: 8px; }
        @media (max-width: 900px) { .wh-rules { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 640px) {
            .wh-page-header, .wh-card { padding: 16px; }
            .wh-schedule-grid { grid-template-columns: 1fr; }
            .wh-time-panel dd { font-size: 22px; }
            .wh-section { padding: 12px; }
            .wh-rules { gap: 12px; padding: 12px; }
            .wh-department-list { max-height: 320px; }
        }
    </style>
@endpush

@section('content')
<div class="working-hours-page">
<!-- Page Header Card -->
<div class="wh-page-header">
    <div>
    <h1 class="text-xl font-bold text-gray-900 leading-tight">Kelola Jam Kerja</h1>
    <p class="text-sm text-gray-600 mt-2">Atur jam kerja dan toleransi keterlambatan berdasarkan departemen karyawan.</p>
    </div>
    <button type="button" id="add-shift-btn" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Data</button>
</div>

<dialog id="shift-dialog" class="wh-dialog" aria-labelledby="form-title">
    <div class="wh-dialog-header">
        <h3 id="form-title" class="text-base font-bold text-gray-900">Tambah Jam Kerja Departemen</h3>
        <button type="button" id="close-shift-btn" aria-label="Tutup form" class="rounded-lg px-3 py-2 text-gray-600 hover:bg-gray-100"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    </div>
    <div class="p-5">
            <form id="shift-form" class="space-y-5">
                <input type="hidden" id="shift-id" value="">
                <div id="group-edit-info" class="hidden rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-900">
                    <p class="font-semibold">Perubahan jam berlaku untuk:</p>
                    <p id="group-departments" class="mt-1"></p>
                    <label class="mt-3 flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" id="apply-department-rules" class="w-4 h-4 rounded border-gray-300"> Samakan aturan semua departemen
                    </label>
                    <p class="mt-1 text-xs">Jika tidak dicentang, toleransi, batas absen, jenis jadwal, dan status tiap departemen tetap seperti sebelumnya.</p>
                </div>
                
                <div>
                    <label for="departemen" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Departemen Karyawan</label>
                    <select id="departemen" required
                        class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                        <option value="">Memuat departemen...</option>
                    </select>
                </div>
                
                <div class="wh-section">
                    <h4 class="wh-section-title">Hari biasa</h4>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jam Masuk</label>
                        <input type="time" id="jam-masuk" required
                            class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jam Keluar</label>
                        <input type="time" id="jam-keluar" required
                            class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Toleransi Keterlambatan</label>
                    <div class="flex items-center gap-2">
                        <input type="number" id="toleransi" min="0" value="0" required
                            class="flex-1 bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                        <span class="text-xs text-gray-500 font-bold bg-gray-50 border border-gray-300 px-3 py-2.5 rounded-md">MENIT</span>
                    </div>
                </div>
                </div>

                <div class="wh-section space-y-3">
                    <h4 class="wh-section-title">Hari Sabtu <span class="text-xs font-normal text-gray-500">(opsional)</span></h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="jam-masuk-sabtu" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jam Masuk</label>
                            <input type="time" id="jam-masuk-sabtu"
                                class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                        </div>
                        <div>
                            <label for="jam-keluar-sabtu" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jam Keluar</label>
                            <input type="time" id="jam-keluar-sabtu"
                                class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                        </div>
                    </div>
                    <div>
                        <label for="toleransi-sabtu" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Toleransi Keterlambatan</label>
                        <div class="flex items-center gap-2">
                            <input type="number" id="toleransi-sabtu" min="0" value="0"
                                class="flex-1 bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition">
                            <span class="text-xs text-gray-500 font-bold bg-white border border-gray-300 px-3 py-2.5 rounded-md">MENIT</span>
                        </div>
                    </div>
                </div>
                


                <div class="wh-section space-y-3">
                    <h4 class="wh-section-title">Lembur <span class="text-xs font-normal text-gray-500">(opsional)</span></h4>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="jam-lembur-mulai" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jam Mulai Lembur</label>
                            <input type="time" id="jam-lembur-mulai" class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="jam-lembur-pulang" class="block text-xs font-semibold text-gray-700 uppercase tracking-wider mb-1">Jam Pulang Lembur</label>
                            <input type="time" id="jam-lembur-pulang" class="w-full bg-white border border-gray-300 rounded-md px-3 py-2 text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500">
                        </div>
                    </div>
                    <label class="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 cursor-pointer text-sm font-semibold text-gray-800">
                        <input type="checkbox" id="lembur-sampai-selesai" class="w-4 h-4 text-blue-600 border-gray-300 rounded"> <span>s/d selesai<span class="block text-xs font-normal text-gray-600">Centang jika jam pulang lembur belum ditentukan.</span></span>
                    </label>
                    <p class="text-xs text-gray-500">Isi jam mulai dan jam pulang, atau pilih s/d selesai. Jika melewati tengah malam, jam pulang berlaku pada hari berikutnya.</p>
                </div>

                <div class="wh-section">
                    <label for="absen-masuk-lebih-awal" class="block text-sm font-semibold text-gray-700 mb-2">Boleh Absen Masuk Lebih Awal</label>
                    <div class="flex items-center gap-2">
                        <input type="number" id="absen-masuk-lebih-awal" min="0" max="1439" step="1" value="60" required aria-describedby="early-checkin-help" class="w-full border border-gray-300 px-3 py-2">
                        <span class="text-sm text-gray-600">menit</span>
                    </div>
                    <p id="early-checkin-help" class="mt-2 text-xs text-gray-600">Berlaku untuk hari biasa dan Sabtu. Contoh: 60 menit sebelum jadwal masuk 09.00 berarti mulai 08.00.</p>
                </div>

                <div class="wh-section space-y-3">
                    <label for="absen-pulang-lebih-lambat" class="block text-sm font-semibold text-gray-700">Batas Absen Pulang Lebih Lambat (menit)</label>
                    <input type="number" id="absen-pulang-lebih-lambat" min="0" max="1439" step="1" value="60" required class="w-full border border-gray-300 px-3 py-2">
                    <p class="text-xs text-gray-600">Contoh: pulang 17.00 + 60 menit = batas pulang reguler 18.00. Melewati batas ini tidak otomatis menjadi lembur.</p>
                    <label for="jenis-jadwal" class="block text-sm font-semibold text-gray-700">Jenis Jadwal</label>
                    <select id="jenis-jadwal" class="w-full border border-gray-300 px-3 py-2">
                        <option value="tetap">Tetap - hitung keterlambatan sesuai jadwal</option>
                        <option value="fleksibel">Fleksibel - tanpa penilaian terlambat/pulang cepat</option>
                    </select>
                </div>

                <div class="flex items-center gap-2 py-1">
                    <input type="checkbox" id="is-active" checked value="1"
                        class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500 cursor-pointer">
                    <label for="is-active" class="text-xs font-semibold text-gray-700 select-none cursor-pointer">Status Aktif (Digunakan)</label>
                </div>

                <div class="flex gap-2 pt-1">
                    <button type="button" id="cancel-edit-btn" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 rounded-md text-sm transition">
                        Batal
                    </button>
                    <button type="submit" class="flex-[2] bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 rounded-md text-sm transition shadow-sm">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
    </div>
</dialog>

<div class="wh-list-section">
        <div class="flex flex-wrap gap-3 justify-between items-center mb-2 pb-2 border-b border-gray-100">
            <h3 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                <span class="text-blue-600"><i class="fa-solid fa-list"></i></span> Kelompok Jam Kerja
            </h3>
            <span id="shift-count-badge" class="bg-blue-50 text-blue-700 text-xs px-2.5 py-0.5 rounded-full border border-blue-200 font-semibold">0 Departemen</span>
        </div>

        <p class="text-sm text-gray-600">Kelola jadwal bersama untuk beberapa departemen dalam satu tempat.</p>

        <div id="shifts-list" class="space-y-5" aria-live="polite">
            <p class="py-8 text-center text-gray-500" role="status">Memuat data jam kerja...</p>
        </div>

        <!-- Empty State -->
        <div id="empty-state" class="hidden text-center py-12 flex flex-col items-center justify-center">
            <div class="w-12 h-12 rounded-full bg-slate-50 border border-gray-200 flex items-center justify-center text-xl mb-3">
                📭
            </div>
            <h4 class="text-xs font-bold text-gray-800">Belum ada pengaturan departemen</h4>
            <p class="text-[11px] text-gray-500 mt-1">Tambahkan departemen beserta jam kerja dan toleransi keterlambatannya.</p>
        </div>
</div>

<!-- Toast Notification -->
<div id="toast-notif" class="fixed bottom-5 right-5 z-[1000] transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none">
    <div id="toast-content" class="bg-white border px-4 py-3 rounded-lg shadow-xl flex items-center gap-3">
        <span id="toast-icon"></span>
        <span id="toast-text" class="text-xs font-semibold text-gray-800"></span>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
    const API_BASE_URL = "{{ url('') }}";
    let shiftsData = [];
    let editingGroupIds = [];

    function scheduleTime(value) {
        return value ? String(value).substring(0, 5) : '';
    }

    function groupShifts(items) {
        const groups = new Map();
        items.forEach(item => {
            const key = JSON.stringify([
                item.jam_masuk, item.jam_keluar,
                item.jam_masuk_sabtu, item.jam_keluar_sabtu,
                item.jam_lembur_mulai, item.jam_lembur_pulang
            ].map(scheduleTime).concat(Number(item.lembur_sampai_selesai ?? 0)));
            if (!groups.has(key)) groups.set(key, []);
            groups.get(key).push(item);
        });
        return [...groups.values()];
    }

    function escapeHtml(value) {
        const element = document.createElement('span');
        element.textContent = value;
        return element.innerHTML.replaceAll('"', '&quot;').replaceAll("'", '&#39;');
    }

    function earlyCheckinTime(time, minutes) {
        if (!time) return 'Belum diatur';
        const [hours, mins] = scheduleTime(time).split(':').map(Number);
        const total = hours * 60 + mins - Number(minutes);
        const clock = (total + 1440) % 1440;
        return `${String(Math.floor(clock / 60)).padStart(2, '0')}:${String(clock % 60).padStart(2, '0')}${total < 0 ? ' (hari sebelumnya)' : ''}`;
    }

    function renderDepartmentRules(item) {
        return `<dl class="wh-rules">
            <div><dt>Jenis jadwal</dt><dd>${item.jenis_jadwal === 'fleksibel' ? 'Fleksibel' : 'Tetap'}</dd></div>
            <div><dt>Masuk lebih awal</dt><dd>${Number(item.absen_masuk_lebih_awal_menit ?? 60)} menit<small>Hari biasa ${earlyCheckinTime(item.jam_masuk, item.absen_masuk_lebih_awal_menit ?? 60)} / Sabtu ${earlyCheckinTime(item.jam_masuk_sabtu, item.absen_masuk_lebih_awal_menit ?? 60)}</small></dd></div>
            <div><dt>Batas pulang tambahan</dt><dd>${Number(item.absen_pulang_lebih_lambat_menit ?? 60)} menit</dd></div>
            <div><dt>Toleransi terlambat</dt><dd>${Number(item.toleransi_keterlambatan ?? 0)} menit<small>Sabtu ${Number(item.toleransi_keterlambatan_sabtu ?? 0)} menit</small></dd></div>
        </dl>`;
    }

    function renderTimePanel(title, startLabel, start, endLabel, end, untilFinished = false, overtime = false) {
        const nextDay = !untilFinished && start && end && scheduleTime(end) < scheduleTime(start);
        return `<section class="wh-time-panel ${overtime ? 'wh-overtime' : ''}">
            <h5>${title}</h5>
            <dl><div><dt>${startLabel}</dt><dd>${scheduleTime(start) || 'Belum diatur'}</dd></div>
                <div><dt>${endLabel}</dt><dd>${untilFinished ? 's/d selesai' : (scheduleTime(end) || 'Belum diatur')}</dd></div></dl>
            ${nextDay ? '<small>Pulang hari berikutnya</small>' : ''}
        </section>`;
    }

    const shiftDialog = document.getElementById('shift-dialog');
    document.getElementById('add-shift-btn').addEventListener('click', () => {
        resetForm();
        shiftDialog.showModal();
        document.getElementById('departemen').focus();
    });
    document.getElementById('close-shift-btn').addEventListener('click', () => shiftDialog.close());
    shiftDialog.addEventListener('close', resetForm);

    function syncOvertimeEnd() {
        const untilFinished = document.getElementById('lembur-sampai-selesai').checked;
        const endInput = document.getElementById('jam-lembur-pulang');
        endInput.disabled = untilFinished;
        if (untilFinished) endInput.value = '';
        endInput.closest('div').style.opacity = untilFinished ? '0.6' : '1';
    }

    document.getElementById('lembur-sampai-selesai').addEventListener('change', syncOvertimeEnd);

    async function loadDepartments() {
        const departmentSelect = document.getElementById('departemen');

        try {
            const response = await fetch(`${API_BASE_URL}/api/working-hours/departments`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Gagal mengambil data departemen.');

            const departments = await response.json();
            departmentSelect.innerHTML = '';

            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = departments.length ? 'Pilih departemen karyawan' : 'Belum ada data departemen';
            departmentSelect.appendChild(placeholder);

            departments.forEach(department => {
                const option = document.createElement('option');
                option.value = department;
                option.textContent = department;
                departmentSelect.appendChild(option);
            });
        } catch (err) {
            departmentSelect.innerHTML = '<option value="">Departemen gagal dimuat</option>';
            showToast('❌', 'Gagal memuat pilihan departemen karyawan.', 'rose');
        }
    }

    async function loadShifts() {
        const container = document.getElementById('shifts-list');
        const emptyState = document.getElementById('empty-state');
        const countBadge = document.getElementById('shift-count-badge');
        
        try {
            const response = await fetch(`${API_BASE_URL}/api/working-hours`, {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Gagal mengambil data.');
            
            shiftsData = await response.json();
            const groups = groupShifts(shiftsData);
            countBadge.innerText = `${groups.length} Jadwal / ${shiftsData.length} Departemen`;

            if (shiftsData.length === 0) {
                container.innerHTML = '';
                emptyState.classList.remove('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            
            container.innerHTML = groups.map((items, groupIndex) => {
                const schedule = items[0];
                const sameRules = new Set(items.map(item => JSON.stringify([
                    item.jenis_jadwal ?? 'tetap', Number(item.absen_masuk_lebih_awal_menit ?? 60),
                    Number(item.absen_pulang_lebih_lambat_menit ?? 60),
                    Number(item.toleransi_keterlambatan ?? 0), Number(item.toleransi_keterlambatan_sabtu ?? 0)
                ]))).size === 1;
                const departments = items.map(item => {
                    const active = Number(item.is_active) === 1;
                    return `
                        <div class="wh-department flex flex-wrap items-center justify-between" id="shift-card-${Number(item.id)}">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-semibold text-gray-800 break-words">${escapeHtml(item.departemen)}</h4>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-gray-50 text-gray-600 border border-gray-200'}">${active ? 'Aktif' : 'Nonaktif'}</span>
                                </div>
                                ${sameRules ? '' : renderDepartmentRules(item)}
                            </div>
                            <div class="flex gap-2">
                                <button onclick="deleteShift(${Number(item.id)})" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-md transition" title="Hapus departemen" aria-label="Hapus ${escapeHtml(item.departemen)}">
                                    <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
                                </button>
                            </div>
                        </div>`;
                }).join('');

                return `
                    <div class="wh-card">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <h4 class="text-base font-bold text-gray-900">Jadwal ${String(groupIndex + 1).padStart(2, '0')}</h4>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">${items.length} Departemen</span>
                                <button type="button" onclick="editGroup(${Number(schedule.id)})" class="wh-edit-button"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Jadwal</button>
                            </div>
                        </div>
                        <div class="wh-schedule-grid">
                            ${renderTimePanel('Hari biasa', 'Masuk', schedule.jam_masuk, 'Pulang', schedule.jam_keluar)}
                            ${renderTimePanel('Hari Sabtu', 'Masuk', schedule.jam_masuk_sabtu, 'Pulang', schedule.jam_keluar_sabtu)}
                            ${renderTimePanel('Lembur', 'Mulai', schedule.jam_lembur_mulai, 'Pulang', schedule.jam_lembur_pulang, Number(schedule.lembur_sampai_selesai) === 1, true)}
                        </div>
                        ${sameRules ? renderDepartmentRules(schedule) : ''}
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <p id="department-heading-${Number(schedule.id)}" class="text-xs font-semibold uppercase tracking-wider text-gray-500">Departemen yang menggunakan jadwal ini</p>
                            ${items.length > 4 || (!sameRules && items.length > 1) ? '<span class="text-xs text-slate-500"><i class="fa-solid fa-arrows-up-down" aria-hidden="true"></i> Gulir untuk melihat departemen lainnya</span>' : ''}
                        </div>
                        <div class="wh-department-list divide-y divide-gray-100 border-t border-gray-100" tabindex="0" role="region" aria-labelledby="department-heading-${Number(schedule.id)}">${departments}</div>
                    </div>`;
            }).join('');
        } catch (err) {
            showToast('❌', 'Gagal memuat pengaturan jam kerja departemen.', 'rose');
        }
    }

    document.getElementById('shift-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const id = document.getElementById('shift-id').value;
        const departemen = document.getElementById('departemen').value.trim();
        const jam_masuk = document.getElementById('jam-masuk').value;
        const jam_keluar = document.getElementById('jam-keluar').value;
        const jam_masuk_sabtu = document.getElementById('jam-masuk-sabtu').value || null;
        const jam_keluar_sabtu = document.getElementById('jam-keluar-sabtu').value || null;
        const toleransi_keterlambatan_sabtu = document.getElementById('toleransi-sabtu').value || 0;
        const toleransi_keterlambatan = document.getElementById('toleransi').value;
        const is_active = document.getElementById('is-active').checked ? 1 : 0;

        const jam_lembur_mulai = document.getElementById('jam-lembur-mulai').value || null;
        const lembur_sampai_selesai = document.getElementById('lembur-sampai-selesai').checked;
        const jam_lembur_pulang = lembur_sampai_selesai ? null : (document.getElementById('jam-lembur-pulang').value || null);
        if ((lembur_sampai_selesai && !jam_lembur_mulai) || (!lembur_sampai_selesai && Boolean(jam_lembur_mulai) !== Boolean(jam_lembur_pulang))) {
            showToast('', 'Isi jam mulai lembur dan pilih jam pulang atau s/d selesai.', 'rose');
            return;
        }

        const absen_masuk_lebih_awal_menit = Number(document.getElementById('absen-masuk-lebih-awal').value);
        const absen_pulang_lebih_lambat_menit = Number(document.getElementById('absen-pulang-lebih-lambat').value);
        const jenis_jadwal = document.getElementById('jenis-jadwal').value;
        const payload = { absen_pulang_lebih_lambat_menit, jenis_jadwal, absen_masuk_lebih_awal_menit, lembur_sampai_selesai, jam_lembur_mulai, jam_lembur_pulang, departemen, jam_masuk, jam_keluar, toleransi_keterlambatan, jam_masuk_sabtu, jam_keluar_sabtu, toleransi_keterlambatan_sabtu, is_active };
        
        try {
            let response;
            if (editingGroupIds.length) {
                response = await fetch(`${API_BASE_URL}/api/working-hours/group`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ ...payload, ids: editingGroupIds, apply_department_rules: document.getElementById('apply-department-rules').checked })
                });
            } else if (id) {
                response = await fetch(`${API_BASE_URL}/api/working-hours/${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
            } else {
                response = await fetch(`${API_BASE_URL}/api/working-hours`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
            }
            
            const resData = await response.json();
            if (!response.ok) throw new Error(resData.message || resData.error || 'Gagal menyimpan pengaturan jam kerja.');

            showToast('✅', id ? 'Pengaturan departemen berhasil diperbarui.' : 'Pengaturan departemen berhasil ditambahkan.', 'emerald');
            shiftDialog.close();
            resetForm();
            loadShifts();
        } catch (err) {
            showToast('❌', err.message, 'rose');
        }
    });

    function syncGroupRules() {
        const grouped = editingGroupIds.length > 0;
        const lockRules = grouped && !document.getElementById('apply-department-rules').checked;
        document.getElementById('group-edit-info').classList.toggle('hidden', !grouped);
        const departmentSelect = document.getElementById('departemen');
        departmentSelect.disabled = grouped;
        departmentSelect.parentElement.classList.toggle('hidden', grouped);
        ['toleransi', 'toleransi-sabtu', 'absen-masuk-lebih-awal', 'absen-pulang-lebih-lambat', 'jenis-jadwal', 'is-active'].forEach(id => {
            document.getElementById(id).disabled = lockRules;
        });
    }

    document.getElementById('apply-department-rules').addEventListener('change', syncGroupRules);

    function editGroup(id) {
        const items = groupShifts(shiftsData).find(group => group.some(item => Number(item.id) === Number(id)));
        if (!items) return;
        resetForm();
        editShift(items[0].id);
        editingGroupIds = items.map(item => Number(item.id));
        document.getElementById('apply-department-rules').checked = items.length === 1;
        document.getElementById('group-departments').textContent = items.map(item => item.departemen).join(', ');
        document.getElementById('form-title').textContent = `Edit Jadwal - ${items.length} Departemen`;
        syncGroupRules();
        document.getElementById('jam-masuk').focus();
    }

    function editShift(id) {
        const item = shiftsData.find(s => s.id === id);
        if (!item) return;

        document.getElementById('jam-lembur-mulai').value = scheduleTime(item.jam_lembur_mulai);
        document.getElementById('jam-lembur-pulang').value = scheduleTime(item.jam_lembur_pulang);
        document.getElementById('lembur-sampai-selesai').checked = Number(item.lembur_sampai_selesai) === 1;
        syncOvertimeEnd();
        document.getElementById('absen-masuk-lebih-awal').value = item.absen_masuk_lebih_awal_menit ?? 60;
        document.getElementById('absen-pulang-lebih-lambat').value = item.absen_pulang_lebih_lambat_menit ?? 60;
        document.getElementById('jenis-jadwal').value = item.jenis_jadwal ?? 'tetap';
        document.getElementById('shift-id').value = item.id;
        document.getElementById('departemen').value = item.departemen;
        document.getElementById('jam-masuk').value = item.jam_masuk.substring(0, 5);
        document.getElementById('jam-keluar').value = item.jam_keluar.substring(0, 5);
        document.getElementById('jam-masuk-sabtu').value = item.jam_masuk_sabtu ? item.jam_masuk_sabtu.substring(0, 5) : '';
        document.getElementById('jam-keluar-sabtu').value = item.jam_keluar_sabtu ? item.jam_keluar_sabtu.substring(0, 5) : '';
        document.getElementById('toleransi-sabtu').value = item.toleransi_keterlambatan_sabtu ?? 0;
        document.getElementById('toleransi').value = item.toleransi_keterlambatan;
        document.getElementById('is-active').checked = item.is_active === 1;

        // Update Form Title
        document.getElementById('form-title').innerHTML = `<span class="text-blue-600"><i class="fa-solid fa-pen-to-square"></i></span> Edit Jam Kerja Departemen`;
        shiftDialog.showModal();
        document.getElementById('departemen').focus();
    }

    async function deleteShift(id) {
        if (!confirm('Apakah Anda yakin ingin menghapus pengaturan jam kerja departemen ini?')) return;
        
        try {
            const response = await fetch(`${API_BASE_URL}/api/working-hours/${id}`, {
                method: 'DELETE',
                headers: { 'Accept': 'application/json' }
            });
            const resData = await response.json();
            
            if (!response.ok) throw new Error(resData.message || resData.error || 'Gagal menghapus pengaturan departemen.');

            showToast('✖', 'Pengaturan departemen berhasil dihapus.', 'rose');
            loadShifts();
            resetForm();
        } catch (err) {
            showToast('❌', err.message, 'rose');
        }
    }

    document.getElementById('cancel-edit-btn').addEventListener('click', () => shiftDialog.close());

    function resetForm() {
        editingGroupIds = [];
        document.getElementById('apply-department-rules').checked = false;
        syncGroupRules();
        document.getElementById('jam-lembur-mulai').value = '';
        document.getElementById('jam-lembur-pulang').value = '';
        document.getElementById('lembur-sampai-selesai').checked = false;
        syncOvertimeEnd();
        document.getElementById('absen-masuk-lebih-awal').value = 60;
        document.getElementById('absen-pulang-lebih-lambat').value = 60;
        document.getElementById('jenis-jadwal').value = 'tetap';
        document.getElementById('shift-id').value = '';
        document.getElementById('departemen').value = '';
        document.getElementById('jam-masuk').value = '';
        document.getElementById('jam-keluar').value = '';
        document.getElementById('jam-masuk-sabtu').value = '';
        document.getElementById('jam-keluar-sabtu').value = '';
        document.getElementById('toleransi-sabtu').value = 0;
        document.getElementById('toleransi').value = 0;
        document.getElementById('is-active').checked = true;

        // Reset Form Title
        document.getElementById('form-title').innerHTML = `<span class="text-blue-600"><i class="fa-solid fa-plus-minus"></i></span> Tambah Jam Kerja Departemen`;

    }

    function showToast(icon, message, color) {
        const toast = document.getElementById('toast-notif');
        const toastIcon = document.getElementById('toast-icon');
        const toastText = document.getElementById('toast-text');
        const toastContent = document.getElementById('toast-content');

        toastIcon.innerText = icon;
        toastText.innerText = message;

        toastContent.className = `bg-white text-gray-800 border border-${color}-300 px-4 py-3 rounded-lg shadow-xl flex items-center gap-3`;
        toast.className = "fixed bottom-5 right-5 z-[1000] transform translate-y-0 opacity-100 transition-all duration-300";
        
        setTimeout(() => {
            toast.className = "fixed bottom-5 right-5 z-[1000] transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none";
        }, 3000);
    }

    window.onload = () => {
        loadDepartments();
        loadShifts();
    };
</script>
@endpush
