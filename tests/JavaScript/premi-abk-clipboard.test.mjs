import test from 'node:test';
import assert from 'node:assert/strict';
import { clipboardHeader, parseAmount, parseDate, parseClipboard } from '../../public/js/premi-abk-clipboard.js';

const abks = [{id: '1', nik: 'A0133', nama: 'Nur Yahya'}, {id: '2', nik: 'A0134', nama: 'Adi Saputra'}];
const row = 'A0133\tRp 125.000,50\t28/12/2026\tKBJ-001\tKM Jaya\tPremi pelayaran';

test('reads payroll layout with position, short Excel date and trailing marker', () => {
    const rows = parseClipboard('Nur Yahya\tMUALIM II\t600.000\t30 Dec 26\tEBK25 1200297\tKM. SR17BJ-25 TGL 23 DESEMBER 2025\tPREMI\t\t1', abks);
    assert.deepEqual(rows[0].errors, []);
    assert.deepEqual(rows[0].values, {
        karyawan_id: '1', jumlah: '600000.00', tanggal: '2026-12-30',
        no_kbj: 'EBK25 1200297', nama_kapal: 'KM. SR17BJ-25 TGL 23 DESEMBER 2025', keterangan: 'PREMI',
    });
    assert.equal(parseDate('30 Des 26'), '2026-12-30');
    assert.equal(parseDate('31 Feb 26'), null);
    assert.equal(parseDate('30 Unknown 26'), null);
});

test('accepts trailing empty Excel cells but rejects unexpected extra data', () => {
    assert.deepEqual(parseClipboard(row + '\t\t', abks)[0].errors, []);
    assert.ok(parseClipboard(row + '\tunexpected', abks)[0].errors.length);
    const extended = 'A0133\tMUALIM II\t600.000\t30 Dec 26\tKBJ-1\tKM Jaya\tPREMI';
    assert.deepEqual(parseClipboard(extended, abks)[0].errors, []);
    assert.ok(parseClipboard(extended + '\tunexpected', abks)[0].errors.length);
});

test('parses multiple Excel rows, headers, CRLF and blanks', () => {
    const rows = parseClipboard('\uFEFF' + clipboardHeader + '\r\n' + row + '\r\n\r\n' + row.replace('A0133', 'A0134') + '\r\n', abks);
    assert.equal(rows.length, 2);
    assert.equal(rows[0].values.karyawan_id, '1');
    assert.equal(rows[1].values.karyawan_id, '2');
    assert.equal(rows[0].values.jumlah, '125000.50');
    assert.equal(rows[0].values.tanggal, '2026-12-28');
    assert.deepEqual(rows.map(row => row.errors), [[], []]);
});

test('accepts no header and optional notes; matches exact normalized name', () => {
    const rows = parseClipboard('  nur   YAHYA  \t100000\t2026-12-28\tKBJ-1\tKapal Manual', abks);
    assert.equal(rows[0].abk.id, '1');
    assert.equal(rows[0].values.keterangan, '');
    assert.deepEqual(rows[0].errors, []);
});

test('maps reordered headers and gives priority to NIK over name', () => {
    const rows = parseClipboard('Kapal\tTanggal\tNama ABK\tJumlah (Rp)\tNIK\tNo. KBJ\nKM Jaya\t28/12/2026\tNama Lain\t100000\tA0133\tKBJ-1', abks);
    assert.equal(rows[0].abk.id, '1');
    assert.equal(rows[0].values.nama_kapal, 'KM Jaya');
    assert.deepEqual(rows[0].errors, []);
});

test('handles quoted multiline Excel cells, tabs and escaped quotes', () => {
    const rows = parseClipboard('A0133\t100000\t28/12/2026\tKBJ-1\tKM Jaya\t"Catatan ""khusus""\nbaris kedua\tdengan tab"', abks);
    assert.equal(rows[0].values.keterangan, 'Catatan "khusus"\nbaris kedua\tdengan tab');
    assert.equal(rows.length, 1);
    assert.throws(() => parseClipboard(row + '\n"unfinished', abks), /kutip/);
});

test('keeps unknown or ambiguous ABK rows visible with errors', () => {
    assert.match(parseClipboard(row.replace('A0133', 'UNKNOWN'), abks)[0].errors.join(), /tidak cocok/);
    const duplicateNames = [...abks, {id: '3', nik: 'A0999', nama: 'Nur Yahya'}];
    assert.match(parseClipboard(row.replace('A0133', 'Nur Yahya'), duplicateNames)[0].errors.join(), /Gunakan NIK/);
    assert.deepEqual(parseClipboard(row, duplicateNames)[0].errors, []);
});

test('normalizes supported currency formats and rejects invalid amounts', () => {
    for (const amount of ['125000.50', '125.000,50', 'Rp 125.000,50', '125,000.50', '125000,5']) assert.equal(parseAmount(amount), '125000.50');
    assert.equal(parseAmount('125.000'), '125000.00');
    assert.equal(parseAmount('9999999999999.99'), '9999999999999.99');
    for (const amount of ['0', '-10', '1e5', 'NaN', '12,3456', '10000000000000', '']) assert.equal(parseAmount(amount), null);
});

test('checks real calendar dates, including leap years', () => {
    assert.equal(parseDate('29/02/2028'), '2028-02-29');
    assert.equal(parseDate('5-1-2027'), '2027-01-05');
    for (const value of ['29/02/2027', '31/04/2026', '2026-13-01', '2026-00-01', '28/12/26', '46384']) assert.equal(parseDate(value), null);
});

test('rejects missing columns, malformed data and oversized paste', () => {
    assert.throws(() => parseClipboard('NIK\tJumlah\tTanggal\n' + row, abks), /kolom belum lengkap/);
    assert.throws(() => parseClipboard(clipboardHeader, abks), /baris data/);
    assert.throws(() => parseClipboard('', abks), /terlebih dahulu/);
    assert.throws(() => parseClipboard(Array(51).fill(row).join('\n'), abks), /50/);
    assert.throws(() => parseClipboard('a'.repeat(200001), abks), /panjang/);
    assert.match(parseClipboard('A0133\t100000\t28/12/2026', abks)[0].errors.join(), /kolom wajib/);
    assert.equal(parseClipboard(Array(50).fill(row).join('\n'), abks).length, 50);
});

test('reports per-row validation errors without discarding pasted values', () => {
    const rows = parseClipboard('A0133\t-1\t31/02/2026\t\t\t' + 'x'.repeat(2001), abks);
    assert.equal(rows[0].errors.length, 4);
    assert.equal(rows[0].values.jumlah, '-1');
    assert.equal(rows[0].values.tanggal, '31/02/2026');
});

test('accepts an empty optional KBJ number', () => {
    const rows = parseClipboard('A0133\t100000\t28/12/2026\t\tKM Jaya', abks);
    assert.deepEqual(rows[0].errors, []);
    assert.equal(rows[0].values.no_kbj, '');
});
