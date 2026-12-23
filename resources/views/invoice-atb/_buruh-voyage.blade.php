<div id="buruh-voyage-fields" class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
    <div>
        <label for="buruh-kapal" class="mb-2 block text-sm font-medium text-gray-700">Kapal <span class="text-red-600">*</span></label>
        <select id="buruh-kapal" name="nama_kapal" required class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            <option value="">Pilih kapal</option>
            @foreach($buruhVoyages->pluck('nama_kapal')->unique() as $kapal)
                <option value="{{ $kapal }}" @selected(str_replace('  ', ' ', strtoupper(trim(str_replace('.', '', old('nama_kapal', $invoice->nama_kapal) ?? '')))) === $kapal)>{{ $kapal }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="buruh-voyage" class="mb-2 block text-sm font-medium text-gray-700">Voyage <span class="text-red-600">*</span></label>
        <select id="buruh-voyage" name="no_voyage" required class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200"></select>
    </div>
</div>
<script>
(() => {
    const pairs = @json($buruhVoyages);
    const ship = document.getElementById('buruh-kapal');
    const voyage = document.getElementById('buruh-voyage');
    const update = (previous = '') => {
        voyage.replaceChildren(new Option(ship.value ? 'Pilih voyage' : 'Pilih kapal terlebih dahulu', ''));
        pairs.filter(row => row.nama_kapal === ship.value).forEach(row => voyage.add(new Option(row.no_voyage, row.no_voyage)));
        voyage.value = previous;
        if (typeof jQuery !== 'undefined' && jQuery(voyage).hasClass('select2-hidden-accessible')) {
            jQuery(voyage).trigger('change.select2');
        }
    };
    ship.addEventListener('change', () => update());
    update(@json(strtoupper(trim(old('no_voyage', $invoice->no_voyage) ?? ''))));
    @if($invoice->jenis_biaya === 'trucking')
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
        [ship, voyage].forEach(select => {
            const isShip = select === ship;
            jQuery(select).select2({
                width: '100%',
                dropdownParent: jQuery(document.getElementById('page-content') || document.getElementById('buruh-voyage-fields')),
                placeholder: isShip ? 'Pilih kapal' : 'Pilih voyage',
                minimumResultsForSearch: 0,
                language: { noResults: () => isShip ? 'Kapal tidak ditemukan.' : 'Voyage tidak ditemukan.' },
            }).on('select2:select.invoiceAtbVoyage', () => {
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }).on('select2:open.invoiceAtbVoyage', () => {
                const search = document.querySelector('.select2-container--open .select2-search__field');
                if (search) {
                    search.placeholder = isShip ? 'Ketik nama kapal...' : 'Ketik voyage...';
                    search.focus({ preventScroll: true });
                }
            });
        });
    });
    @endif
})();
</script>
