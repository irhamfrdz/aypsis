@extends('layouts.app')

@section('title', 'TUNJANGAN UMKM')
@section('page_title', 'TUNJANGAN UMKM')

@push('styles')
    @include('tunjangan-umkm._styles')
@endpush

@section('content')
<div class="umkm-page">
    <nav class="umkm-breadcrumb" aria-label="Breadcrumb">
        <span>Payroll</span><i class="fas fa-chevron-right" style="font-size: 8px" aria-hidden="true"></i><span aria-current="page">Tunjangan UMKM</span>
    </nav>
    <header class="umkm-header">
        <div>
            <h1>Tunjangan UMKM</h1>
            <p class="umkm-subtitle">Hitung tunjangan karyawan berdasarkan periode dan komponen pilihan.</p>
        </div>
        @unless($showKaryawan)
            <form action="{{ route('tunjangan-umkm.index') }}" method="GET">
                <button type="submit" name="hitung" value="1" class="umkm-btn umkm-btn-primary"><i class="fas fa-calculator" aria-hidden="true"></i> Hitung Tunjangan UMKM</button>
            </form>
        @endunless
    </header>
    @if($showKaryawan)
        <section class="umkm-card" aria-labelledby="umkm-period-title">
            <div class="umkm-section-head">
                <div class="umkm-heading"><span class="umkm-step">01</span><div><h2 id="umkm-period-title">Periode perhitungan</h2><p>Tentukan tanggal untuk setiap komponen.</p></div></div>
            </div>
            <div class="umkm-periods">
                @foreach(['rit' => ['RIT', 'Sesuai Report Rit'], 'ob' => ['OB', 'Reguler dan Antar Gudang'], 'uang_jalan' => ['Uang Jalan', 'Tanggal tanda terima'], 'bpjs' => ['BPJS', 'Tanggal pranota tersimpan']] as $component => [$label, $note])
                    <div class="umkm-period" role="group" aria-labelledby="umkm-{{ $component }}-label">
                        <h3 class="umkm-period-title" id="umkm-{{ $component }}-label">{{ $label }}</h3>
                        <p class="umkm-period-note">{{ $note }}</p>
                        <div class="umkm-date-pair">
                            <div class="umkm-field"><label for="umkm-{{ $component }}-start-date">Mulai</label><input type="date" id="umkm-{{ $component }}-start-date" required class="umkm-date"></div>
                            <div class="umkm-field"><label for="umkm-{{ $component }}-end-date">Sampai</label><input type="date" id="umkm-{{ $component }}-end-date" required class="umkm-date"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
        <section class="umkm-card" aria-labelledby="umkm-employees-title">
            <div class="umkm-section-head">
                <div class="umkm-heading"><span class="umkm-step">02</span><div><h2 id="umkm-employees-title">Pilih karyawan</h2><p>Supir Truck dan Supir Trailer</p></div></div>
                <p id="umkm-total" class="umkm-count">{{ number_format($karyawans->total(), 0, ',', '.') }} karyawan tersedia</p>
            </div>
            <form action="{{ route('tunjangan-umkm.index') }}" method="GET" id="umkm-search-form" class="umkm-search">
                <input type="hidden" name="hitung" value="1">
                <div class="umkm-search-field">
                    <label for="umkm-search">Cari karyawan</label>
                    <input id="umkm-search" type="search" name="search" value="{{ $search }}" placeholder="Cari nama atau NIK…" maxlength="255" class="umkm-search-input">
                </div>
                <button type="submit" class="umkm-btn">Cari</button>
                <a href="{{ route('tunjangan-umkm.index', ['hitung' => 1]) }}" class="umkm-btn">Reset</a>
            </form>
            <p id="umkm-search-status" role="status" class="umkm-status umkm-search-status"></p>
            <div id="umkm-results">@include('tunjangan-umkm._karyawan')</div>
            <div class="umkm-actions">
                <div><p class="umkm-count">Lengkapi semua periode dan pilih karyawan untuk menghitung.</p><p id="umkm-pp55-status" role="status" class="umkm-status"></p></div>
                <button type="button" id="umkm-hitung-pp55" class="umkm-btn umkm-btn-primary" aria-describedby="umkm-pp55-status"><i class="fas fa-calculator" aria-hidden="true"></i> Hitung tunjangan</button>
            </div>
        </section>
        <div id="umkm-calculation" aria-live="polite"></div>
    @else
        <section class="umkm-card umkm-empty">
            <div class="umkm-empty-icon"><i class="fas fa-calculator" aria-hidden="true"></i></div>
            <h2>Mulai perhitungan tunjangan</h2>
            <p>Pilih periode, tentukan karyawan, lalu tinjau rincian RIT, OB, Uang Jalan, dan BPJS dalam satu tabel.</p>
        </section>
    @endif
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
    const components = ['rit', 'ob', 'uang_jalan', 'bpjs'];
    const obChoices = new Map();
    const excludedDates = new Set();
    let calculationRequest;
    function invalidateCalculation() {
        calculationRequest?.abort();
        calculation.innerHTML = '';
        calculationStatus.textContent = 'Pilih range tanggal setiap komponen dan karyawan, lalu klik Hitung.';
    }
    async function calculateAllowance() {
        calculationRequest?.abort();
        const request = new AbortController();
        calculationRequest = request;
        const openDetails = [...calculation.querySelectorAll('details[open]')].map(detail => detail.dataset.detailKey);
        const params = new URLSearchParams();
        obChoices.forEach((value, key) => params.set(`ob_choices[${key}]`, value));
        excludedDates.forEach(key => params.append('excluded_dates[]', key));
        for (const component of components) {
            const start = document.getElementById(`umkm-${component}-start-date`);
            const end = document.getElementById(`umkm-${component}-end-date`);
            end.min = start.value;
            for (const input of [start, end]) {
                if (!input.reportValidity()) {
                    calculationStatus.textContent = 'Lengkapi range tanggal yang valid untuk semua komponen.';
                    return;
                }
            }
            const prefix = component === 'rit' ? '' : component + '_';
            params.set(prefix + 'start_date', start.value);
            params.set(prefix + 'end_date', end.value);
        }
        const selected = [...results.querySelectorAll('.umkm-employee-checkbox:checked')];
        if (!selected.length) {
            calculationStatus.textContent = 'Pilih karyawan terlebih dahulu melalui checkbox.';
            return;
        }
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
            calculation.querySelectorAll('details').forEach(detail => { detail.open = openDetails.includes(detail.dataset.detailKey); });
            calculationStatus.textContent = 'Perhitungan selesai menggunakan range tanggal masing-masing komponen.';
        } catch (error) {
            if (error.name !== 'AbortError') calculationStatus.textContent = error.message;
        }
    }
    document.getElementById('umkm-hitung-pp55').addEventListener('click', calculateAllowance);
    document.querySelectorAll('.umkm-date').forEach(input => input.addEventListener('change', invalidateCalculation));
    calculation.addEventListener('change', event => {
        if (event.target.matches('.umkm-include-date')) {
            const key = event.target.dataset.exclusionKey;
            if (event.target.checked) excludedDates.delete(key);
            else excludedDates.add(key);
            calculateAllowance();
            return;
        }
        if (!event.target.matches('.umkm-ob-date-choice')) return;
        obChoices.set(event.target.dataset.choiceKey, event.target.value);
        calculateAllowance();
    });
    results.addEventListener('change', event => {
        if (event.target.id === 'umkm-select-all') {
            results.querySelectorAll('.umkm-employee-checkbox').forEach(checkbox => { checkbox.checked = event.target.checked; });
        }
        updateSelection();
        invalidateCalculation();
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
            document.getElementById('umkm-total').textContent = data.total + ' karyawan tersedia';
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
