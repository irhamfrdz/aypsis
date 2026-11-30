    const pelindoManifestVoyages = @json($pelindoManifestVoyages);
    const pelindoBarangOptions = @json($pelindoBarangOptions);
    const pelindoKebersihanOptions = @json($pelindoKebersihanOptions);
    const pelindoPalkaOptions = @json($pelindoPalkaOptions);
    const pelindoJumlahUrl = @json(route('biaya-kapal.pelindo-jumlah'));
    const pelindoPenumpukanUrl = @json(route('biaya-kapal.pelindo-penumpukan'));
    const pelindoWrapper = document.getElementById('pelindo_wrapper');
    const pelindoSectionsContainer = document.getElementById('pelindo_sections_container');
    const pelindoCountCache = new Map();
    let pelindoNextSectionIndex = Date.now();
    let pelindoNextTagihanIndex = Date.now();
    let pelindoNextBarangIndex = Date.now();

    async function loadPelindoPenumpukan(section) {
        const panel = section.querySelector('.pelindo-penumpukan-panel');
        const status = panel.querySelector('.pelindo-penumpukan-status');
        const tbody = panel.querySelector('.pelindo-penumpukan-rows');
        const enabled = section.querySelector('.pelindo-penumpukan-enabled');
        const total = panel.querySelector('.pelindo-penumpukan-total');
        const voyageSelect = section.querySelector('.pelindo-voyage-select');
        const rupiah = value => 'Rp ' + Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const kapal = section.querySelector('.pelindo-kapal-select').value;
        const voyage = section.querySelector('.pelindo-voyage-select').value;
        const requestId = String((Number(panel.dataset.requestId) || 0) + 1);
        panel.dataset.requestId = requestId;
        panel.dataset.cents = '0';
        enabled.value = '1';
        total.textContent = '';
        voyageSelect.setCustomValidity('Tunggu sampai data penumpukan selesai dimuat, atau hapus penumpukan.');
        updatePelindoNominal();
        panel.classList.remove('hidden');
        tbody.replaceChildren();
        if (!kapal || !voyage) {
            status.textContent = 'Pilih kapal dan voyage terlebih dahulu.';
            return;
        }
        status.textContent = 'Memuat pergerakan kontainer...';
        const url = new URL(pelindoPenumpukanUrl, window.location.origin);
        url.searchParams.set('kapal', kapal);
        url.searchParams.set('voyage', voyage);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Gagal memuat kontainer penumpukan.');
            if (!section.isConnected || panel.dataset.requestId !== requestId) return;
            (data.containers || []).forEach(container => {
                const tr = document.createElement('tr');
                [container.nomor_kontainer, container.size || '-', container.status_kontainer,
                    container.tanggal_masuk, container.tanggal_naik_kapal, container.lama_hari,
                    `${container.hari_masa_1b} hari × ${rupiah(container.tarif_masa_1b)}`,
                    `${container.hari_masa_2} hari × ${rupiah(container.tarif_masa_2)}`,
                    rupiah(container.biaya_cents / 100)].forEach((value, index) => {
                    const td = document.createElement('td');
                    td.className = index === 8 ? 'p-2 text-right whitespace-nowrap' : 'p-2 whitespace-nowrap';
                    td.textContent = String(value);
                    tr.append(td);
                });
                tbody.append(tr);
            });
            const count = (data.containers || []).length;
            panel.dataset.cents = String(data.total_cents || 0);
            total.textContent = `Total Penumpukan: ${rupiah((data.total_cents || 0) / 100)}`;
            voyageSelect.setCustomValidity(count > 0 ? '' : 'Tidak ada kontainer penumpukan yang memenuhi syarat. Hapus penumpukan untuk melanjutkan.');
            updatePelindoNominal();
            status.textContent = data.message || (count > 0
                ? `${count} kontainer dengan history CY SUNKEL langsung ke ON BOARD pada voyage ini. Lama hari termasuk tanggal masuk dan naik kapal.`
                : 'Tidak ada kontainer dengan history CY SUNKEL langsung ke ON BOARD pada kapal dan voyage ini.');
        } catch (error) {
            if (panel.dataset.requestId === requestId) {
                status.textContent = error.message + ' Klik Tambah Tagihan Penumpukan untuk mencoba lagi.';
                voyageSelect.setCustomValidity(error.message + ' Muat ulang atau hapus penumpukan untuk melanjutkan.');
            }
        }
    }

    function normalizePelindoKapal(namaKapal) {
        return namaKapal.replace(/\./g, '').replace(/\s+/g, ' ').trim().toUpperCase();
    }

    function updatePelindoVoyages(section) {
        const kapalSelect = section.querySelector('.pelindo-kapal-select');
        const voyageSelect = section.querySelector('.pelindo-voyage-select');
        const previous = voyageSelect.dataset.oldValue || voyageSelect.value;
        voyageSelect.replaceChildren(new Option(
            kapalSelect.value ? '-- Pilih Voyage --' : '-- Pilih Kapal Terlebih Dahulu --', ''
        ));
        const voyages = [...new Set(pelindoManifestVoyages
            .filter(item => normalizePelindoKapal(item.nama_kapal) === normalizePelindoKapal(kapalSelect.value))
            .map(item => item.no_voyage))];
        voyages.forEach(voyage => voyageSelect.add(new Option(voyage, voyage)));
        if (voyages.includes(previous)) voyageSelect.value = previous;
        delete voyageSelect.dataset.oldValue;
    }

    function updatePelindoLokasi(tagihan) {
        const lokasiSelect = tagihan.querySelector('.pelindo-lokasi-select');
        const previous = lokasiSelect.value;
        lokasiSelect.replaceChildren(new Option('-- Pilih Lokasi --', ''));
        [...new Set(pelindoBarangOptions
            .map(option => option.lokasi)
            .filter(Boolean))]
            .forEach(lokasi => lokasiSelect.add(new Option(lokasi, lokasi)));
        if ([...lokasiSelect.options].some(option => option.value === previous)) lokasiSelect.value = previous;

        const jenisSelect = tagihan.querySelector('.pelindo-jenis-tagihan-select');
        const previousJenis = jenisSelect.value;
        const lokasiTerpilih = lokasiSelect.value;
        jenisSelect.replaceChildren(new Option(lokasiTerpilih ? '-- Pilih Jenis Tagihan --' : '-- Pilih Lokasi Terlebih Dahulu --', ''));
        [...new Set(pelindoBarangOptions
            .filter(option => option.lokasi === lokasiTerpilih)
            .map(option => option.kegiatan)
            .filter(Boolean))]
            .forEach(kegiatan => jenisSelect.add(new Option(kegiatan, kegiatan)));
        if ([...jenisSelect.options].some(option => option.value === previousJenis)) jenisSelect.value = previousJenis;
        jenisSelect.disabled = !lokasiTerpilih;
    }

    function updatePelindoBarang(tagihan, selectAll = false, autoPopulate = true) {
        const kegiatan = tagihan.querySelector('.pelindo-jenis-tagihan-select').value;
        const lokasi = tagihan.querySelector('.pelindo-lokasi-select').value;
        const options = pelindoBarangOptions.filter(option => option.kegiatan === kegiatan && option.lokasi === lokasi);
        const hasSelection = [...tagihan.querySelectorAll('.pelindo-barang-select')]
            .some(select => select.dataset.oldValue || select.value);
        const populateAll = autoPopulate && options.length > 0 && (selectAll || !hasSelection);
        if (populateAll) {
            const section = tagihan.closest('.pelindo-section');
            const container = tagihan.querySelector('.pelindo-barangs');
            container.replaceChildren();
            options.forEach(option => {
                const holder = document.createElement('div');
                holder.innerHTML = document.getElementById('pelindo_barang_template').innerHTML
                    .replaceAll('__SECTION__', section.dataset.sectionIndex)
                    .replaceAll('__TAGIHAN__', tagihan.dataset.tagihanIndex)
                    .replaceAll('__BARANG__', String(pelindoNextBarangIndex++));
                const row = holder.firstElementChild;
                row.dataset.autoBarang = '1';
                row.querySelector('.pelindo-barang-select').dataset.oldValue = option.value;
                row.querySelectorAll('select, input').forEach(input => {
                    input.disabled = false;
                    input.required = true;
                });
                container.append(row);
            });
        }
        tagihan.querySelectorAll('.pelindo-barang-select').forEach(barangSelect => {
            const previous = barangSelect.dataset.oldValue || barangSelect.value;
            barangSelect.replaceChildren(new Option(
                kegiatan && lokasi ? '-- Pilih Barang --' : '-- Pilih Jenis Tagihan dan Lokasi Terlebih Dahulu --', ''
            ));
            pelindoBarangOptions
                .filter(option => option.kegiatan === kegiatan && option.lokasi === lokasi)
                .forEach(option => {
                    const selectOption = new Option(option.label, option.value);
                    selectOption.dataset.countKey = option.count_key;
                    selectOption.dataset.tarif = option.tarif;
                    barangSelect.add(selectOption);
                });
            if ([...barangSelect.options].some(option => option.value === previous)) {
                barangSelect.value = previous;
            }
            delete barangSelect.dataset.oldValue;
            updatePelindoBiaya(barangSelect.closest('.pelindo-barang-row'));
        });
        refreshPelindoBarangRows(tagihan);
    }

    function updatePelindoBiaya(row) {
        const option = row.querySelector('.pelindo-barang-select').selectedOptions[0];
        const jumlahInput = row.querySelector('.pelindo-jumlah-input');
        const biayaInput = row.querySelector('.pelindo-biaya-input');
        const hint = row.querySelector('.pelindo-biaya-hint');
        const isCargo = option?.dataset.countKey === '|cargo';
        jumlahInput.step = isCargo ? '0.001' : '1';
        jumlahInput.min = isCargo ? '0.001' : '1';
        const tarif = Number(option?.dataset.tarif);
        const jumlah = Number(jumlahInput.value);
        if (!option?.value || jumlahInput.value === '' || !Number.isFinite(tarif) || !Number.isFinite(jumlah)) {
            biayaInput.value = '';
            biayaInput.dataset.cents = '';
            hint.textContent = 'Tarif Pricelist Pelindo × Jumlah.';
        } else {
            const biayaCents = Math.round(Math.round(tarif * 100) * jumlah);
            biayaInput.dataset.cents = String(biayaCents);
            biayaInput.value = (biayaCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
            hint.textContent = `Tarif Rp ${tarif.toLocaleString('id-ID', { maximumFractionDigits: 2 })} × ${jumlah} ${isCargo ? 'ton' : 'barang'}.`;
        }
        updatePelindoNominal();
    }

    function getPelindoCounts(kapal, voyage) {
        const key = `${kapal}|${voyage}`;
        if (!pelindoCountCache.has(key)) {
            const url = new URL(pelindoJumlahUrl, window.location.origin);
            url.searchParams.set('kapal', kapal);
            url.searchParams.set('voyage', voyage);
            const request = fetch(url, { headers: { Accept: 'application/json' } })
                .then(response => {
                    if (!response.ok) throw new Error('Gagal mengambil jumlah dari manifest.');
                    return response.json();
                })
                .then(data => data.counts || {})
                .catch(error => {
                    pelindoCountCache.delete(key);
                    throw error;
                });
            pelindoCountCache.set(key, request);
        }
        return pelindoCountCache.get(key);
    }

    async function updatePelindoJumlah(row) {
        const section = row.closest('.pelindo-section');
        const kapal = section.querySelector('.pelindo-kapal-select').value;
        const voyage = section.querySelector('.pelindo-voyage-select').value;
        const barangSelect = row.querySelector('.pelindo-barang-select');
        const barang = barangSelect.value;
        const countKey = barangSelect.selectedOptions[0]?.dataset.countKey;
        const jumlahInput = row.querySelector('.pelindo-jumlah-input');
        const hint = row.querySelector('.pelindo-jumlah-hint');
        const selection = `${kapal}|${voyage}|${barang}`;
        row.dataset.countSelection = selection;
        if (!kapal || !voyage || !barang || row.dataset.manualJumlah === '1') return;

        hint.textContent = 'Menghitung jumlah dari manifest...';
        try {
            const counts = await getPelindoCounts(kapal, voyage);
            if (!row.isConnected || row.dataset.countSelection !== selection || row.dataset.manualJumlah === '1') return;
            const count = Number(counts[countKey] || 0);
            if (count <= 0 && row.dataset.autoBarang === '1') {
                const tagihan = row.closest('.pelindo-tagihan');
                row.remove();
                refreshPelindoBarangRows(tagihan);
                updatePelindoNominal();
                return;
            }
            jumlahInput.value = count > 0 ? count : '';
            hint.textContent = count > 0
                ? (countKey === '|cargo'
                    ? 'Total tonnage Cargo dari manifest; dapat disesuaikan.'
                    : 'Jumlah dari manifest; dapat disesuaikan.')
                : 'Barang ini tidak ditemukan pada manifest. Isi jumlah secara manual bila diperlukan.';
            updatePelindoBiaya(row);
        } catch (error) {
            if (row.dataset.countSelection === selection) {
                hint.textContent = 'Jumlah tidak dapat dimuat. Isi secara manual.';
            }
        }
    }

    function resetPelindoJumlah(container) {
        container.querySelectorAll('.pelindo-barang-row').forEach(row => {
            row.dataset.manualJumlah = '';
            row.dataset.countSelection = '';
            row.querySelector('.pelindo-jumlah-input').value = '';
            row.querySelector('.pelindo-jumlah-hint').textContent = 'Terisi otomatis dari manifest kapal dan voyage; dapat disesuaikan.';
            updatePelindoBiaya(row);
        });
    }

    function updatePelindoNominal() {
        if (!(selectedJenisBiaya.nama || '').toLowerCase().includes('tagihan pelindo')) return;
        const rows = [...pelindoSectionsContainer.querySelectorAll('.pelindo-barang-row')];
        const barangCents = rows.reduce((sum, row) =>
            sum + (Number(row.querySelector('.pelindo-biaya-input').dataset.cents) || 0), 0);
        const adminInput = document.getElementById('pelindo_biaya_admin_nota');
        const palkaJumlahInput = document.getElementById('pelindo_jumlah_palka');
        const palkaBiayaInput = document.getElementById('pelindo_biaya_palka');
        const palkaHint = document.getElementById('pelindo_palka_hint');
        const kebersihanInput = document.getElementById('pelindo_biaya_kebersihan');
        const kebersihanHint = document.getElementById('pelindo_kebersihan_hint');
        const locations = [...new Set([...pelindoSectionsContainer.querySelectorAll('.pelindo-lokasi-select')]
            .map(input => input.value).filter(Boolean))];
        const matchingPricelists = locations.length === 1
            ? pelindoKebersihanOptions.filter(item => item.lokasi === locations[0])
            : [];
        const kebersihanCents = matchingPricelists.length === 1
            ? Math.round(Number(matchingPricelists[0].tarif) * 100)
            : 0;
        const matchingPalkaPricelists = locations.length === 1
            ? pelindoPalkaOptions.filter(item => item.lokasi === locations[0])
            : [];
        const palkaJumlah = Number(palkaJumlahInput.value || 0);
        const palkaTarif = matchingPalkaPricelists.length === 1 ? Number(matchingPalkaPricelists[0].tarif) : 0;
        const palkaCents = palkaJumlah > 0 && Number.isFinite(palkaTarif)
            ? Math.round(Math.round(palkaTarif * 100) * palkaJumlah)
            : 0;
        palkaBiayaInput.value = palkaJumlah > 0 && matchingPalkaPricelists.length === 1
            ? (palkaCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 })
            : '';
        palkaBiayaInput.dataset.cents = String(palkaCents);
        palkaHint.textContent = palkaJumlah <= 0
            ? 'Masukkan jumlah palka; biaya dihitung dari tarif Pricelist Pelindo.'
            : locations.length !== 1
                ? 'Pilih satu lokasi tagihan untuk menentukan tarif Palka.'
                : matchingPalkaPricelists.length === 0
                    ? 'Tarif Palka aktif untuk lokasi ini belum tersedia.'
                    : matchingPalkaPricelists.length > 1
                        ? 'Terdapat lebih dari satu tarif Palka aktif untuk lokasi ini.'
                        : `Tarif Rp ${palkaTarif.toLocaleString('id-ID', { maximumFractionDigits: 2 })} × ${palkaJumlah} palka.`;
        adminInput.value = '10.000';
        kebersihanInput.value = matchingPricelists.length === 1
            ? (kebersihanCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 })
            : '';
        kebersihanHint.textContent = locations.length > 1
            ? 'Pilih satu lokasi yang sama untuk semua jenis tagihan.'
            : locations.length === 0
                ? 'Pilih lokasi tagihan untuk melihat tarif Kebersihan.'
                : matchingPricelists.length === 0
                    ? 'Tarif Kebersihan aktif untuk lokasi ini belum tersedia.'
                    : matchingPricelists.length > 1
                        ? 'Terdapat lebih dari satu tarif Kebersihan aktif untuk lokasi ini.'
                        : `Tarif Kebersihan dari Pricelist Pelindo ${locations[0]}.`;
        const extraCents = 1000000 + kebersihanCents + palkaCents;
        const penumpukanCents = [...pelindoSectionsContainer.querySelectorAll('.pelindo-section')]
            .filter(section => section.querySelector('.pelindo-penumpukan-enabled').value === '1')
            .reduce((sum, section) => sum + (Number(section.querySelector('.pelindo-penumpukan-panel').dataset.cents) || 0), 0);
        const subtotalCents = barangCents + extraCents + penumpukanCents;
        const adjustmentInput = document.getElementById('pelindo_adjustment');
        const adjustmentCents = (Number(adjustmentInput.value.replace(/\./g, '')) || 0) * 100;
        const grandTotalCents = subtotalCents + adjustmentCents;
        const hasCompleteRow = rows.some(row =>
            row.querySelector('.pelindo-jumlah-input').value !== '' &&
            row.querySelector('.pelindo-biaya-input').value !== ''
        );
        const showTotal = hasCompleteRow || locations.length > 0 || palkaJumlah > 0;
        document.getElementById('pelindo_subtotal').value = showTotal
            ? (subtotalCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : '';
        document.getElementById('pelindo_grand_total').value = showTotal
            ? (grandTotalCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : '';
        nominalInput.value = showTotal
            ? (Math.max(grandTotalCents, 0) / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 }) : '';
    }

    const pelindoAdjustmentInput = document.getElementById('pelindo_adjustment');
    function formatPelindoAdjustment() {
        const value = pelindoAdjustmentInput.value.trim();
        const negative = value.startsWith('-');
        const digits = value.replace(/\D/g, '');
        pelindoAdjustmentInput.value = digits
            ? `${negative ? '-' : ''}${Number(digits).toLocaleString('id-ID')}`
            : negative ? '-' : '';
    }
    formatPelindoAdjustment();
    pelindoAdjustmentInput.addEventListener('input', function () {
        formatPelindoAdjustment();
        updatePelindoNominal();
    });
    pelindoAdjustmentInput.addEventListener('blur', function () {
        if (!this.value || this.value === '-') this.value = '0';
        updatePelindoNominal();
    });
    document.getElementById('pelindo_jumlah_palka').addEventListener('input', updatePelindoNominal);

    function refreshPelindoSections() {
        const sections = [...pelindoSectionsContainer.querySelectorAll('.pelindo-section')];
        sections.forEach((section, index) => {
            section.querySelector('.pelindo-section-title').textContent = `Kapal ${index + 1} (Tagihan Pelindo)`;
            section.querySelector('.pelindo-remove-kapal').classList.toggle('hidden', sections.length === 1);
            refreshPelindoTagihans(section);
        });
    }

    function refreshPelindoTagihans(section) {
        const tagihans = [...section.querySelectorAll('.pelindo-tagihan')];
        tagihans.forEach((tagihan, index) => {
            tagihan.querySelector('.pelindo-tagihan-title').textContent = `Jenis Tagihan ${index + 1}`;
            tagihan.querySelector('.pelindo-remove-tagihan').classList.toggle('hidden', tagihans.length === 1);
            refreshPelindoBarangRows(tagihan);
        });
    }

    function refreshPelindoBarangRows(tagihan) {
        const rows = [...tagihan.querySelectorAll('.pelindo-barang-row')];
        rows.forEach((row, index) => {
            row.querySelector('.pelindo-remove-barang').classList.toggle('hidden', rows.length === 1);
        });
    }

    pelindoWrapper.querySelectorAll('.pelindo-add-kapal').forEach(button => {
        button.addEventListener('click', function () {
            const template = document.getElementById('pelindo_card_template').innerHTML;
            const holder = document.createElement('div');
            holder.innerHTML = template.replaceAll('__INDEX__', String(pelindoNextSectionIndex++));
            const section = holder.firstElementChild;
            pelindoSectionsContainer.append(section);
            section.querySelectorAll('select, input').forEach(input => {
                input.disabled = false;
                input.required = true;
            });
            refreshPelindoSections();
            section.querySelectorAll('.pelindo-tagihan').forEach(tagihan => updatePelindoLokasi(tagihan));
            section.querySelector('.pelindo-kapal-select').focus();
        });
    });

    pelindoSectionsContainer.addEventListener('click', function (event) {
        if (event.target.closest('.pelindo-add-penumpukan')) {
            loadPelindoPenumpukan(event.target.closest('.pelindo-section'));
            return;
        }
        if (event.target.closest('.pelindo-remove-penumpukan')) {
            const panel = event.target.closest('.pelindo-penumpukan-panel');
            panel.dataset.requestId = String((Number(panel.dataset.requestId) || 0) + 1);
            panel.classList.add('hidden');
            panel.querySelector('.pelindo-penumpukan-rows').replaceChildren();
            panel.dataset.cents = '0';
            const section = panel.closest('.pelindo-section');
            section.querySelector('.pelindo-penumpukan-enabled').value = '0';
            section.querySelector('.pelindo-voyage-select').setCustomValidity('');
            updatePelindoNominal();
            return;
        }
        const addTagihanButton = event.target.closest('.pelindo-add-tagihan');
        if (addTagihanButton) {
            const section = addTagihanButton.closest('.pelindo-section');
            const holder = document.createElement('div');
            holder.innerHTML = document.getElementById('pelindo_tagihan_template').innerHTML
                .replaceAll('__SECTION__', section.dataset.sectionIndex)
                .replaceAll('__TAGIHAN__', String(pelindoNextTagihanIndex++));
            const tagihan = holder.firstElementChild;
            section.querySelector('.pelindo-tagihans').append(tagihan);
            tagihan.querySelectorAll('select, input').forEach(input => {
                input.disabled = false;
                input.required = true;
            });
            refreshPelindoTagihans(section);
            updatePelindoLokasi(tagihan);
            tagihan.querySelector('.pelindo-jenis-tagihan-select').focus();
            return;
        }

        if (event.target.closest('.pelindo-remove-tagihan')) {
            const section = event.target.closest('.pelindo-section');
            event.target.closest('.pelindo-tagihan').remove();
            refreshPelindoTagihans(section);
            updatePelindoNominal();
            return;
        }

        const addBarangButton = event.target.closest('.pelindo-add-barang');
        if (addBarangButton) {
            const section = addBarangButton.closest('.pelindo-section');
            const tagihan = addBarangButton.closest('.pelindo-tagihan');
            const holder = document.createElement('div');
            holder.innerHTML = document.getElementById('pelindo_barang_template').innerHTML
                .replaceAll('__SECTION__', section.dataset.sectionIndex)
                .replaceAll('__TAGIHAN__', tagihan.dataset.tagihanIndex)
                .replaceAll('__BARANG__', String(pelindoNextBarangIndex++));
            const row = holder.firstElementChild;
            tagihan.querySelector('.pelindo-barangs').append(row);
            row.querySelectorAll('select, input').forEach(input => {
                input.disabled = false;
                input.required = true;
            });
            refreshPelindoBarangRows(tagihan);
            updatePelindoBarang(tagihan, false, false);
            row.querySelector('.pelindo-barang-select').focus();
            return;
        }

        if (event.target.closest('.pelindo-remove-barang')) {
            const tagihan = event.target.closest('.pelindo-tagihan');
            event.target.closest('.pelindo-barang-row').remove();
            refreshPelindoBarangRows(tagihan);
            updatePelindoNominal();
            return;
        }

        if (event.target.closest('.pelindo-remove-kapal')) {
            event.target.closest('.pelindo-section').remove();
            refreshPelindoSections();
            updatePelindoNominal();
        }
    });

    pelindoSectionsContainer.addEventListener('change', function (event) {
        const section = event.target.closest('.pelindo-section');
        if (event.target.matches('.pelindo-kapal-select')) {
            section.querySelector('.pelindo-voyage-select').value = '';
            updatePelindoVoyages(section);
            resetPelindoJumlah(section);
            if (!section.querySelector('.pelindo-penumpukan-panel').classList.contains('hidden')) loadPelindoPenumpukan(section);
        } else if (event.target.matches('.pelindo-voyage-select')) {
            section.querySelectorAll('.pelindo-tagihan').forEach(tagihan => updatePelindoBarang(tagihan, true));
            resetPelindoJumlah(section);
            section.querySelectorAll('.pelindo-barang-row').forEach(updatePelindoJumlah);
            if (!section.querySelector('.pelindo-penumpukan-panel').classList.contains('hidden')) loadPelindoPenumpukan(section);
        } else if (event.target.matches('.pelindo-jenis-tagihan-select')) {
            const tagihan = event.target.closest('.pelindo-tagihan');
            tagihan.querySelectorAll('.pelindo-barang-select').forEach(select => {
                select.value = '';
                delete select.dataset.oldValue;
            });
            updatePelindoLokasi(tagihan);
            updatePelindoBarang(tagihan, true);
            resetPelindoJumlah(tagihan);
            tagihan.querySelectorAll('.pelindo-barang-row').forEach(updatePelindoJumlah);
        } else if (event.target.matches('.pelindo-lokasi-select')) {
            const tagihan = event.target.closest('.pelindo-tagihan');
            tagihan.querySelector('.pelindo-jenis-tagihan-select').value = '';
            updatePelindoLokasi(tagihan);
            tagihan.querySelectorAll('.pelindo-barang-select').forEach(select => {
                select.value = '';
                delete select.dataset.oldValue;
            });
            updatePelindoBarang(tagihan);
            resetPelindoJumlah(tagihan);
        } else if (event.target.matches('.pelindo-barang-select')) {
            const row = event.target.closest('.pelindo-barang-row');
            delete row.dataset.autoBarang;
            row.dataset.manualJumlah = '';
            row.dataset.countSelection = '';
            row.querySelector('.pelindo-jumlah-input').value = '';
            updatePelindoBiaya(row);
            updatePelindoJumlah(row);
        }
    });

    pelindoSectionsContainer.addEventListener('input', function (event) {
        if (event.target.matches('.pelindo-jumlah-input')) {
            const row = event.target.closest('.pelindo-barang-row');
            row.dataset.manualJumlah = '1';
            updatePelindoBiaya(row);
        }
    });

    pelindoSectionsContainer.querySelectorAll('.pelindo-section').forEach(section => {
        updatePelindoVoyages(section);
        section.querySelectorAll('.pelindo-tagihan').forEach(tagihan => {
            updatePelindoLokasi(tagihan);
            updatePelindoBarang(tagihan);
        });
        section.querySelectorAll('.pelindo-barang-row').forEach(row => {
            row.dataset.manualJumlah = row.querySelector('.pelindo-jumlah-input').value ? '1' : '';
            updatePelindoJumlah(row);
        });
        if (section.querySelector('.pelindo-penumpukan-enabled').value === '1') loadPelindoPenumpukan(section);
    });
    refreshPelindoSections();

    jenisBiayaSelect.addEventListener('change', function () {
        if ((selectedJenisBiaya.nama || '').toLowerCase().includes('tagihan pelindo')) {
            updatePelindoNominal();
        }
    });

    window.addEventListener('DOMContentLoaded', function () {
        if (jenisBiayaSelect.value && selectedJenisBiaya.nama.toLowerCase().includes('tagihan pelindo')) {
            jenisBiayaSelect.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
