// ============= BIAYA DOKUMEN SECTIONS MANAGEMENT =============
let dokumenSectionCounter = 0;
const dokumenSectionsContainer = document.getElementById('dokumen_sections_container');
const addDokumenSectionBtn = document.getElementById('add_dokumen_section_btn');
const addDokumenSectionBottomBtn = document.getElementById('add_dokumen_section_bottom_btn');

function appendDokumenVendorOption(select, vendor) {
    const biaya = Number(vendor.biaya);
    const option = new Option(`${vendor.nama_vendor} - Rp ${biaya.toLocaleString('id-ID')}`, vendor.id);
    option.dataset.biaya = biaya;
    select.add(option);
}

@can('master-pricelist-biaya-dokumen-create')
const dokumenVendorDialog = document.getElementById('dokumen-vendor-dialog');
const dokumenVendorForm = dokumenVendorDialog.querySelector('form');
const dokumenVendorError = dokumenVendorForm.querySelector('[role="alert"]');
const dokumenVendorSave = dokumenVendorForm.querySelector('[type="submit"]');
const dokumenVendorCancel = dokumenVendorForm.querySelector('[type="button"]');
let dokumenVendorTarget;

dokumenSectionsContainer.addEventListener('click', function(event) {
    const button = event.target.closest('.dokumen-add-vendor');
    if (!button) return;

    dokumenVendorTarget = button.closest('.dokumen-section').querySelector('.dokumen-vendor-select');
    dokumenVendorForm.reset();
    dokumenVendorError.hidden = true;
    dokumenVendorDialog.showModal();
});

dokumenVendorCancel.addEventListener('click', () => dokumenVendorDialog.close());
dokumenVendorDialog.addEventListener('cancel', function(event) {
    if (dokumenVendorSave.disabled) event.preventDefault();
});

dokumenVendorForm.addEventListener('submit', async function(event) {
    event.preventDefault();
    if (dokumenVendorSave.disabled) return;

    dokumenVendorSave.disabled = true;
    dokumenVendorCancel.disabled = true;
    dokumenVendorError.hidden = true;
    try {
        const response = await fetch(dokumenVendorForm.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(dokumenVendorForm),
        });
        if (response.status === 422) {
            const { errors } = await response.json();
            dokumenVendorError.textContent = Object.values(errors).flat().join('\n');
            dokumenVendorError.hidden = false;
            return;
        }
        if (response.status !== 201) throw new Error('Vendor gagal disimpan.');

        const vendor = await response.json();
        pricelistBiayaDokumenData.push(vendor);
        dokumenSectionsContainer.querySelectorAll('.dokumen-vendor-select').forEach(select => {
            appendDokumenVendorOption(select, vendor);
        });
        jQuery(dokumenVendorTarget).val(String(vendor.id)).trigger('change');
        dokumenVendorDialog.close();
    } catch {
        dokumenVendorError.textContent = 'Vendor gagal disimpan. Silakan coba lagi.';
        dokumenVendorError.hidden = false;
    } finally {
        dokumenVendorSave.disabled = false;
        dokumenVendorCancel.disabled = false;
    }
});
@endcan

const initDokumenSelect2 = (el, placeholder) => {
    if (typeof jQuery.fn.select2 !== 'undefined') {
        jQuery(el).select2({
            placeholder: placeholder,
            allowClear: true,
            width: '100%'
        });
    } else {
        setTimeout(() => initDokumenSelect2(el, placeholder), 100);
    }
};

function initializeDokumenSections() {
    if (!dokumenSectionsContainer) return;
    dokumenSectionsContainer.innerHTML = '';
    dokumenSectionCounter = 0;
    addDokumenSection();
}

function clearAllDokumenSections() {
    if (!dokumenSectionsContainer) return;
    dokumenSectionsContainer.innerHTML = '';
    dokumenSectionCounter = 0;
}

if (addDokumenSectionBtn) {
    addDokumenSectionBtn.addEventListener('click', function() {
        addDokumenSection();
    });
}

if (addDokumenSectionBottomBtn) {
    addDokumenSectionBottomBtn.addEventListener('click', function() {
        addDokumenSection();
    });
}

function addDokumenSection() {
    if (!dokumenSectionsContainer) return;
    dokumenSectionCounter++;
    const sectionIndex = dokumenSectionCounter;
    
    const section = document.createElement('div');
    section.className = 'dokumen-section mb-6 p-4 border-2 border-indigo-200 rounded-lg bg-indigo-50';
    section.setAttribute('data-dokumen-section-index', sectionIndex);
    
    let kapalOptions = '<option value="">-- Pilih Kapal --</option>';
    if (typeof allKapalsData !== 'undefined') {
        allKapalsData.forEach(kapal => {
            kapalOptions += `<option value="${kapal.nama_kapal}">${kapal.nama_kapal}</option>`;
        });
    }

    section.innerHTML = `
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-md font-semibold text-gray-800">Kapal ${sectionIndex} (Biaya Dokumen)</h3>
            ${sectionIndex > 1 ? `<button type="button" onclick="removeDokumenSection(${sectionIndex})" class="px-3 py-1 bg-red-500 hover:bg-red-600 text-white text-sm rounded-lg transition"><i class="fas fa-trash mr-1"></i>Hapus</button>` : ''}
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Nama Kapal <span class="text-red-500">*</span></label>
                <select name="dokumen_sections[${sectionIndex}][kapal]" class="dokumen-kapal-select w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500" required>
                    ${kapalOptions}
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">No. Voyage <span class="text-red-500">*</span></label>
                <div class="flex gap-2">
                    <select name="dokumen_sections[${sectionIndex}][voyage]" class="dokumen-voyage-select w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500" required disabled>
                        <option value="">-- Pilih Kapal Terlebih Dahulu --</option>
                    </select>
                    <input type="text" name="dokumen_sections[${sectionIndex}][voyage]" class="dokumen-voyage-input w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 hidden" disabled placeholder="Ketik No. Voyage">
                    <button type="button" class="dokumen-voyage-manual-btn px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-600 rounded-lg transition" title="Input Manual / Pilih dari List">
                        <i class="fas fa-keyboard"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <div class="mb-4">
            <label for="dokumen-lokasi-${sectionIndex}" class="block text-xs font-medium text-gray-700 mb-1">Lokasi <span class="text-red-500">*</span></label>
            <select id="dokumen-lokasi-${sectionIndex}" name="dokumen_sections[${sectionIndex}][lokasi]" class="dokumen-lokasi-select w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500" required>
                <option value="">-- Pilih Lokasi --</option>
                <option value="jakarta" >Jakarta</option>
                <option value="batam" >Batam</option>
            </select>
        </div>
        <div class="border-t pt-4 mt-2 grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <div class="mb-1 flex items-center justify-between gap-2">
                    <label for="dokumen-vendor-${sectionIndex}" class="text-xs font-medium text-gray-700">Vendor <span class="text-red-500">*</span></label>
                    @can('master-pricelist-biaya-dokumen-create')
                        <button type="button" class="dokumen-add-vendor rounded bg-indigo-100 px-2 py-1 text-xs font-medium text-indigo-700 hover:bg-indigo-200">
                            <i class="fas fa-plus mr-1" aria-hidden="true"></i>Tambah Vendor
                        </button>
                    @endcan
                </div>
                <select id="dokumen-vendor-${sectionIndex}" name="dokumen_sections[${sectionIndex}][vendor_id]" class="dokumen-vendor-select w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500" required>
                    <option value="">-- Pilih Vendor --</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Nomor BL</label>
                <div class="flex gap-2">
                    <select name="dokumen_sections[${sectionIndex}][nomor_bl][]" class="dokumen-bl-select w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500" multiple="multiple" disabled>
                    </select>
                    <input type="text" name="dokumen_sections[${sectionIndex}][nomor_bl]" class="dokumen-bl-input w-full px-3 py-2 border border-gray-300 rounded-lg bg-white focus:ring-2 focus:ring-indigo-500 hidden" disabled placeholder="Ketik No. BL (pisahkan dengan koma)">
                    <button type="button" class="dokumen-bl-manual-btn px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-600 rounded-lg transition" title="Input Manual / Pilih dari List">
                        <i class="fas fa-keyboard"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nominal</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5 text-gray-400">Rp</span>
                    <input type="text" name="dokumen_sections[${sectionIndex}][nominal]"
                           class="dokumen-nominal-input w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500"
                           value="0">
                </div>
                <p class="dokumen-pricelist-info mt-1 text-xs text-indigo-600">Pilih vendor dan BL/kontainer untuk menghitung nominal.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">PPH (2%)</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5 text-gray-400">Rp</span>
                    <input type="text" name="dokumen_sections[${sectionIndex}][pph]"
                           class="dokumen-pph-input w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500"
                           value="0">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Total Biaya</label>
                <div class="relative">
                    <span class="absolute left-3 top-2.5 text-gray-400">Rp</span>
                    <input type="text" name="dokumen_sections[${sectionIndex}][total_biaya]"
                           class="dokumen-total-input w-full pl-10 pr-3 py-2 border border-indigo-200 rounded-lg bg-indigo-50 text-indigo-800 focus:ring-0 cursor-not-allowed"
                           value="0" readonly>
                </div>
            </div>
        </div>
    `;
    
    dokumenSectionsContainer.appendChild(section);
    
    const kapalSelect = section.querySelector('.dokumen-kapal-select');
    const voyageSelect = section.querySelector('.dokumen-voyage-select');
    const voyageInput = section.querySelector('.dokumen-voyage-input');
    const voyageManualBtn = section.querySelector('.dokumen-voyage-manual-btn');
    const vendorSelect = section.querySelector('.dokumen-vendor-select');
    pricelistBiayaDokumenData.forEach(vendor => appendDokumenVendorOption(vendorSelect, vendor));
    const blSelect = section.querySelector('.dokumen-bl-select');
    const blInput = section.querySelector('.dokumen-bl-input');
    const blManualBtn = section.querySelector('.dokumen-bl-manual-btn');
    
    initDokumenSelect2(kapalSelect, '-- Pilih Kapal --');
    initDokumenSelect2(voyageSelect, '-- Pilih Kapal Terlebih Dahulu --');
    initDokumenSelect2(vendorSelect, '-- Pilih Vendor --');
    initDokumenSelect2(blSelect, '-- Pilih Voyage Terlebih Dahulu --');
    
    jQuery(kapalSelect).on('change', function() {
        const kapalId = this.value; // It is nama_kapal in the loop
        blSelect.innerHTML = '';
        blSelect.disabled = true;
        blInput.value = '';
        updateDokumenPricelist(section);
        voyageSelect.innerHTML = '<option value="">-- Memuat... --</option>';
        voyageSelect.disabled = true;
        
        let actualKapalId = null;
        if(typeof allKapalsData !== 'undefined') {
            const kapalObj = allKapalsData.find(k => k.nama_kapal === kapalId);
            if(kapalObj) actualKapalId = kapalObj.id;
        }

        if(kapalId) {
            fetch(`{{ url('biaya-kapal/get-voyages') }}/${encodeURIComponent(kapalId)}`)
                .then(res => res.json())
                .then(data => {
                    let options = '<option value="">-- Pilih Voyage --</option>';
                    if(data.success && data.voyages) {
                        data.voyages.forEach(v => {
                            options += `<option value="${v}">${v}</option>`;
                        });
                    }
                    voyageSelect.innerHTML = options;
                    voyageSelect.disabled = false;
                })
                .catch(err => {
                    console.error('Error fetching voyages:', err);
                    voyageSelect.innerHTML = '<option value="">-- Gagal memuat --</option>';
                });
        } else {
            voyageSelect.innerHTML = '<option value="">-- Pilih Kapal Terlebih Dahulu --</option>';
            blSelect.innerHTML = '<option value="">-- Pilih Voyage Terlebih Dahulu --</option>';
            blSelect.disabled = true;
        }
    });

    jQuery(voyageSelect).on('change', function() {
        const voyageId = this.value;
        blSelect.innerHTML = '<option value="">-- Memuat... --</option>';
        blSelect.disabled = true;
        blInput.value = '';
        updateDokumenPricelist(section);

        if (voyageId) {
            fetch("{{ url('biaya-kapal/get-bls-by-voyages') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ voyages: [voyageId] })
            })
            .then(res => res.json())
            .then(data => {
                let options = '';
                if(data.success && data.bls) {
                    // Satu BL dapat memiliki beberapa kontainer; gabungkan nomor
                    // kontainernya agar terlihat saat pengguna memilih nomor BL.
                    const containersByBl = new Map();
                    Object.values(data.bls).forEach(bl => {
                        if (!bl.nomor_bl) return;

                        if (!containersByBl.has(bl.nomor_bl)) {
                            containersByBl.set(bl.nomor_bl, []);
                        }

                        if (bl.kontainer && !containersByBl.get(bl.nomor_bl).includes(bl.kontainer)) {
                            containersByBl.get(bl.nomor_bl).push(bl.kontainer);
                        }
                    });

                    containersByBl.forEach((containers, nomorBl) => {
                        const containerLabel = containers.length > 0
                            ? ` | Kontainer: ${containers.join(', ')}`
                            : '';
                        options += `<option value="${nomorBl}" data-container-count="${Math.max(1, containers.length)}">BL: ${nomorBl}${containerLabel}</option>`;
                    });
                }
                blSelect.innerHTML = options;
                blSelect.disabled = false;
                updateDokumenPricelist(section);
            })
            .catch(err => {
                console.error('Error fetching BLs:', err);
                blSelect.innerHTML = '<option value="">-- Gagal memuat --</option>';
            });
        } else {
            blSelect.innerHTML = '<option value="">-- Pilih Voyage Terlebih Dahulu --</option>';
            blSelect.disabled = true;
        }
    });

    voyageManualBtn.addEventListener('click', function() {
        if (voyageSelect.classList.contains('hidden')) {
            voyageSelect.classList.remove('hidden');
            voyageInput.classList.add('hidden');
            voyageSelect.disabled = false;
            voyageInput.disabled = true;
            voyageSelect.setAttribute('required', 'required');
            voyageInput.removeAttribute('required');
        } else {
            voyageSelect.classList.add('hidden');
            voyageInput.classList.remove('hidden');
            voyageSelect.disabled = true;
            voyageInput.disabled = false;
            voyageInput.setAttribute('required', 'required');
            voyageSelect.removeAttribute('required');
        }
    });

    blManualBtn.addEventListener('click', function() {
        if (blSelect.classList.contains('hidden')) {
            blSelect.classList.remove('hidden');
            blInput.classList.add('hidden');
            
            blSelect.disabled = (voyageSelect.value === '' && voyageInput.classList.contains('hidden'));
            blInput.disabled = true;
            
            blManualBtn.innerHTML = '<i class="fas fa-keyboard"></i>';
            blManualBtn.title = 'Input Manual';
            
            blSelect.setAttribute('name', `dokumen_sections[${sectionIndex}][nomor_bl][]`);
            blInput.removeAttribute('name');
        } else {
            blSelect.classList.add('hidden');
            blInput.classList.remove('hidden');
            
            blSelect.disabled = true;
            blInput.disabled = false;
            
            blManualBtn.innerHTML = '<i class="fas fa-list"></i>';
            blManualBtn.title = 'Pilih dari List';
            
            blInput.setAttribute('name', `dokumen_sections[${sectionIndex}][nomor_bl]`);
            blSelect.removeAttribute('name');
        }
        updateDokumenPricelist(section);
    });

    jQuery(vendorSelect).on('change', function() {
        updateDokumenPricelist(section);
    });
    jQuery(blSelect).on('change', function() { updateDokumenPricelist(section); });
    blInput.addEventListener('input', function() { updateDokumenPricelist(section); });
    blInput.addEventListener('change', function() { updateDokumenPricelist(section); });

    const nominalInput = section.querySelector('.dokumen-nominal-input');
    const pphInput = section.querySelector('.dokumen-pph-input');
    const totalInput = section.querySelector('.dokumen-total-input');
    
    const attachFormatListeners = (input) => {
        if(!input) return;
        input.addEventListener('input', function(e) {
            let val = this.value.replace(/[^0-9]/g, '');
            if(val) {
                this.value = parseInt(val).toLocaleString('id-ID');
            } else {
                this.value = '0';
            }
            calculateDokumenSection(section);
        });
        
        input.addEventListener('focus', function() {
            if(this.value === '0') this.value = '';
        });
        
        input.addEventListener('blur', function() {
            if(this.value === '') this.value = '0';
        });
    };
    
    attachFormatListeners(nominalInput);
    attachFormatListeners(pphInput);
    
    // Auto calculate PPH based on nominal when nominal changes
    nominalInput.addEventListener('change', function() {
        let nominalValue = parseInt(this.value.replace(/\./g, '')) || 0;
        let pphValue = Math.round(nominalValue * 0.02);
        pphInput.value = pphValue.toLocaleString('id-ID');
        calculateDokumenSection(section);
    });
}

window.removeDokumenSection = function(index) {
    const section = document.querySelector(`.dokumen-section[data-dokumen-section-index="${index}"]`);
    if (section) {
        section.remove();
        calculateAllDokumenSections();
    }
}

function calculateDokumenSection(section) {
    const nominalInput = section.querySelector('.dokumen-nominal-input');
    const pphInput = section.querySelector('.dokumen-pph-input');
    const totalInput = section.querySelector('.dokumen-total-input');
    
    const nominal = parseInt(nominalInput.value.replace(/\./g, '')) || 0;
    const pph = parseInt(pphInput.value.replace(/\./g, '')) || 0;
    
    const total = nominal - pph;
    totalInput.value = total > 0 ? total.toLocaleString('id-ID') : '0';
    
    calculateAllDokumenSections();
}

function getDokumenQuantity(section) {
    const blInput = section.querySelector('.dokumen-bl-input');
    if (!blInput.disabled) {
        return new Set(blInput.value.split(/[,\n]+/).map(value => value.trim()).filter(Boolean)).size;
    }
    const blSelect = section.querySelector('.dokumen-bl-select');
    if (blSelect.disabled) return 0;
    return Array.from(blSelect.selectedOptions).filter(option => option.value).reduce((total, option) => {
        return total + Math.max(1, Number(option.dataset.containerCount) || 1);
    }, 0);
}

function updateDokumenPricelist(section) {
    const vendorSelect = section.querySelector('.dokumen-vendor-select');
    const vendor = vendorSelect.options[vendorSelect.selectedIndex];
    const tariff = vendor && vendor.value ? Number(vendor.dataset.biaya) || 0 : 0;
    const quantity = getDokumenQuantity(section);
    const nominalInput = section.querySelector('.dokumen-nominal-input');
    nominalInput.value = Math.round(tariff * quantity).toLocaleString('id-ID');
    const info = section.querySelector('.dokumen-pricelist-info');
    if (info) {
        info.textContent = `Tarif Rp ${tariff.toLocaleString('id-ID')} × ${quantity} kontainer/BL`;
    }
    // Reuse the nominal change handler to calculate PPh 2% and all form totals.
    nominalInput.dispatchEvent(new Event('change'));
}

function calculateAllDokumenSections() {
    let grandTotal = 0;
    
    document.querySelectorAll('.dokumen-section').forEach(section => {
        const totalInput = section.querySelector('.dokumen-total-input');
        if (totalInput) {
            grandTotal += parseInt(totalInput.value.replace(/\./g, '')) || 0;
        }
    });
    
    // Update main nominal field if it's visible or handle it
    const mainNominalInput = document.getElementById('nominal');
    if (mainNominalInput) {
        mainNominalInput.value = grandTotal > 0 ? grandTotal.toLocaleString('id-ID') : '0';
        
        // Also trigger recalculation of main form totals
        if (typeof calculateTotals === 'function') {
            calculateTotals();
        }
    }
}
