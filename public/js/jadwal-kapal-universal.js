(function (root) {
    function calculateEta(etd, days = 3) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(etd || '') || String(days).trim() === '') return '';
        const count = Number(days);
        if (!Number.isInteger(count) || count < 0 || count > 3650) return '';
        const date = new Date(`${etd}T00:00:00Z`);
        if (!Number.isFinite(date.getTime()) || date.toISOString().slice(0, 10) !== etd) return '';
        date.setUTCDate(date.getUTCDate() + count);
        return date.toISOString().slice(0, 10);
    }
    function formatVoyage(value) {
        const text = String(value || '').trim();
        const match = text.toUpperCase().match(/^[A-Z]+(\d+)(PJ|JP|JB|BJ)\d{2,4}$/);
        if (!match) return text;
        const route = { PJ: 'JP', BJ: 'JB' }[match[2]] || match[2];
        return `${match[1]} ${route}`;
    }
    root.UniversalSchedule = { calculateEta, formatVoyage };
    root.initUniversalSchedule = function (doc, ships, previousRows = [], previousId = null) {
        const get = id => doc.getElementById(id);
        const form = get('universal-schedule-form');
        const picker = get('universal-ships');
        const add = get('universal-add-ships');
        const editor = get('universal-editor');
        const confirm = get('universal-confirm');
        const feedback = get('universal-feedback');
        let originalVoyage = '';
        let submitting = false;
        const searchablePicker = root.jQuery?.fn?.select2 ? root.jQuery(picker) : null;
        if (searchablePicker) {
            searchablePicker.select2({ width: '100%', dropdownParent: root.jQuery(editor),
                placeholder: 'Cari atau pilih nama kapal', minimumResultsForSearch: 0,
                language: { noResults: () => 'Nama kapal tidak ditemukan', searching: () => 'Mencari kapal...' } });
            searchablePicker.on('select2:select select2:clear', () => picker.dispatchEvent(new Event('change', { bubbles: true })));
        }
        const updateEta = () => { get('draft-eta').value = calculateEta(get('draft-etd').value, get('draft-days').value); };
        const toggleEditor = open => {
            editor.hidden = !open;
            editor.disabled = !open;
            add.disabled = open || submitting;
            add.setAttribute('aria-expanded', String(open));
        };
        const openEditor = (values = {}, recordId = null) => {
            get('universal-record-id').value = recordId || '';
            get('universal-method').value = recordId ? 'PUT' : 'POST';
            form.action = recordId ? form.dataset.updateTemplate.replace('__ID__', encodeURIComponent(recordId)) : form.dataset.createUrl;
            get('universal-editor-title').textContent = recordId ? 'Edit Jadwal Kapal' : 'Tambah Jadwal Kapal';
            confirm.textContent = recordId ? 'Simpan Perubahan' : 'Tambahkan';
            picker.value = String(values.master_kapal_id || '');
            originalVoyage = values.no_voyage || '';
            get('draft-voyage').value = formatVoyage(originalVoyage);
            get('draft-etd').value = values.tanggal_etd || '';
            get('draft-days').value = values.estimasi_hari ?? 3;
            get('draft-position').value = values.posisi || '';
            get('draft-notes').value = values.keterangan || '';
            get('draft-voyage-help').textContent = recordId ? 'Nomor voyage pada jadwal yang sedang diedit.' : 'Otomatis mengikuti Manifest terakhir kapal yang dipilih.';
            feedback.textContent = '';
            toggleEditor(true);
            searchablePicker?.trigger('change.select2');
            updateEta();
        };
        get('draft-etd').addEventListener('input', updateEta);
        get('draft-days').addEventListener('input', updateEta);
        picker.addEventListener('change', () => {
            const ship = ships.find(ship => String(ship.id) === picker.value);
            originalVoyage = ship?.last_voyage || '';
            get('draft-voyage').value = formatVoyage(originalVoyage);
            get('draft-voyage-help').textContent = originalVoyage ? 'Diambil dari Manifest terakhir kapal ini.' : 'Belum ada voyage di Manifest. Nomor voyage dapat diisi manual.';
        });
        add.addEventListener('click', () => {
            openEditor();
            if (searchablePicker) searchablePicker.select2('open');
            else picker.focus();
        });
        get('universal-cancel').addEventListener('click', () => { toggleEditor(false); add.focus(); });
        doc.querySelectorAll('[data-edit][data-schedule]').forEach(button => {
            button.addEventListener('click', () => {
                if (submitting) return;
                const values = JSON.parse(button.dataset.schedule);
                openEditor(values, values.id);
                editor.scrollIntoView({ behavior: 'auto', block: 'nearest' });
                get('draft-etd').focus();
            });
        });
        form.addEventListener('submit', event => {
            if (submitting || editor.hidden) { event.preventDefault(); return; }
            const voyage = get('draft-voyage').value;
            get('universal-voyage-value').value = voyage === formatVoyage(originalVoyage) ? originalVoyage : voyage;
            updateEta();
            submitting = true;
            confirm.disabled = true;
            get('universal-cancel').disabled = true;
            add.disabled = true;
            confirm.textContent = 'Menyimpan...';
        });
        const previous = Object.values(previousRows || {})[0];
        if (previous) openEditor(previous, previousId);
        else toggleEditor(false);
    };
})(globalThis);
