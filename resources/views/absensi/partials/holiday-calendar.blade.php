@php
    $calendarHolidays = ($allHariLiburs ?? collect())->map(fn ($holiday) => [
        'date' => \Carbon\Carbon::parse($holiday->tanggal)->toDateString(),
        'description' => $holiday->keterangan,
        'deleteUrl' => route('absensi.hari_libur.destroy', $holiday->id),
    ])->values();
@endphp
<div id="hariLiburModal" class="fixed inset-0 hidden overflow-y-auto" style="z-index:100000" role="dialog" aria-modal="true" aria-labelledby="holiday-title">
    <div class="fixed inset-0 bg-gray-900 bg-opacity-60" onclick="closeHariLiburModal()"></div>
    <div class="relative mx-auto my-6 bg-white rounded-xl shadow-xl p-4 sm:p-6" style="width:calc(100% - 24px);max-width:900px">
        <div class="flex justify-between items-start gap-3 mb-5">
            <div><h3 id="holiday-title" class="text-lg font-bold">Kelola Hari Libur Nasional</h3><p class="text-sm text-gray-500">Tandai beberapa tanggal, isi keterangan, lalu simpan. Pilih tanggal merah untuk mengubah keterangannya.</p></div>
            <button type="button" onclick="closeHariLiburModal()" aria-label="Tutup kalender" class="p-2">✕</button>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <button id="holiday-prev" type="button" class="border rounded-lg px-3 py-2" aria-label="Bulan sebelumnya">‹</button>
            <label class="text-sm font-medium">Bulan dan tahun <input type="month" id="holiday-month" class="border rounded-lg px-3 py-2" value="{{ substr($startDateStr ?? now()->toDateString(), 0, 7) }}"></label>
            <button id="holiday-next" type="button" class="border rounded-lg px-3 py-2" aria-label="Bulan berikutnya">›</button>
        </div>
        <p id="holiday-month-label" class="font-semibold mb-3" aria-live="polite"></p>
        <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px" class="mb-1 text-center text-xs font-semibold text-gray-500">
            @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $day)<span class="py-2">{{ $day }}</span>@endforeach
        </div>
        <div id="holiday-calendar" style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px"></div>
        <p class="text-xs text-gray-500 mt-3">Merah: hari libur tersimpan · Bingkai biru: tanggal dipilih. Pilihan tetap tersimpan saat berganti bulan.</p>
        <form id="holiday-form" action="{{ route('absensi.hari_libur.store') }}" method="POST" class="mt-5 border rounded-lg p-4 bg-gray-50">
            @csrf
            <div id="holiday-inputs"></div>
            <p id="holiday-selection" class="text-sm font-medium mb-3" aria-live="polite"></p>
            <label for="holiday-description" class="block text-sm font-medium mb-1">Keterangan libur untuk tanggal yang dipilih</label>
            <input id="holiday-description" name="keterangan" required maxlength="255" value="{{ old('keterangan') }}" placeholder="Contoh: Libur Idul Fitri" class="border rounded-lg px-3 py-2 w-full">
            <p class="text-xs text-gray-500 mt-2">Keterangan yang sama diterapkan ke semua tanggal pilihan. Untuk tanggal merah yang dipilih, keterangan lama akan diganti.</p>
            @if($errors->has('tanggals') || $errors->has('tanggals.*') || $errors->has('keterangan'))
                <p class="text-sm text-red-600 mt-2">{{ $errors->first('tanggals') ?: ($errors->first('tanggals.*') ?: $errors->first('keterangan')) }}</p>
            @endif
            <div class="flex flex-wrap justify-end gap-2 mt-3">
                <button id="holiday-clear" type="button" class="border rounded-lg px-4 py-2 text-sm">Batalkan pilihan</button>
                <button id="holiday-save" type="submit" disabled class="rounded-lg px-4 py-2 text-sm bg-rose-600 text-white disabled:opacity-50">Simpan Hari Libur</button>
            </div>
        </form>
        <h4 class="text-sm font-semibold mt-5 mb-2">Hari libur bulan ini</h4>
        <div id="holiday-list" class="space-y-2"></div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const holidays = @json($calendarHolidays);
    const oldDates = @json(old('tanggals', []));
    const selected = new Set(Array.isArray(oldDates) ? oldDates : []);
    const month = document.getElementById('holiday-month');
    const calendar = document.getElementById('holiday-calendar');
    const description = document.getElementById('holiday-description');
    const form = document.getElementById('holiday-form');
    const token = form.querySelector('[name="_token"]').value;
    const byDate = new Map(holidays.map(day => [day.date, day]));
    const pad = n => String(n).padStart(2, '0');
    function render() {
        if (!/^\d{4}-\d{2}$/.test(month.value)) return;
        const [year, m] = month.value.split('-').map(Number);
        const first = new Date(year, m - 1, 1);
        document.getElementById('holiday-month-label').textContent = first.toLocaleDateString('id-ID', {month:'long', year:'numeric'});
        calendar.replaceChildren();
        for (let i = 0; i < (first.getDay() + 6) % 7; i++) calendar.appendChild(document.createElement('div'));
        const days = new Date(year, m, 0).getDate();
        for (let n = 1; n <= days; n++) {
            const date = `${year}-${pad(m)}-${pad(n)}`;
            const holiday = byDate.get(date);
            const button = document.createElement('button');
            button.type = 'button';
            button.style.cssText = `min-height:85px;padding:8px 4px;border:1px solid ${holiday ? '#fda4af' : '#e2e8f0'};border-radius:8px;text-align:left;overflow-wrap:anywhere;background:${holiday ? '#fff1f2' : '#fff'};color:${holiday ? '#be123c' : '#334155'};${selected.has(date) ? 'outline:2px solid #2563eb;outline-offset:-2px;' : ''}`;
            button.setAttribute('aria-pressed', String(selected.has(date)));
            button.setAttribute('aria-label', `${date}${holiday ? ': '+holiday.description : ''}`);
            const number = document.createElement('span');
            number.className = 'block font-bold text-sm'; number.textContent = n;
            button.appendChild(number);
            if (holiday) {
                const label = document.createElement('span');
                label.className = 'block text-xs mt-1'; label.textContent = holiday.description;
                button.appendChild(label);
            }
            button.addEventListener('click', () => {
                if (selected.has(date)) selected.delete(date);
                else {
                    selected.add(date);
                    if (selected.size === 1 && holiday) description.value = holiday.description;
                }
                render();
            });
            calendar.appendChild(button);
        }
        const inputs = document.getElementById('holiday-inputs'); inputs.replaceChildren();
        [...selected].sort().forEach(date => {
            const input = document.createElement('input'); input.type = 'hidden'; input.name = 'tanggals[]'; input.value = date; inputs.appendChild(input);
        });
        document.getElementById('holiday-selection').textContent = selected.size ? `${selected.size} tanggal dipilih: ${[...selected].sort().join(', ')}` : 'Belum ada tanggal dipilih.';
        document.getElementById('holiday-save').disabled = selected.size === 0;
        const list = document.getElementById('holiday-list'); list.replaceChildren();
        const monthly = holidays.filter(day => day.date.startsWith(month.value)).sort((a,b) => a.date.localeCompare(b.date));
        if (!monthly.length) list.textContent = 'Belum ada hari libur yang didaftarkan pada bulan ini.';
        monthly.forEach(day => {
            const row = document.createElement('div'); row.className = 'flex items-center justify-between gap-3 border rounded-lg p-3 text-sm';
            const label = document.createElement('span'); label.textContent = `${day.date} — ${day.description}`; row.appendChild(label);
            const remove = document.createElement('form'); remove.method = 'POST'; remove.action = day.deleteUrl;
            [['_token', token],['_method', 'DELETE']].forEach(([name,value]) => {const input = document.createElement('input'); input.type='hidden'; input.name=name; input.value=value; remove.appendChild(input);});
            const button = document.createElement('button'); button.type='submit'; button.textContent='Hapus'; button.className='text-red-600 p-2'; remove.appendChild(button);
            remove.addEventListener('submit', event => {if (!confirm(`Hapus hari libur ${day.date}?`)) event.preventDefault();});
            row.appendChild(remove); list.appendChild(row);
        });
    }
    month.addEventListener('change', render);
    function shift(delta) {
        if (!month.value) return;
        const [year,m] = month.value.split('-').map(Number);
        const next = new Date(year,m-1+delta,1);
        month.value = `${next.getFullYear()}-${pad(next.getMonth()+1)}`; render();
    }
    document.getElementById('holiday-prev').addEventListener('click', () => shift(-1));
    document.getElementById('holiday-next').addEventListener('click', () => shift(1));
    document.getElementById('holiday-clear').addEventListener('click', () => {selected.clear(); description.value=''; render();});
    form.addEventListener('submit', event => {if (!selected.size) event.preventDefault();});
    document.addEventListener('keydown', event => {if (event.key === 'Escape') closeHariLiburModal();});
    render();
    if (oldDates.length) {
        month.value = oldDates[0].slice(0,7); render(); openHariLiburModal();
    }
});
</script>
@endpush
