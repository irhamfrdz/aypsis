    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <h2 class="px-4 py-3 font-semibold text-gray-800">Master Asset Kapal ? Tanggal Perolehan</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600"><tr>
                    @foreach(['No.', 'Tanggal Perolehan', 'Kode Asset', 'Nama Asset', 'Kapal', 'Kategori', 'Kuantitas', 'Satuan', 'Kondisi'] as $heading)
                        <th class="px-4 py-3 text-left whitespace-nowrap">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($assets as $asset)
                    <tr>
                        <td class="px-4 py-3">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3">{{ $asset->tanggal_perolehan?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">{{ $asset->kode_asset }}</td>
                        <td class="px-4 py-3">{{ $asset->nama_asset }}</td>
                        <td class="px-4 py-3">{{ $asset->kapal?->nama_kapal ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->kategori ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->kuantitas ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->satuan ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $asset->kondisi ?? '-' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="9" class="px-4 py-10 text-center text-gray-500">Tidak ada asset kapal pada rentang tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
