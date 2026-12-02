<details class="rounded-lg border border-gray-200 overflow-hidden [&[open]>summary>svg]:rotate-180">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 bg-slate-100 px-4 py-3 hover:bg-slate-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-indigo-600 [&::-webkit-details-marker]:hidden">
        <div>
            <h3 class="font-semibold text-slate-800">Sertifikat & Perijinan Kapal <span class="text-sm font-normal">({{ $documents->count() }} dokumen)</span></h3>
            <p class="mt-1 text-xs text-gray-600">Semua dokumen kapal ditampilkan tanpa filter tanggal, termasuk yang sudah berakhir dan yang masih berlaku.</p>
        </div>
        <svg class="h-5 w-5 shrink-0 text-slate-700 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6" /></svg>
    </summary>
    <div class="p-3 overflow-x-auto">
        <table class="w-full min-w-[850px] text-sm text-gray-700">
            <thead class="bg-slate-100 text-xs text-slate-600"><tr>
                @foreach(['No.', 'Sertifikat / Perijinan', 'Nomor Dokumen', 'Tanggal Terbit', 'Tanggal Berakhir', 'Tanggal Input', 'Keterangan'] as $heading)
                    <th scope="col" class="px-3 py-3 text-left">{{ $heading }}</th>
                @endforeach
            </tr></thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($documents as $document)
                    <tr class="align-top odd:bg-white even:bg-slate-50 hover:bg-blue-50">
                        <td class="px-3 py-4">{{ $loop->iteration }}</td>
                        <td class="px-3 py-4 font-medium">{{ $document->sertifikatKapal?->nama_sertifikat ?? '-' }}</td>
                        <td class="px-3 py-4 break-words">{{ $document->nomor_dokumen ?? '-' }}</td>
                        <td class="px-3 py-4 whitespace-nowrap">{{ $document->tanggal_terbit ? \Carbon\Carbon::parse($document->tanggal_terbit)->format('d/m/Y') : '-' }}</td>
                        <td class="px-3 py-4 whitespace-nowrap">{{ $document->tanggal_berakhir ? \Carbon\Carbon::parse($document->tanggal_berakhir)->format('d/m/Y') : '-' }}</td>
                        <td class="px-3 py-4 whitespace-nowrap">{{ $document->created_at?->format('d/m/Y') ?? '-' }}</td>
                        <td class="px-3 py-4 whitespace-pre-line">{{ $document->keterangan ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">Belum ada sertifikat atau perijinan terdaftar untuk kapal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</details>
