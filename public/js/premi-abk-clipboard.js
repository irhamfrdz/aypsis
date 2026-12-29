export const clipboardHeader = 'NIK/Nama ABK\tJumlah\tTanggal\tNo. KBJ\tKapal\tKeterangan';

function readTsv(text) {
    if (text.length > 200000) throw new Error('Data terlalu panjang. Tempel maksimal 50 premi.');
    const rows = [];
    let row = [], cell = '', quoted = false;
    const input = text.replace(/^\uFEFF/, '').replace(/\r\n?/g, '\n');
    for (let i = 0; i < input.length; i++) {
        const char = input[i];
        if (char === '"' && (quoted || cell === '')) {
            if (quoted && input[i + 1] === '"') { cell += '"'; i++; }
            else quoted = !quoted;
        } else if (!quoted && (char === '\t' || char === '\n')) {
            row.push(cell); cell = '';
            if (char === '\n') { rows.push(row); row = []; }
        } else cell += char;
    }
    if (quoted) throw new Error('Tanda kutip belum ditutup. Salin ulang sel dari Excel.');
    row.push(cell); rows.push(row);
    return rows.filter(cells => cells.some(value => value.trim() !== ''));
}

export function parseAmount(value) {
    let amount = value.trim().replace(/^Rp\.?\s*/i, '').replace(/[\s\u00a0]/g, '');
    if (/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(amount)) amount = amount.replace(/\./g, '').replace(',', '.');
    else if (/^\d+,\d{1,2}$/.test(amount)) amount = amount.replace(',', '.');
    else if (/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/.test(amount)) amount = amount.replace(/,/g, '');
    else if (!/^\d+(\.\d{1,2})?$/.test(amount)) return null;
    const [whole, fraction = ''] = amount.split('.');
    const integer = whole.replace(/^0+(?=\d)/, '');
    if (integer.length > 13 || Number(amount) <= 0) return null;
    return integer + '.' + fraction.padEnd(2, '0');
}

export function parseDate(value) {
    const text = value.trim();
    let year, month, day, match;
    if ((match = text.match(/^(\d{4})-(\d{1,2})-(\d{1,2})$/))) [, year, month, day] = match;
    else if ((match = text.match(/^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$/))) [, day, month, year] = match;
    else if ((match = text.match(/^(\d{1,2})[\s-]+([a-z]+)[\s-]+(\d{2}|\d{4})$/i))) {
        const months = ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec'];
        const aliases = {mei: 'may', agu: 'aug', ags: 'aug', agustus: 'aug', okt: 'oct', des: 'dec'};
        const name = match[2].toLowerCase();
        const monthIndex = months.indexOf(aliases[name] || name);
        if (monthIndex < 0) return null;
        day = match[1];
        month = String(monthIndex + 1);
        year = match[3].length === 2 ? '20' + match[3] : match[3];
    }
    else return null;
    const date = new Date(0);
    date.setUTCFullYear(Number(year), Number(month) - 1, Number(day));
    if (Number(year) < 1000 || date.getUTCFullYear() !== Number(year) || date.getUTCMonth() + 1 !== Number(month) || date.getUTCDate() !== Number(day)) return null;
    return `${year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
}

const normalize = value => String(value).trim().replace(/\s+/g, ' ').toLocaleLowerCase('id-ID');
const headerKey = value => normalize(value).replace(/[.()]/g, '');

export function parseClipboard(text, abks) {
    const table = readTsv(text);
    if (!table.length) throw new Error('Tempel data dari Excel terlebih dahulu.');
    const headers = table[0].map(headerKey);
    const find = names => headers.findIndex(value => names.includes(value));
    const columns = {
        abk: find(['nik', 'nik/nama abk', 'nik / nama abk', 'nama abk', 'nama', 'abk']),
        jumlah: find(['jumlah', 'jumlah rp', 'jumlah premi', 'jumlah premi rp']),
        tanggal: find(['tanggal', 'tanggal premi']),
        no_kbj: find(['no kbj', 'nomor kbj']),
        nama_kapal: find(['kapal', 'nama kapal']),
        keterangan: find(['keterangan', 'catatan']),
    };
    // Prefer NIK when both NIK and employee name are present in an exported table.
    if (headers.includes('nik')) columns.abk = headers.indexOf('nik');
    const hasHeader = ['abk', 'jumlah', 'tanggal', 'no_kbj', 'nama_kapal'].every(key => columns[key] >= 0);
    if (!hasHeader && headers.filter(value => ['nik', 'jumlah', 'tanggal', 'kapal', 'no kbj'].includes(value)).length >= 2) {
        throw new Error('Judul kolom belum lengkap. Gunakan tombol Salin Format Excel.');
    }
    if (hasHeader) table.shift();
    else Object.assign(columns, {abk: 0, jumlah: 1, tanggal: 2, no_kbj: 3, nama_kapal: 4, keterangan: 5});
    if (!table.length) throw new Error('Judul kolom sudah ada. Tambahkan baris data premi di bawahnya.');
    if (table.length > 50) throw new Error('Maksimal 50 premi dalam sekali tempel.');
    return table.map((cells, index) => {
        // Some payroll sheets include a position and a final numeric marker.
        // Detect that layout per row, leaving malformed rows visible for review.
        const rowColumns = {...columns};
        const extended = !hasHeader && cells.length >= 7 && cells[1].trim() !== ''
            && parseAmount(cells[1]) === null && parseAmount(cells[2]) !== null;
        if (extended) Object.assign(rowColumns, {jumlah: 2, tanggal: 3, no_kbj: 4, nama_kapal: 5, keterangan: 6});
        const get = key => (cells[rowColumns[key]] ?? '').trim();
        const errors = [];
        const extraCells = cells.slice(extended ? 7 : 6).map(value => value.trim()).filter(Boolean);
        if (!hasHeader && (cells.length < 5 || (extended ? extraCells.length > 1 || extraCells.some(value => !/^\d+$/.test(value)) : extraCells.length > 0))) errors.push('Gunakan 5 kolom wajib: NIK/Nama, Jumlah, Tanggal, No. KBJ, Kapal, lalu Keterangan opsional; atau sisipkan Jabatan setelah Nama dengan penanda angka opsional di akhir.');
        const identity = get('abk');
        let matches = abks.filter(abk => normalize(abk.nik) === normalize(identity));
        if (!matches.length) matches = abks.filter(abk => normalize(abk.nama) === normalize(identity));
        const abk = identity && matches.length === 1 ? matches[0] : null;
        if (!abk) errors.push(matches.length > 1 ? 'Nama ABK sama. Gunakan NIK untuk memilih penerima.' : 'NIK/nama tidak cocok dengan ABK aktif.');
        const jumlah = parseAmount(get('jumlah'));
        const tanggal = parseDate(get('tanggal'));
        if (!jumlah) errors.push('Jumlah harus lebih dari 0, maksimal 13 digit dan 2 desimal.');
        if (!tanggal) errors.push('Tanggal tidak valid. Gunakan DD/MM/YYYY, YYYY-MM-DD, atau 30 Dec 26.');
        if (!get('no_kbj') || get('no_kbj').length > 100) errors.push('Nomor KBJ wajib diisi, maksimal 100 karakter.');
        if (!get('nama_kapal') || get('nama_kapal').length > 255) errors.push('Nama kapal wajib diisi, maksimal 255 karakter.');
        if (get('keterangan').length > 2000) errors.push('Keterangan maksimal 2000 karakter.');
        return {
            number: index + 1, identity, abk, errors,
            values: {karyawan_id: abk?.id || '', jumlah: jumlah || get('jumlah'), tanggal: tanggal || get('tanggal'), no_kbj: get('no_kbj'), nama_kapal: get('nama_kapal'), keterangan: get('keterangan')},
        };
    });
}
