(function (root) {
    const compact = value => String(value || '').toUpperCase().replace(/[\s_-]+/g, '');
    const categories = root.BpjsJournalAccounts;
    const fields = ['bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'jht_biaya', 'jht_hutang',
        'jkk_tunjangan', 'jkm_tunjangan', 'jp_biaya', 'jp_hutang', 'jkk_hutang',
        'bpu_jkk_tunjangan', 'bpu_jkm', 'noncrew_jht_biaya', 'noncrew_jht_hutang',
        'noncrew_jkk_tunjangan', 'noncrew_jkm_tunjangan'];
    function calculate(records) {
        const groups = new Map(categories.map(([key, label, account]) => [key, { key, label, account, tunjangan: 0, biaya: 0, hutang: 0 }]));
        const employeesByGroup = new Map();
        const countedEmployees = new Set();
        function countEmployee(target, identity) {
            if (!employeesByGroup.has(target.key)) employeesByGroup.set(target.key, new Set());
            employeesByGroup.get(target.key).add(identity);
            countedEmployees.add(identity);
        }
        function group(type, fallback) {
            let key = compact(type);
            if (key === 'BPUCREW') key = 'CREW';
            if (!key) key = compact(fallback) === 'BPUCREW' ? 'CREW' : 'LAINNYA';
            if (!groups.has(key)) key = 'LAINNYA';
            if (!groups.has(key)) groups.set(key, { key, label: 'Lainnya / tipe belum dipetakan', account: '-', tunjangan: 0, biaya: 0, hutang: 0 });
            return groups.get(key);
        }
        records.forEach((record, index) => {
            const employee = record.employee || {}, amounts = record.amounts || {};
            const identity = employee.unique_id || index;
            const cents = key => Math.round((Number(amounts[key]) || 0) * 100);
            const sum = keys => keys.reduce((total, key) => total + cents(key), 0);
            const jknTotal = cents('bpjs_kesehatan') + cents('bpjs_ketenagakerjaan');
            if (jknTotal) {
                const target = group(employee.tipe_jkn, employee.group_jkn);
                countEmployee(target, identity);
                if (compact(employee.group_jkn) === 'JKNKIS' && compact(employee.tipe_jkn) === 'NONKARY') {
                    target.biaya += jknTotal;
                } else {
                    const biaya = amounts.kis_biaya !== undefined ? cents('kis_biaya')
                        : (employee.is_special_case ? cents('bpjs_kesehatan') : 0);
                    target.biaya += biaya;
                    target.tunjangan += cents('bpjs_kesehatan') - biaya;
                    target.hutang += cents('bpjs_ketenagakerjaan');
                }
            }
            const cost = sum(['jht_biaya', 'noncrew_jht_biaya', 'jp_biaya']);
            const debt = sum(['jht_hutang', 'jkk_hutang', 'noncrew_jht_hutang', 'jp_hutang']);
            const allowance = sum(['jkk_tunjangan', 'jkm_tunjangan', 'bpu_jkk_tunjangan', 'bpu_jkm', 'noncrew_jkk_tunjangan', 'noncrew_jkm_tunjangan']);
            if (cost || debt || allowance) {
                const target = group(employee.tipe_bp_jamsostek, employee.group_bp_jamsostek);
                countEmployee(target, identity);
                const type = compact(employee.tipe_bp_jamsostek), jamsostekGroup = compact(employee.group_bp_jamsostek);
                if (type === 'NONKARY' && jamsostekGroup === 'PPU') {
                    target.biaya += cost + debt + allowance;
                } else {
                    const shift = type === 'NONKARYUMKMNONPP' && ['BPUSUPIR', 'BPUSUPIRJKTPLUIT', 'CILANDAKHL'].includes(jamsostekGroup)
                        ? sum(record.aggregate_jamsostek ? ['jkk_tunjangan', 'jkm_tunjangan']
                            : ['noncrew_jkk_tunjangan', 'noncrew_jkm_tunjangan']) : 0;
                    target.biaya += cost + shift;
                    target.tunjangan += allowance - shift;
                    target.hutang += debt;
                }
            }
        });
        const rows = [...groups.values()].map(row => ({ ...row, employee_count: employeesByGroup.get(row.key)?.size || 0,
            tunjangan: row.tunjangan / 100, biaya: row.biaya / 100, hutang: row.hutang / 100 }));
        const totalCents = key => [...groups.values()].reduce((total, row) => total + row[key], 0);
        const tunjangan = totalCents('tunjangan'), biaya = totalCents('biaya'), hutang = totalCents('hutang');
        return { rows, totals: { employee_count: countedEmployees.size, tunjangan: tunjangan / 100, biaya: biaya / 100, hutang: hutang / 100,
            debit: (tunjangan + biaya) / 100, grand_total: (tunjangan + biaya + hutang) / 100 } };
    }
    function render(records) {
        const section = document.querySelector('[data-bpjs-journal]');
        if (!section) return;
        const journal = calculate(records);
        updateTotals(journal.totals);
        const formatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        const preciseFormatter = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const fragment = document.createDocumentFragment();
        const visibleRows = journal.rows.filter(row =>
            row.tunjangan !== 0 || row.biaya !== 0 || row.hutang !== 0);
        if (visibleRows.length === 0) {
            const tr = document.createElement('tr');
            const td = document.createElement('td');
            td.colSpan = 6;
            td.className = 'text-center text-gray-500 py-4';
            td.textContent = records.length
                ? 'Belum ada nominal jurnal untuk rincian dan filter yang dipilih.'
                : 'Belum ada rincian karyawan yang ditampilkan. Tambahkan karyawan untuk mengisi jurnal.';
            tr.appendChild(td);
            fragment.appendChild(tr);
        }
        visibleRows.forEach(row => {
            const tr = document.createElement('tr');
            const label = document.createElement('th');
            label.scope = 'row';
            label.textContent = row.label;
            tr.appendChild(label);
            const employeeCount = document.createElement('td');
            employeeCount.textContent = formatter.format(row.employee_count);
            tr.appendChild(employeeCount);
            for (const key of ['tunjangan', 'biaya', 'hutang']) {
                const td = document.createElement('td');
                td.className = 'bpjs-journal-' + key;
                td.textContent = row[key] ? formatter.format(Math.round(row[key])) : '-';
                tr.appendChild(td);
            }
            const account = document.createElement('td');
            account.textContent = row.account;
            tr.appendChild(account);
            fragment.appendChild(tr);
        });
        section.querySelector('[data-journal-rows]').replaceChildren(fragment);
        Object.entries(journal.totals).forEach(([key, amount]) => {
            // Grand total ditampilkan dengan desimal presisi, kolom lain dibulatkan ke rupiah utuh
            const text = key === 'grand_total'
                ? preciseFormatter.format(amount)
                : formatter.format(Math.round(amount));
            section.querySelector('[data-journal-total="' + key + '"]').textContent = text;
        });
    }
    function updateTotals(totals) {
        for (const key of ['tunjangan', 'biaya', 'hutang']) {
            const cell = document.querySelector('[data-row-journal-total="' + key + '"]');
            if (cell) cell.textContent = 'Rp ' + Math.round(totals[key]).toLocaleString('id-ID');
        }
    }
    function renderRow(row, record) {
        const totals = calculate([record]).totals;
        for (const key of ['tunjangan', 'biaya', 'hutang']) {
            const cell = row.querySelector('[data-row-journal="' + key + '"]');
            if (cell) cell.textContent = 'Rp ' + Math.round(totals[key]).toLocaleString('id-ID');
        }
    }
    function renderFromRows(container) {
        const filter = container.bpjsJournalFilter;
        render(Array.from(container.querySelectorAll('tr.detail-row')).filter(row =>
            !row.classList.contains('hidden') && row.querySelector('.karyawan-hidden-input')?.value
            && row.bpjsJournalRecord).map(row => {
                const record = row.bpjsJournalRecord;
                if (!filter) { renderRow(row, record); return record; }
                const employee = record.employee || {};
                const matches = jenis => root.BpjsMasterFilters.matches(jenis === 'jkn'
                    ? { group_jkn: employee.group_jkn, tipe_jkn: employee.tipe_jkn }
                    : { group_bp_jamsostek: employee.group_bp_jamsostek, tipe_bp_jamsostek: employee.tipe_bp_jamsostek },
                    filter.records, filter.group, filter.tipe);
                const amounts = { ...record.amounts };
                if (!matches('jkn')) {
                    for (const key of ['bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'kis_biaya', 'kis_tunjangan']) amounts[key] = 0;
                }
                if (!matches('jamsostek')) {
                    for (const key of fields.filter(key => !['bpjs_kesehatan', 'bpjs_ketenagakerjaan'].includes(key))) amounts[key] = 0;
                }
                const filtered = { ...record, amounts };
                renderRow(row, filtered);
                return filtered;
            }));
    }
    root.BpjsJournal = { fields, calculate, render, renderRow, renderFromRows };
})(globalThis);
