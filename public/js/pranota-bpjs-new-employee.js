(function (root) {
    root.BpjsNewEmployee = {
        prioritize(items, employeeFor, month, year) {
            return [...items].sort((a, b) => Number(this.matches(employeeFor(b), month, year))
                - Number(this.matches(employeeFor(a), month, year)));
        },
        matches(employee, month, year) {
            const date = String(employee?.created_at || '').match(/^(\d{4})-(\d{2})-\d{2}/);
            return !!date && Number(date[1]) === Number(year) && Number(date[2]) === Number(month);
        },
        badge() {
            const badge = document.createElement('span');
            badge.className = 'bpjs-new-badge';
            badge.textContent = 'NEW';
            badge.title = 'Data karyawan baru dibuat pada periode pranota ini';
            return badge;
        }
    };
})(globalThis);
