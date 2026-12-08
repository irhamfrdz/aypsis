            <p class="px-6 pb-3 text-xs text-gray-500" aria-live="polite"><span id="umkm-selected-count">0</span> karyawan dipilih pada halaman ini.</p>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs text-gray-600">
                        <tr>
                            <th scope="col" class="px-6 py-3"><input type="checkbox" id="umkm-select-all" aria-label="Pilih semua karyawan pada halaman ini" @disabled($karyawans->isEmpty()) class="rounded border-gray-300 text-green-600 focus:ring-green-500"></th>
                            @foreach(['No.', 'NIK', 'Nama Karyawan', 'Pekerjaan', 'Cabang', 'Departemen'] as $label)
                                <th scope="col" class="px-6 py-3 whitespace-nowrap">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($karyawans as $karyawan)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4"><input type="checkbox" name="karyawan_ids[]" value="{{ $karyawan->id }}" class="umkm-employee-checkbox rounded border-gray-300 text-green-600 focus:ring-green-500" aria-label="Pilih {{ $karyawan->nama_lengkap }}"></td>
                                <td class="px-6 py-4">{{ $karyawans->firstItem() + $loop->index }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">{{ $karyawan->nik ?: '-' }}</td>
                                <td class="px-6 py-4 font-medium text-gray-900">{{ $karyawan->nama_lengkap }}</td>
                                <td class="px-6 py-4">{{ $karyawan->pekerjaan }}</td>
                                <td class="px-6 py-4">{{ $karyawan->cabang ?: '-' }}</td>
                                <td class="px-6 py-4">{{ $karyawan->departemen ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-gray-500">Tidak ada karyawan SUPIR TRUCK dan SUPIR TRAILER yang sesuai dengan pencarian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-200">{{ $karyawans->links() }}</div>
