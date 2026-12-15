function updateDokumenBankVisibility() {
    const wrapper = document.getElementById('bank_id_wrapper');
    if (!wrapper) return;

    const hasBatam = Array.from(dokumenSectionsContainer.querySelectorAll('.dokumen-lokasi-select'))
        .some(select => select.value === 'batam');
    wrapper.classList.toggle('hidden', !hasBatam);
    wrapper.querySelector('select').disabled = !hasBatam;
}

function setupDokumenPayment(section, nominalInput, pphInput) {
    const lokasiSelect = section.querySelector('.dokumen-lokasi-select');
    const percentInput = section.querySelector('.dokumen-pph-percent');
    const percentWrapper = section.querySelector('.dokumen-pph-percent-wrapper');
    const pphLabel = section.querySelector('.dokumen-pph-label');

    function recalculatePph() {
        const percent = percentInput.disabled || percentInput.value === '' ? 2 : percentInput.valueAsNumber;
        const nominal = parseInt(nominalInput.value.replace(/\./g, ''), 10) || 0;
        pphInput.value = Math.round(nominal * percent / 100).toLocaleString('id-ID');
        calculateDokumenSection(section);
    }

    function updateLocation() {
        const isBatam = lokasiSelect.value === 'batam';
        percentWrapper.classList.toggle('hidden', !isBatam);
        percentInput.disabled = !isBatam;
        pphInput.readOnly = isBatam && percentInput.value !== '';
        pphLabel.textContent = isBatam ? 'Potongan PPh' : 'PPh (2%)';
        updateDokumenBankVisibility();
    }

    lokasiSelect.addEventListener('change', function() {
        if (!percentInput.value) percentInput.value = '2';
        updateLocation();
        recalculatePph();
    });
    percentInput.addEventListener('input', function() {
        updateLocation();
        if (percentInput.value && percentInput.validity.valid) recalculatePph();
    });
    nominalInput.addEventListener('input', function() {
        if (!percentInput.disabled && percentInput.value && percentInput.validity.valid) recalculatePph();
    });
    nominalInput.addEventListener('change', recalculatePph);
    updateLocation();
}
