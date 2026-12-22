    const pelindoManifestVoyages = @json($pelindoManifestVoyages);
    const pelindoBarangOptions = @json($pelindoBarangOptions);
    const pelindoKebersihanOptions = @json($pelindoKebersihanOptions);
    const pelindoPalkaOptions = @json($pelindoPalkaOptions);
    const pelindoJumlahUrl = @json($invoicePelindoJumlahUrl ?? route('biaya-kapal.pelindo-jumlah'));
    const pelindoPenumpukanUrl = @json($invoicePelindoPenumpukanUrl ?? route('biaya-kapal.pelindo-penumpukan'));
    const pelindoRcUrl = @json($invoicePelindoRcUrl ?? route('biaya-kapal.pelindo-rc'));
    const pelindoWrapper = document.getElementById('pelindo_wrapper');
    const pelindoSectionsContainer = document.getElementById('pelindo_sections_container');
    const pelindoCountCache = new Map();
    let pelindoNextSectionIndex = Date.now();
    let pelindoNextTagihanIndex = Date.now();
    let pelindoNextBarangIndex = Date.now();
    let pelindoNextRcIndex = Date.now();
    const pelindoRcOptions = new WeakMap();
    const pelindoRcActivities = new WeakMap();

    function destroyPelindoRcSelects(root) {
        if (typeof jQuery === 'undefined' || !jQuery.fn.select2) return;
        jQuery(root).find('.pelindo-rc-select').each(function () {
            jQuery(this).off('.pelindoRc');
            if (jQuery(this).hasClass('select2-hidden-accessible')) jQuery(this).select2('destroy');
        });
    }

    function updatePelindoRc(section) {
        const panel = section.querySelector('.pelindo-rc-panel');
        const rows = [...panel.querySelectorAll('.pelindo-rc-row')];
        const selected = rows.map(row => row.querySelector('select').value).filter(Boolean);
        let totalCents = 0;
        rows.forEach(row => {
            const select = row.querySelector('select');
            const option = select.selectedOptions[0];
            const duplicate = select.value && selected.filter(value => value === select.value).length > 1;
            const available = option?.dataset.available === '1';
            select.setCustomValidity(duplicate ? 'Kontainer RC ini sudah dipilih.' : select.value && !available ? 'Kontainer atau tarif RC tidak tersedia untuk kapal/voyage ini.' : '');
            [...select.options].forEach(item => {
                item.disabled = item.value !== '' && (item.dataset.available !== '1' || (item.value !== select.value && selected.includes(item.value)));
            });
            let cents = available ? Math.round(Number(option.dataset.tarif) * 100) : 0;
            const activityData = pelindoRcActivities.get(section);
            if (activityData?.enabled) {
                const detail = row.querySelector('.pelindo-rc-activities');
                if (row.dataset.container !== select.value) {
                    row.dataset.container = select.value;
                    detail.replaceChildren();
                    const container = (pelindoRcOptions.get(section) || []).find(item => item.nomor_kontainer === select.value);
                    if (container) {
                        const table = document.createElement('table');
                        table.className = 'w-full text-sm';
                        table.innerHTML = '<thead><tr class="border-b"><th>Aktivitas</th><th>S/T/S</th><th>Box</th><th>Itm</th><th>Tarif</th><th>Total</th><th class="p-2">Aksi Biaya</th></tr></thead>';
                        const body = document.createElement('tbody');
                        const saved = activityData.previous[select.value];
                        activityData.prices.filter(price => String(price.ukuran).replace(/\D/g, '') === String(container.size)
                            && ['full', 'empty'].includes(String(price.status_kontainer).trim().toLowerCase())).forEach(price => {
                            const tr = document.createElement('tr');
                            tr.className = 'border-b';
                            const cell = document.createElement('td');
                            cell.hidden = true;
                            const check = document.createElement('input');
                            check.type = 'checkbox';
                            check.setAttribute('aria-label', `Tagih ${price.kegiatan} ${price.status_kontainer}`);
                            check.name = `pelindo_sections[${section.dataset.sectionIndex}][rc_kegiatan][${select.value}][]`;
                            check.value = price.id;
                            check.dataset.cents = String(Math.round(Number(price.tarif) * 100));
                            check.checked = !saved || saved.map(String).includes(String(price.id));
                            check.addEventListener('change', () => updatePelindoRc(section));
                            cell.append(check);
                            tr.append(cell);
                            [price.kegiatan, `${container.size}/DRY/${String(price.status_kontainer).toLowerCase() === 'empty' ? 'E' : 'F'}`, 1, 1,
                                Number(price.tarif).toLocaleString('id-ID'), Number(price.tarif).toLocaleString('id-ID')].forEach(value => {
                                const td = document.createElement('td'); td.className = 'p-2'; td.textContent = value; tr.append(td);
                            });
                            tr.lastElementChild.classList.add('pelindo-rc-activity-total');
                            if (['masa 2', 'masa 3'].includes(String(price.kegiatan).trim().toLowerCase())) {
                                const dayCell = tr.children[4];
                                dayCell.replaceChildren();
                                const days = document.createElement('input');
                                days.type = 'number';
                                days.min = '1';
                                days.max = '4294967295';
                                days.step = '1';
                                days.required = true;
                                days.className = 'pelindo-rc-days w-20 rounded border px-2 py-1';
                                days.name = `pelindo_sections[${section.dataset.sectionIndex}][rc_hari][${select.value}][${price.id}]`;
                                days.value = activityData.days[select.value]?.[price.id] ?? 1;
                                days.setAttribute('aria-label', `Jumlah hari ${price.kegiatan} ${price.status_kontainer}`);
                                days.addEventListener('input', () => updatePelindoRc(section));
                                dayCell.append(days, document.createTextNode(' hari'));
                            }
                            const actionCell = document.createElement('td');
                            actionCell.className = 'p-2 whitespace-nowrap';
                            const toggle = document.createElement('button');
                            toggle.type = 'button';
                            toggle.className = 'pelindo-rc-toggle-activity rounded border px-3 py-2 text-sm font-semibold';
                            toggle.addEventListener('click', () => {
                                check.checked = !check.checked;
                                updatePelindoRc(section);
                            });
                            actionCell.append(toggle);
                            tr.append(actionCell);
                            body.append(tr);
                        });
                        table.append(body); detail.append(table);
                    }
                }
                detail.querySelectorAll('input[type="checkbox"]').forEach(check => {
                    const activityRow = check.closest('tr');
                    const days = activityRow.querySelector('.pelindo-rc-days');
                    const quantity = days ? Number(days.value) : 1;
                    if (days) {
                        days.disabled = !check.checked;
                        activityData.days[select.value] ??= {};
                        activityData.days[select.value][check.value] = days.value;
                    }
                    check.dataset.totalCents = String(Number(check.dataset.cents) * quantity);
                    const toggle = activityRow.querySelector('.pelindo-rc-toggle-activity');
                    activityRow.classList.toggle('bg-gray-100', !check.checked);
                    activityRow.classList.toggle('text-gray-400', !check.checked);
                    activityRow.children[1].classList.toggle('line-through', !check.checked);
                    toggle.textContent = check.checked ? 'Keluarkan biaya' : 'Masukkan kembali';
                    toggle.classList.toggle('text-red-600', check.checked);
                    toggle.classList.toggle('text-blue-600', !check.checked);
                    toggle.setAttribute('aria-label', `${toggle.textContent}: ${activityRow.children[1].textContent} ${activityRow.children[2].textContent}`);
                    activityRow.querySelector('.pelindo-rc-activity-total').textContent = check.checked
                        ? (Number(check.dataset.totalCents) / 100).toLocaleString('id-ID') : '0 (Tidak ditagih)';
                });
                const checks = [...detail.querySelectorAll('input:checked')];
                cents = checks.reduce((sum, check) => sum + Number(check.dataset.totalCents), 0);
                if (available && !duplicate) select.setCustomValidity(checks.length ? '' : 'Pilih minimal satu kegiatan RC untuk kontainer ini.');
                if (select.value) activityData.previous[select.value] = checks.map(check => check.value);
            }
            totalCents += cents;
            row.querySelector('.pelindo-rc-biaya').textContent = 'Rp ' + (cents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        });
        panel.dataset.cents = String(totalCents);
        panel.querySelector('.pelindo-rc-total').textContent = 'Total RC: Rp ' + (totalCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        updatePelindoNominal();
    }

    function addPelindoRcRow(section, previous = '') {
        const panel = section.querySelector('.pelindo-rc-panel');
        const row = document.createElement('div');
        row.className = 'pelindo-rc-row flex flex-wrap items-center gap-2';
        const select = document.createElement('select');
        select.name = `pelindo_sections[${section.dataset.sectionIndex}][rc][${pelindoNextRcIndex++}]`;
        select.className = 'pelindo-rc-select min-w-0 flex-1 rounded border border-gray-300 px-2 py-1.5 text-sm';
        select.setAttribute('aria-label', 'Kontainer RC');
        select.required = true;
        select.disabled = !(selectedJenisBiaya.nama || '').toLowerCase().includes('tagihan pelindo');
        select.add(new Option('-- Pilih Kontainer RC --', ''));
        (pelindoRcOptions.get(section) || []).forEach(container => {
            const label = `${container.nomor_kontainer} — ${container.size || '-'}ft ${container.status_kontainer} — ${container.error || 'Rp ' + Number(container.tarif).toLocaleString('id-ID')}`;
            const option = new Option(label, container.nomor_kontainer);
            option.dataset.available = container.error ? '0' : '1';
            option.dataset.tarif = container.tarif ?? '';
            select.add(option);
        });
        if (previous && ![...select.options].some(option => option.value === previous)) select.add(new Option(previous + ' — tidak tersedia pada manifest', previous));
        select.value = previous;
        const amount = document.createElement('span');
        amount.className = 'pelindo-rc-biaya w-32 flex-shrink-0 text-right text-sm font-semibold';
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'pelindo-remove-rc-row rounded bg-red-500 px-2 py-1.5 text-sm text-white hover:bg-red-600';
        remove.setAttribute('aria-label', 'Hapus kontainer RC');
        remove.innerHTML = '<i class="fas fa-trash text-xs" aria-hidden="true"></i>';
        const detail = document.createElement('div');
        detail.className = 'pelindo-rc-activities w-full overflow-x-auto';
        row.append(select, amount, remove, detail);
        panel.querySelector('.pelindo-rc-rows').append(row);
        if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
            jQuery(select).select2({
                width: '100%',
                placeholder: '-- Cari / Pilih Nomor Kontainer RC --',
                minimumResultsForSearch: 0,
                language: { noResults: () => 'Nomor kontainer tidak ditemukan' },
                matcher: (params, data) => {
                    if (!data.id || data.element?.disabled) return null;
                    const term = (params.term || '').replace(/\s+/g, '').toUpperCase();
                    return String(data.id).toUpperCase().includes(term) ? data : null;
                }
            }).on('change.pelindoRc', () => updatePelindoRc(section));
        }
        updatePelindoRc(section);
    }

    async function loadPelindoRc(section, previous = []) {
        const panel = section.querySelector('.pelindo-rc-panel');
        const guard = panel.querySelector('.pelindo-rc-guard');
        const status = panel.querySelector('.pelindo-rc-status');
        const addButton = panel.querySelector('.pelindo-add-rc-row');
        const requestId = String((Number(panel.dataset.requestId) || 0) + 1);
        panel.dataset.requestId = requestId;
        panel.dataset.cents = '0';
        panel.classList.remove('hidden');
        destroyPelindoRcSelects(panel);
        panel.querySelector('.pelindo-rc-rows').replaceChildren();
        panel.querySelector('.pelindo-rc-total').textContent = '';
        pelindoRcOptions.delete(section);
        pelindoRcActivities.delete(section);
        addButton.disabled = true;
        guard.disabled = false;
        guard.setCustomValidity('Tunggu data RC selesai dimuat atau hapus Tagihan RC.');
        updatePelindoNominal();
        const kapal = section.querySelector('.pelindo-kapal-select').value;
        const voyage = section.querySelector('.pelindo-voyage-select').value;
        if (!kapal || !voyage) {
            status.textContent = 'Pilih kapal dan voyage terlebih dahulu.';
            return;
        }
        status.textContent = 'Memuat pilihan kontainer RC...';
        const locations = [...new Set([...section.querySelectorAll('.pelindo-lokasi-select')].map(select => select.value).filter(Boolean))];
        if (locations.length !== 1) {
            status.textContent = 'Pilih satu lokasi tagihan sebelum menambahkan RC.';
            guard.setCustomValidity(status.textContent);
            return;
        }
        const tier = locations[0] === 'Tanjung Pinang' ? 'masa 1' : 'masa 1b';
        const url = new URL(pelindoRcUrl, window.location.origin);
        url.searchParams.set('kapal', kapal);
        url.searchParams.set('voyage', voyage);
        url.searchParams.set('lokasi', locations[0]);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('Pilihan kontainer RC tidak dapat dimuat.');
            const data = await response.json();
            if (!section.isConnected || panel.dataset.requestId !== requestId) return;
            pelindoRcOptions.set(section, data.containers || []);
            pelindoRcActivities.set(section, { enabled: data.activity_mode, prices: data.activities || [], previous: JSON.parse(panel.dataset.oldActivities || '{}'), days: JSON.parse(panel.dataset.oldDays || '{}') });
            const available = (data.containers || []).some(container => !container.error);
            guard.setCustomValidity(available ? '' : 'Tidak ada kontainer dengan tarif RC yang tersedia. Hapus Tagihan RC untuk melanjutkan.');
            addButton.disabled = !available;
            status.textContent = data.activity_mode ? `Semua biaya RC ${locations[0]} sesuai ukuran kontainer ditampilkan dan dipilih otomatis. Keluarkan biaya yang tidak ditagih. Isi jumlah hari masa 2 atau masa 3 yang tersedia pada kolom Itm; total = jumlah hari x tarif.` : available ? `Pilih kontainer RC. Tarif ${tier} ${locations[0]}, satu kali per kontainer.` : `Tidak ada kontainer dengan tarif ${tier} ${locations[0]} yang tersedia pada kapal/voyage ini.`;
            (previous.length ? previous : ['']).forEach(value => addPelindoRcRow(section, value));
        } catch (error) {
            if (panel.dataset.requestId === requestId) {
                status.textContent = error.message + ' Klik Tambah Tagihan RC untuk mencoba lagi.';
                guard.setCustomValidity(error.message + ' Muat ulang atau hapus Tagihan RC untuk melanjutkan.');
            }
        }
    }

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
        const locations = [...new Set([...section.querySelectorAll('.pelindo-lokasi-select')].map(select => select.value).filter(Boolean))];
        if (locations.length !== 1) {
            status.textContent = 'Pilih satu lokasi tagihan sebelum menambahkan penumpukan.';
            voyageSelect.setCustomValidity(status.textContent);
            return;
        }
        const url = new URL(pelindoPenumpukanUrl, window.location.origin);
        url.searchParams.set('kapal', kapal);
        url.searchParams.set('voyage', voyage);
        url.searchParams.set('lokasi', locations[0]);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Gagal memuat kontainer penumpukan.');
            if (!section.isConnected || panel.dataset.requestId !== requestId) return;
            const isPinang = data.lokasi === 'Tanjung Pinang';
            panel.querySelector('.pelindo-penumpukan-title').textContent = isPinang
                ? 'Penumpukan Gudang Pelabuhan Pinang \u2192 Gudang Customer Tanjung Pinang'
                : 'Penumpukan CY SUNKEL \u2192 Naik Kapal';
            panel.querySelector('.pelindo-penumpukan-rule').textContent = `Hari 1\u20135: ${isPinang ? 'masa 1' : 'masa 1b'}. Mulai hari ke-6: masa 2. Tanpa hari gratis; tanggal masuk dan ${isPinang ? 'masuk customer' : 'naik kapal'} dihitung.`;
            panel.querySelector('.pelindo-penumpukan-label-masuk').textContent = data.label_masuk || 'Masuk CY SUNKEL';
            panel.querySelector('.pelindo-penumpukan-label-selesai').textContent = data.label_selesai || 'Naik Kapal';
            panel.querySelector('.pelindo-penumpukan-label-masa').textContent = data.masa_pertama === 'masa 1' ? 'Masa 1' : 'Masa 1b';
            (data.containers || []).forEach((container, rowIndex) => {
                const tr = document.createElement('tr');
                [rowIndex + 1, container.nomor_kontainer, container.size || '-', container.status_kontainer,
                    container.tanggal_masuk, container.tanggal_naik_kapal, container.lama_hari,
                    `${container.hari_masa_1b} hari × ${rupiah(container.tarif_masa_1b)}`,
                    `${container.hari_masa_2} hari × ${rupiah(container.tarif_masa_2)}`,
                    rupiah(container.biaya_cents / 100)].forEach((value, index) => {
                    const td = document.createElement('td');
                    td.className = index === 9 ? 'p-2 text-right whitespace-nowrap' : 'p-2 whitespace-nowrap';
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
        const previous = lokasiSelect.value || @json($pelindoDefaultLokasi ?? 'Jakarta');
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
        const sections = [...pelindoSectionsContainer.querySelectorAll('.pelindo-section')];
        const isRcOnlyInvoice = @json(isset($invoicePelindoRcUrl)) && sections.length > 0
            && sections.every(section => [...section.querySelectorAll('.pelindo-rc-select')].some(select => select.value)
                && section.querySelector('.pelindo-penumpukan-enabled').value !== '1')
            && ![...pelindoSectionsContainer.querySelectorAll('.pelindo-jenis-tagihan-select')].some(select => select.value)
            && !rows.some(row => row.querySelector('.pelindo-barang-select').value || row.querySelector('.pelindo-jumlah-input').value);
        const matchingPricelists = !isRcOnlyInvoice && locations.length === 1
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
        const adminCents = (Number(adminInput.value.replace(/\./g, '')) || 0) * 100;
        kebersihanInput.value = isRcOnlyInvoice ? '0' : matchingPricelists.length === 1
            ? (kebersihanCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 })
            : '';
        kebersihanHint.textContent = isRcOnlyInvoice ? 'Invoice RC saja tidak dikenakan biaya Kebersihan.' : locations.length > 1
            ? 'Pilih satu lokasi yang sama untuk semua jenis tagihan.'
            : locations.length === 0
                ? 'Pilih lokasi tagihan untuk melihat tarif Kebersihan.'
                : matchingPricelists.length === 0
                    ? 'Tarif Kebersihan aktif untuk lokasi ini belum tersedia.'
                    : matchingPricelists.length > 1
                        ? 'Terdapat lebih dari satu tarif Kebersihan aktif untuk lokasi ini.'
                        : `Tarif Kebersihan dari Pricelist Pelindo ${locations[0]}.`;
        const extraCents = adminCents + kebersihanCents + palkaCents;
        const penumpukanCents = [...pelindoSectionsContainer.querySelectorAll('.pelindo-section')]
            .filter(section => section.querySelector('.pelindo-penumpukan-enabled').value === '1')
            .reduce((sum, section) => sum + (Number(section.querySelector('.pelindo-penumpukan-panel').dataset.cents) || 0), 0);
        const rcPanels = [...pelindoSectionsContainer.querySelectorAll('.pelindo-rc-panel')]
            .filter(panel => !panel.classList.contains('hidden'));
        const rcCents = rcPanels.reduce((sum, panel) => sum + (Number(panel.dataset.cents) || 0), 0);
        const materaiCents = rcPanels.filter(panel => Number(panel.dataset.cents) > 500000000).length * 1000000;
        document.getElementById('pelindo_biaya_materai').value = (materaiCents / 100).toLocaleString('id-ID');
        const subtotalCents = barangCents + extraCents + penumpukanCents + rcCents;
        const adjustmentInput = document.getElementById('pelindo_adjustment');
        const adjustmentCents = (Number(adjustmentInput.value.replace(/\./g, '')) || 0) * 100;
        const ppnCents = document.getElementById('pelindo_ppn_active').checked ? Math.round(subtotalCents * 11 / 100) : 0;
        document.getElementById('pelindo_ppn').value = (ppnCents / 100).toLocaleString('id-ID', { maximumFractionDigits: 2 });
        const grandTotalCents = subtotalCents + ppnCents + materaiCents + adjustmentCents;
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

    document.getElementById('pelindo_biaya_admin_nota').addEventListener('input', function () {
        const digits = this.value.replace(/\D/g, '');
        this.value = digits ? Number(digits).toLocaleString('id-ID') : '';
        updatePelindoNominal();
    });
    document.getElementById('pelindo_ppn_active').addEventListener('change', updatePelindoNominal);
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
        if (event.target.closest('.pelindo-add-rc')) {
            const section = event.target.closest('.pelindo-section');
            const panel = section.querySelector('.pelindo-rc-panel');
            if (panel.classList.contains('hidden') || !pelindoRcOptions.has(section)) loadPelindoRc(section);
            else addPelindoRcRow(section);
            return;
        }
        if (event.target.closest('.pelindo-add-rc-row')) {
            const section = event.target.closest('.pelindo-section');
            if (pelindoRcOptions.has(section)) addPelindoRcRow(section);
            return;
        }
        if (event.target.closest('.pelindo-remove-rc-row')) {
            const section = event.target.closest('.pelindo-section');
            destroyPelindoRcSelects(event.target.closest('.pelindo-rc-row'));
            event.target.closest('.pelindo-rc-row').remove();
            if (!section.querySelector('.pelindo-rc-row')) addPelindoRcRow(section);
            else updatePelindoRc(section);
            return;
        }
        if (event.target.closest('.pelindo-remove-rc')) {
            const section = event.target.closest('.pelindo-section');
            const panel = section.querySelector('.pelindo-rc-panel');
            panel.dataset.requestId = String((Number(panel.dataset.requestId) || 0) + 1);
            panel.dataset.cents = '0';
            panel.dataset.oldRc = '[]';
            panel.classList.add('hidden');
            destroyPelindoRcSelects(panel);
            panel.querySelector('.pelindo-rc-rows').replaceChildren();
            panel.querySelector('.pelindo-rc-guard').setCustomValidity('');
            pelindoRcOptions.delete(section);
            updatePelindoNominal();
            return;
        }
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
            destroyPelindoRcSelects(event.target.closest('.pelindo-section'));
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
            if (!section.querySelector('.pelindo-rc-panel').classList.contains('hidden')) loadPelindoRc(section);
        } else if (event.target.matches('.pelindo-voyage-select')) {
            section.querySelectorAll('.pelindo-tagihan').forEach(tagihan => updatePelindoBarang(tagihan, true));
            resetPelindoJumlah(section);
            section.querySelectorAll('.pelindo-barang-row').forEach(updatePelindoJumlah);
            if (!section.querySelector('.pelindo-penumpukan-panel').classList.contains('hidden')) loadPelindoPenumpukan(section);
            if (!section.querySelector('.pelindo-rc-panel').classList.contains('hidden')) loadPelindoRc(section);
        } else if (event.target.matches('.pelindo-rc-select')) {
            updatePelindoRc(section);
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
            const section = tagihan.closest('.pelindo-section');
            if (!section.querySelector('.pelindo-penumpukan-panel').classList.contains('hidden')) loadPelindoPenumpukan(section);
            if (!section.querySelector('.pelindo-rc-panel').classList.contains('hidden')) {
                const selected = [...section.querySelectorAll('.pelindo-rc-select')].map(select => select.value).filter(Boolean);
                loadPelindoRc(section, selected);
            }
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
        const oldRc = Object.values(JSON.parse(section.querySelector('.pelindo-rc-panel').dataset.oldRc || '[]'));
        if (oldRc.length) loadPelindoRc(section, oldRc);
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
