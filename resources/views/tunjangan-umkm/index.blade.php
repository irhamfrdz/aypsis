@extends('layouts.app')

@section('title', 'TUNJANGAN UMKM')
@section('page_title', 'TUNJANGAN UMKM')

@section('content')
<div class="max-w-7xl mx-auto px-4 py-6">
    <nav class="mb-6 text-sm text-gray-500" aria-label="Breadcrumb">
        <span>Payroll</span><i class="fas fa-chevron-right mx-2 text-xs" aria-hidden="true"></i><span class="font-medium text-gray-700" aria-current="page">TUNJANGAN UMKM</span>
    </nav>
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-200 flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="rounded-lg bg-green-50 text-green-700 p-3"><i class="fas fa-hand-holding-heart text-xl" aria-hidden="true"></i></div>
                <div>
                    <h1 class="text-2xl font-bold text-gray-900">TUNJANGAN UMKM</h1>
                    <p class="mt-1 text-sm text-gray-500">Informasi tunjangan UMKM.</p>
                </div>
            </div>
            <form action="{{ route('tunjangan-umkm.index') }}" method="GET">
                <button type="submit" name="hitung" value="1" class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">
                    <i class="fas fa-calculator" aria-hidden="true"></i> Hitung Tunjangan UMKM
                </button>
            </form>
        </div>
        @if($showKaryawan)
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                <h2 class="text-sm font-semibold text-gray-900">Daftar Karyawan SUPIR TRUCK dan SUPIR TRAILER</h2>
                <p id="umkm-total" class="mt-1 text-xs text-gray-500">{{ number_format($karyawans->total(), 0, ',', '.') }} karyawan dengan pekerjaan SUPIR TRUCK dan SUPIR TRAILER.</p>
            </div>
            <form action="{{ route('tunjangan-umkm.index') }}" method="GET" id="umkm-search-form" class="px-6 py-4 flex flex-wrap items-end gap-3">
                <input type="hidden" name="hitung" value="1">
                <div class="flex-1">
                    <label for="umkm-search" class="block text-xs font-medium text-gray-600 mb-1">Cari Karyawan</label>
                    <input id="umkm-search" type="search" name="search" value="{{ $search }}" placeholder="Nama atau NIK karyawan" maxlength="255" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:ring-2 focus:ring-green-500">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-green-600 text-white text-sm hover:bg-green-700">Cari</button>
                <a href="{{ route('tunjangan-umkm.index', ['hitung' => 1]) }}" class="px-4 py-2 rounded-lg bg-gray-100 text-gray-700 text-sm hover:bg-gray-200">Reset</a>
            </form>
            <div class="px-6 pb-4">
                <div class="mb-3 flex flex-wrap gap-3">
                    <div><label for="umkm-start-date" class="block text-xs font-medium text-gray-600 mb-1">Tanggal Mulai</label><input type="date" id="umkm-start-date" value="{{ now()->startOfMonth()->format('Y-m-d') }}" required class="rounded-lg border-gray-300 text-sm"></div>
                    <div><label for="umkm-end-date" class="block text-xs font-medium text-gray-600 mb-1">Tanggal Akhir</label><input type="date" id="umkm-end-date" value="{{ now()->format('Y-m-d') }}" required class="rounded-lg border-gray-300 text-sm"></div>
                </div>
                <button type="button" id="umkm-hitung-pp55" class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2" aria-describedby="umkm-pp55-status">
                    <i class="fas fa-calculator" aria-hidden="true"></i> Hitung PP 55 KARYAWAN
                </button>
                <p id="umkm-pp55-status" role="status" class="mt-2 text-xs text-gray-500"></p>
            </div>
            <p id="umkm-search-status" role="status" class="px-6 pb-3 text-xs text-gray-500"></p>
            <div id="umkm-calculation" aria-live="polite"></div>
            <div id="umkm-results">
                @include('tunjangan-umkm._karyawan')
            </div>
        @else
        <div class="px-6 py-16 text-center">
            <i class="fas fa-folder-open text-4xl text-gray-300 mb-4" aria-hidden="true"></i>
            <h2 class="text-base font-semibold text-gray-700">Menu Tunjangan UMKM</h2>
            <p class="mt-2 text-sm text-gray-500">Klik Hitung Tunjangan UMKM untuk menampilkan karyawan dengan pekerjaan SUPIR TRUCK dan SUPIR TRAILER.</p>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('umkm-search-form');
    if (!form) return;
    const search = document.getElementById('umkm-search');
    const results = document.getElementById('umkm-results');
    const status = document.getElementById('umkm-search-status');
    let timer;
    let activeRequest;

    function updateSelection() {
        const selectAll = document.getElementById('umkm-select-all');
        const checkboxes = [...results.querySelectorAll('.umkm-employee-checkbox')];
        const selected = checkboxes.filter(checkbox => checkbox.checked).length;
        document.getElementById('umkm-selected-count').textContent = selected;
        selectAll.checked = checkboxes.length > 0 && selected === checkboxes.length;
        selectAll.indeterminate = selected > 0 && selected < checkboxes.length;
    }
    const calculation = document.getElementById('umkm-calculation');
    const calculationStatus = document.getElementById('umkm-pp55-status');
    let calculationRequest;
    async function calculateAllowance() {
        calculationRequest?.abort();
        const request = new AbortController();
        calculationRequest = request;
        calculation.innerHTML = '';
        const selected = [...results.querySelectorAll('.umkm-employee-checkbox:checked')];
        if (!selected.length) {
            calculationStatus.textContent = 'Pilih karyawan terlebih dahulu melalui checkbox.';
            return;
        }
        const params = new URLSearchParams({
            start_date: document.getElementById('umkm-start-date').value,
            end_date: document.getElementById('umkm-end-date').value,
        });
        selected.forEach(checkbox => params.append('karyawan_ids[]', checkbox.value));
        calculationStatus.textContent = 'Menghitung jumlah rit dan tunjangan...';
        try {
            const response = await fetch(@json(route('tunjangan-umkm.calculate')) + '?' + params, {
                signal: request.signal, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.errors ? Object.values(data.errors).flat().join(' ') : 'Perhitungan gagal. Silakan coba lagi.');
            if (calculationRequest !== request || request.signal.aborted) return;
            calculation.innerHTML = data.html;
            calculationStatus.textContent = 'Perhitungan selesai: (jumlah rit dikali Rp85.000) + total nominal OB + total Uang Jalan dari Report Ongkos Truk.';
        } catch (error) {
            if (error.name !== 'AbortError') calculationStatus.textContent = error.message;
        }
    }
    document.getElementById('umkm-hitung-pp55').addEventListener('click', calculateAllowance);
    ['umkm-start-date', 'umkm-end-date'].forEach(id => document.getElementById(id).addEventListener('change', calculateAllowance));
    results.addEventListener('change', event => {
        if (event.target.id === 'umkm-select-all') {
            results.querySelectorAll('.umkm-employee-checkbox').forEach(checkbox => { checkbox.checked = event.target.checked; });
        }
        updateSelection();
        calculateAllowance();
    });
    async function searchEmployees() {
        clearTimeout(timer);
        calculationRequest?.abort();
        calculation.innerHTML = '';
        calculationStatus.textContent = '';
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        const url = new URL(form.action);
        url.search = new URLSearchParams(new FormData(form)).toString();
        status.textContent = 'Mencari karyawan...';
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal: request.signal, headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            if (!response.ok) throw new Error('Search failed');
            const data = await response.json();
            if (request.signal.aborted || activeRequest !== request) return;
            if (typeof data.html !== 'string') throw new Error('Invalid response');
            results.innerHTML = data.html;
            document.getElementById('umkm-total').textContent = data.total + ' karyawan dengan pekerjaan SUPIR TRUCK dan SUPIR TRAILER.';
            window.history.replaceState(null, '', url);
            status.textContent = '';
            updateSelection();
        } catch (error) {
            if (error.name !== 'AbortError') status.textContent = 'Pencarian gagal. Klik Cari untuk mencoba lagi.';
        } finally {
            if (activeRequest === request) results.removeAttribute('aria-busy');
        }
    }
    search.addEventListener('input', event => {
        clearTimeout(timer);
        activeRequest?.abort();
        results.removeAttribute('aria-busy');
        status.textContent = '';
        if (!event.isComposing) timer = setTimeout(searchEmployees, 350);
    });
    search.addEventListener('compositionend', () => {
        clearTimeout(timer);
        timer = setTimeout(searchEmployees, 350);
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        searchEmployees();
    });
    updateSelection();
});
</script>
@endpush
