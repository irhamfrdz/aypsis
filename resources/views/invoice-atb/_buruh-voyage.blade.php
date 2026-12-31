<div id="buruh-voyage-fields" class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
    <div class="relative min-w-0">
        <label for="buruh-kapal" class="mb-2 block text-sm font-medium text-gray-700">Kapal <span class="text-red-600">*</span></label>
        <select id="buruh-kapal" name="nama_kapal" required class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200">
            <option value="">Pilih kapal</option>
            @foreach($buruhVoyages->pluck('nama_kapal')->unique() as $kapal)
                <option value="{{ $kapal }}" @selected(str_replace('  ', ' ', strtoupper(trim(str_replace('.', '', old('nama_kapal', $invoice->nama_kapal) ?? '')))) === $kapal)>{{ $kapal }}</option>
            @endforeach
        </select>
    </div>
    <div class="relative min-w-0">
        <label for="buruh-voyage" class="mb-2 block text-sm font-medium text-gray-700">Voyage <span class="text-red-600">*</span></label>
        <select id="buruh-voyage" name="no_voyage" required class="h-11 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-pink-500 focus:ring-2 focus:ring-pink-200"></select>
    </div>
</div>
@if(in_array($invoice->jenis_biaya, ['trucking', 'stripping'], true))
@push('styles')
<style>
    #buruh-voyage-fields .select2-container { max-width: 100%; font-size: 0.875rem; }
    #buruh-voyage-fields .select2-selection--single {
        display: flex;
        align-items: center;
        min-height: 44px;
        border: 1px solid #d1d5db;
        border-radius: 0.5rem;
    }
    #buruh-voyage-fields .select2-selection--single .select2-selection__rendered {
        width: 100%;
        padding-left: 12px;
        padding-right: 32px;
        line-height: 1.5;
    }
    #buruh-voyage-fields .select2-selection--single .select2-selection__arrow { height: 42px; right: 8px; }
    #buruh-voyage-fields .select2-container--focus .select2-selection--single,
    #buruh-voyage-fields .select2-container--open .select2-selection--single {
        border-color: #ec4899;
        box-shadow: 0 0 0 2px #fbcfe8;
    }
    .invoice-atb-voyage-dropdown { border-color: #d1d5db; font-size: 0.875rem; }
    .invoice-atb-voyage-dropdown .select2-search--dropdown { padding: 8px; }
    .invoice-atb-voyage-dropdown .select2-search__field {
        min-height: 40px;
        padding: 8px 12px;
        border: 1px solid #d1d5db;
        border-radius: 0.375rem;
    }
    .invoice-atb-voyage-dropdown .select2-results__options { max-height: 240px; overflow-y: auto; }
    .invoice-atb-voyage-dropdown .select2-results__option { padding: 10px 12px; overflow-wrap: anywhere; }
</style>
@endpush
@endif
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
    @if(in_array($invoice->jenis_biaya, ['trucking', 'stripping'], true))
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
        [ship, voyage].forEach(select => {
            const isShip = select === ship;
            jQuery(select).select2({
                width: '100%',
                dropdownParent: jQuery(select.parentElement),
                dropdownCssClass: 'invoice-atb-voyage-dropdown',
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
