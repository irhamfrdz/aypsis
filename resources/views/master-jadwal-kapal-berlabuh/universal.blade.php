@extends('layouts.app')

@section('title', 'Jadwal Kapal Berlabuh Universal')
@section('page_title', 'Jadwal Kapal Berlabuh Universal')

@section('content')
<link rel="stylesheet" href="{{ asset('css/jadwal-kapal-universal.css') }}?v={{ filemtime(public_path('css/jadwal-kapal-universal.css')) }}">
<div class="schedule-workspace mx-auto max-w-7xl px-4 py-6">
    <div class="schedule-header mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <p class="schedule-eyebrow"><i class="fas fa-anchor" aria-hidden="true"></i> OPERASIONAL PELAYARAN <span>/</span> JADWAL UNIVERSAL</p>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Jadwal Kapal Berlabuh</h1>
            <p class="mt-1 text-sm text-gray-500">Susun jadwal keberangkatan dan kedatangan kapal dalam satu ruang kerja.</p>
        </div>
        <a href="{{ route('master-jadwal-kapal-berlabuh.index', ['tampilan' => 'master']) }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50"><i class="fas fa-list mr-2" aria-hidden="true"></i>Tampilan Master</a>
    </div>

    @if(session('success'))
        <div role="status" class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <p class="mb-2 font-semibold">Jadwal belum disimpan. Periksa isian berikut:</p>
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form id="universal-schedule-form" method="POST" action="{{ route('master-jadwal-kapal-berlabuh.universal.store') }}" data-create-url="{{ route('master-jadwal-kapal-berlabuh.universal.store') }}" data-update-template="{{ route('master-jadwal-kapal-berlabuh.universal.update', '__ID__') }}">
        @csrf
        <input type="hidden" id="universal-method" name="_method" value="POST">
        <input type="hidden" id="universal-record-id" name="universal_id" value="">
        <input type="hidden" id="universal-voyage-value" name="jadwals[0][no_voyage]">
        <div class="schedule-toolbar mb-5 flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="schedule-toolbar-title">Penyusunan Jadwal</h2><p>Klik Tambah Kapal. Jadwal langsung tersimpan setelah Anda menekan Tambahkan.</p></div>
            @can('master-jadwal-kapal-berlabuh-create')
            <button id="universal-add-ships" type="button" aria-expanded="false" aria-controls="universal-editor" class="rounded-lg bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800"><i class="fas fa-plus mr-2" aria-hidden="true"></i>Tambah Kapal</button>
            @endcan
        </div>

        <fieldset id="universal-editor" hidden disabled class="schedule-editor mb-5 rounded-xl border border-sky-200 bg-sky-50 p-5">
            <legend class="px-2 text-sm font-bold text-sky-900"><i class="fas fa-ship mr-2" aria-hidden="true"></i><span id="universal-editor-title">Tambah Jadwal Kapal</span></legend>
            <p class="schedule-editor-description">Lengkapi data kapal dan waktu perjalanan. Kolom bertanda * wajib diisi.</p>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="universal-ships" class="mb-1 block text-xs font-semibold text-gray-700">Nama Kapal <span class="schedule-required">*</span></label>
                    <select id="universal-ships" name="jadwals[0][master_kapal_id]" required class="w-full rounded-lg border-gray-300 text-sm">
                        <option value="">Pilih nama kapal</option>
                        @foreach($masterKapals as $ship)<option value="{{ $ship->id }}">{{ $ship->nama_kapal }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="draft-voyage" class="mb-1 block text-xs font-semibold text-gray-700">No Voyage</label>
                    <input id="draft-voyage" maxlength="100" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Voyage terakhir dari Manifest">
                    <p id="draft-voyage-help" class="mt-1 text-xs text-gray-500">Otomatis mengikuti Manifest terakhir kapal yang dipilih.</p>
                </div>
                <div>
                    <label for="draft-etd" class="mb-1 block text-xs font-semibold text-gray-700">ETD <span class="schedule-required">*</span></label>
                    <input id="draft-etd" name="jadwals[0][tanggal_etd]" type="date" required class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label for="draft-days" class="mb-1 block text-xs font-semibold text-gray-700">Estimasi Hari <span class="schedule-required">*</span></label>
                    <input id="draft-days" name="jadwals[0][estimasi_hari]" type="number" value="3" min="0" max="3650" step="1" required class="w-full rounded-lg border-gray-300 text-sm">
                </div>
                <div>
                    <label for="draft-eta" class="mb-1 block text-xs font-semibold text-gray-700">ETA <span class="schedule-auto-label">Otomatis</span></label>
                    <input id="draft-eta" name="jadwals[0][tanggal_eta]" type="date" readonly class="w-full rounded-lg border-gray-300 bg-gray-100 text-sm">
                    <p class="mt-1 text-xs text-gray-500">ETA = ETD + estimasi hari.</p>
                </div>
                <div>
                    <label for="draft-position" class="mb-1 block text-xs font-semibold text-gray-700">Posisi Kapal</label>
                    <input id="draft-position" name="jadwals[0][posisi]" maxlength="255" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Posisi kapal saat ini">
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="draft-notes" class="mb-1 block text-xs font-semibold text-gray-700">Keterangan</label>
                    <textarea id="draft-notes" name="jadwals[0][keterangan]" rows="2" maxlength="5000" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                </div>
            </div>
            <div class="schedule-editor-actions mt-4 flex justify-end gap-2">
                <button id="universal-cancel" type="button" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-600">Batal</button>
                <button id="universal-confirm" type="submit" class="rounded-lg bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">Tambahkan</button>
            </div>
        </fieldset>

        <p id="universal-feedback" role="status" aria-live="polite" class="schedule-feedback mt-3 text-sm text-amber-700"></p>
    </form>

    <section class="schedule-board mt-8 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm" aria-labelledby="saved-schedules-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-4">
            <div><h2 id="saved-schedules-title" class="font-bold text-gray-900">Rincian Jadwal Kapal</h2><p class="schedule-board-description">Data pada tabel sudah tersimpan. Gunakan ikon Edit untuk mengubah jadwal.</p></div>
            <span class="schedule-count">{{ $savedJadwals->total() }} jadwal</span>
        </div>
        <div class="overflow-x-auto">
            <table class="schedule-table w-full text-left text-sm">
                <thead><tr>@foreach(['NO', 'NAMA KAPAL', 'NO VOY', 'ETD', 'ETA', 'POSISI', 'KET', 'AKSI'] as $heading)<th scope="col" class="whitespace-nowrap px-3 py-3">{{ $heading }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($savedJadwals as $saved)
                        <tr class="align-top">
                            <td class="px-3 py-3 text-center">{{ $savedJadwals->firstItem() + $loop->index }}</td>
                            <td class="px-3 py-3 font-semibold">{{ $saved->nama_kapal }}</td>
                            <td class="px-3 py-3">{{ $saved->display_voyage ?: '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $saved->tanggal_etd->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $saved->tanggal_eta->format('d/m/Y') }}</td>
                            <td class="px-3 py-3">{{ $saved->posisi ?: '—' }}</td>
                            <td class="whitespace-pre-line break-words px-3 py-3">{{ $saved->keterangan ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-10 text-center text-sm text-gray-500">Belum ada jadwal Universal tersimpan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($savedJadwals->hasPages())<div class="border-t border-gray-200 px-5 py-4">{{ $savedJadwals->links() }}</div>@endif
    </section>
</div>
<script src="{{ asset('js/jadwal-kapal-universal.js') }}?v={{ filemtime(public_path('js/jadwal-kapal-universal.js')) }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        initUniversalSchedule(document, {{ \Illuminate\Support\Js::from($masterKapals) }}, {{ \Illuminate\Support\Js::from(old('jadwals', [])) }}, {{ \Illuminate\Support\Js::from(old('universal_id')) }});
    });
</script>
@endsection
