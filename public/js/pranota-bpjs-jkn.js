(function (root) {
    const compact = value => String(value || '').trim().toUpperCase().replace(/[\s_-]+/g, '');
    const isSpecialCase = employee => [true, 1, '1'].includes(employee?.is_special_case);
    const isStoppedWithoutException = employee => Boolean(employee?.tanggal_berhenti) && !isSpecialCase(employee);

    function findFormula(records, employee) {
        const group = compact(employee.group_jkn);
        const type = compact(employee.tipe_jkn);
        if (!group) return null;
        let candidates = records.filter(record => record.jenis === 'jkn' && compact(record.group_name) === group);
        if (type) {
            candidates = candidates.filter(record => compact(record.tipe) === type);
        }
        const identity = employee.unique_id || (employee.id ? (String(employee.tipe_karyawan || '').endsWith('KaryawanTidakTetap') ? 'KaryawanTidakTetap_' : 'Karyawan_') + employee.id : '');
        candidates = candidates.filter(record => !record.employee_targets?.length || (record.employee_targets.includes(identity)
            && (!record.cabang_bpjs || compact(record.cabang_bpjs) === compact(employee.cabang_bpjs))));
        const personal = candidates.filter(record => record.employee_targets?.includes(identity));
        if (personal.length) candidates = personal;
        // Never choose another type just because it appears first in the master.
        return candidates.length === 1 ? candidates[0] : null;
    }

    function isReimbursement(employee) {
        return compact(employee?.group_jkn) === 'JKNKISREIMBURSEMENT';
    }

    function calculate(record, dpp, employee = null) {
        if (isStoppedWithoutException(employee)) return { contribution: 0, debt: 0 };
        if (isReimbursement(employee || { group_jkn: record?.group_name, tipe_jkn: record?.tipe })) {
            return { contribution: dpp, debt: 0 };
        }
        if (!record) return { contribution: 0, debt: 0 };
        if ((record.bpjs_active_fields?.includes('nominal_dpp') || record.employee_targets?.length) && record.nominal_dpp != null) {
            dpp = Number(record.nominal_dpp);
        }
        const tunjangan = parseFloat(record.tunjangan_persen) || 0;
        const biaya = parseFloat(record.biaya_persen) || 0;
        const hutang = parseFloat(record.hutang_persen) || 0;
        return {
            contribution: dpp * (tunjangan || biaya) / 100,
            debt: dpp * hutang / 100,
        };
    }

    function split(amount, employeeType, isSpecialCase = false) {
        const special = isSpecialCase === true || isSpecialCase === 1 || isSpecialCase === '1';
        const biaya = ['Karyawan', 'KaryawanTidakTetap'].includes(String(employeeType || '').split('\\').pop()) && special;
        return { tunjangan: biaya ? 0 : amount, biaya: biaya ? amount : 0 };
    }

    function syncRow(row) {
        const input = row.querySelector('.input-kes');
        const tunjangan = row.querySelector('[data-jkn-tunjangan]');
        const biaya = row.querySelector('[data-jkn-biaya]');
        if (!input || !tunjangan || !biaya) return;
        const type = row.querySelector('.tipe-karyawan-hidden-input')?.value || row.dataset.tipeKaryawan;
        const useBiaya = split(1, type, row.dataset.isSpecialCase).biaya === 1;
        const zero = row.querySelector('.jkn-zero') || document.createElement('span');
        zero.className = 'jkn-zero block text-right text-xs text-gray-400 px-2';
        zero.textContent = '0';
        const active = useBiaya ? biaya : tunjangan;
        const inactive = useBiaya ? tunjangan : biaya;
        if (input.parentElement !== active) active.replaceChildren(input);
        if (zero.parentElement !== inactive) inactive.replaceChildren(zero);
        input.setAttribute('aria-label', useBiaya ? 'KIS 4% (BIAY)' : 'KIS 4% (TUNJ)');
    }

    function syncEmploymentStatus(row, employee) {
        row.bpjsEmployeeSnapshot = employee ? { ...employee } : null;
        row.classList.toggle('bpjs-stopped-employee', isStoppedWithoutException(employee));
        row.classList.toggle('bpjs-special-employee', isSpecialCase(employee));
        const badge = row.querySelector('.employee-termination-badge');
        if (!badge) return;
        const terminated = Boolean(employee?.tanggal_berhenti);
        badge.textContent = isSpecialCase(employee) ? (terminated ? 'Sudah Berhenti · Special Case' : 'Special Case') : (terminated ? 'Sudah Berhenti' : '');
        badge.classList.toggle('hidden', !terminated && !isSpecialCase(employee));
        badge.title = isSpecialCase(employee) ? 'Special Case: nominal BPJS tetap dihitung seperti biasa'
            : (terminated ? 'Memiliki tanggal berhenti; seluruh nominal BPJS menjadi 0' : '');
    }

    function zeroStoppedRow(row) {
        const stopped = isStoppedWithoutException(row.bpjsEmployeeSnapshot);
        row.querySelectorAll('input[name]').forEach(input => {
            const field = input.name.match(/\[([^\]]+)\]$/)?.[1] || '';
            if (!/^(bpjs_|jht_|jkk_|jkm_|bpu_|noncrew_|jp_)/.test(field)) return;
            input.readOnly = stopped;
            if (stopped) input.value = '0';
        });
        if (stopped) row.allowanceOverrides = {};
        return stopped;
    }

    root.BpjsJknColumns = { split, syncRow, findFormula, calculate, syncEmploymentStatus, isReimbursement, zeroStoppedRow, isSpecialCase, isStoppedWithoutException };
})(globalThis);
