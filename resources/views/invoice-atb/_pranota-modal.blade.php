<dialog id="pranota-modal" aria-labelledby="pranota-title" class="w-full max-w-xl rounded-xl border border-gray-200 bg-white p-0 shadow-xl">
    <form method="POST" action="{{ route('invoice-atb.pranota.store') }}" id="pranota-form" class="p-6">
        @csrf
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 id="pranota-title" class="text-xl font-bold">Masukkan ke Pranota ATB</h2>
            <button type="button" id="close-pranota" aria-label="Tutup modal" class="rounded px-3 py-2 text-gray-600">✕</button>
        </div>
        <p class="mb-3 text-sm text-gray-500">Buat pranota baru untuk invoice yang dipilih.</p>
        <div id="pranota-selected" class="mb-4 max-h-48 overflow-auto rounded border border-gray-200 p-3 text-sm"></div>
        <p class="mb-4 font-semibold">Total: <span id="pranota-total"></span></p>
        <div id="pranota-ids"></div>
        <label for="pranota-date" class="mb-2 block text-sm font-medium">Tanggal Pranota <span class="text-red-600">*</span></label>
        <input id="pranota-date" type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}" class="mb-4 w-full rounded-lg border border-gray-300 px-3 py-2">
        <label for="pranota-notes" class="mb-2 block text-sm font-medium">Catatan Pranota</label>
        <textarea id="pranota-notes" name="catatan" maxlength="2000" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('catatan') }}</textarea>
        <div class="mt-5 flex justify-end gap-3">
            <button type="button" id="cancel-pranota" class="rounded border px-4 py-2 text-sm">Batal</button>
            <button type="submit" id="save-pranota" class="rounded bg-pink-600 px-4 py-2 text-sm text-white">Simpan Pranota</button>
        </div>
    </form>
</dialog>
<style>#pranota-modal::backdrop { background: rgb(0 0 0 / 45%); }</style>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const checks = [...document.querySelectorAll('.invoice-select')];
    const all = document.getElementById('select-all-invoices');
    const open = document.getElementById('open-pranota');
    const modal = document.getElementById('pranota-modal');
    const form = document.getElementById('pranota-form');
    const selected = () => checks.filter(check => check.checked);
    const money = cents => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR'}).format(cents / 100);
    const cents = check => Math.round(Number(check.dataset.total) * 100);
    const update = () => {
        const count = selected().length;
        open.classList.toggle('hidden', count === 0);
        document.getElementById('selected-count').textContent = count;
        all.checked = checks.length > 0 && count === checks.length;
        all.indeterminate = count > 0 && count < checks.length;
        all.disabled = checks.length === 0;
    };
    all.addEventListener('change', () => { checks.forEach(check => check.checked = all.checked); update(); });
    checks.forEach(check => check.addEventListener('change', update));
    open.addEventListener('click', () => {
        const choices = selected();
        if (!choices.length) return;
        const list = document.getElementById('pranota-selected');
        const ids = document.getElementById('pranota-ids');
        list.replaceChildren(); ids.replaceChildren();
        choices.forEach(check => {
            const row = document.createElement('p');
            row.className = 'mb-2';
            row.textContent = check.dataset.number + ' — ' + money(cents(check));
            list.append(row);
            const input = document.createElement('input');
            input.type = 'hidden'; input.name = 'invoice_ids[]'; input.value = check.value; ids.append(input);
        });
        document.getElementById('pranota-total').textContent = money(choices.reduce((total, check) => total + cents(check), 0));
        modal.showModal();
    });
    ['close-pranota', 'cancel-pranota'].forEach(id => document.getElementById(id).addEventListener('click', () => modal.close()));
    form.addEventListener('submit', () => {
        document.getElementById('save-pranota').disabled = true;
        document.getElementById('save-pranota').textContent = 'Memproses...';
    });
    const previous = @json(old('invoice_ids', []));
    checks.forEach(check => check.checked = previous.map(String).includes(check.value));
    update();
    if (previous.length && selected().length) open.click();
});
</script>
