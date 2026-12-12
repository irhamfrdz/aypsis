<div class="umkm-selection" aria-live="polite"><strong id="umkm-selected-count">0</strong> karyawan dipilih pada halaman ini</div>
<div class="umkm-table-wrap">
    <table class="umkm-table">
        <thead><tr>
            <th scope="col"><input type="checkbox" id="umkm-select-all" aria-label="Pilih semua karyawan pada halaman ini" @disabled($karyawans->isEmpty())></th>
            @foreach(['No.', 'NIK', 'Nama Karyawan', 'Pekerjaan', 'Cabang', 'Departemen'] as $label)
                <th scope="col">{{ $label }}</th>
            @endforeach
        </tr></thead>
        <tbody>
            @forelse($karyawans as $karyawan)
                <tr>
                    <td><input type="checkbox" name="karyawan_ids[]" value="{{ $karyawan->id }}" class="umkm-employee-checkbox" aria-label="Pilih {{ $karyawan->nama_lengkap }}"></td>
                    <td class="umkm-muted">{{ $karyawans->firstItem() + $loop->index }}</td>
                    <td>{{ $karyawan->nik ?: '-' }}</td>
                    <td class="umkm-name">{{ $karyawan->nama_lengkap }}</td>
                    <td>{{ $karyawan->pekerjaan }}</td>
                    <td>{{ $karyawan->cabang ?: '-' }}</td>
                    <td>{{ $karyawan->departemen ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="padding: 36px; text-align: center; color: #64748b">Tidak ada karyawan yang sesuai dengan pencarian.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@if($karyawans->hasPages())
    <div class="umkm-pagination">{{ $karyawans->links() }}</div>
@endif