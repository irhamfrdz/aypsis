@extends('layouts.app')
@section('title', 'Approval Lembur HRD')
@section('page_title', 'Approval Lembur HRD')
@section('content')
<div class="space-y-5">
    <div class="rounded-xl border bg-white p-6">
        <h1 class="text-xl font-semibold">Approval Lembur HRD</h1>
        @if(config('attendance.require_overtime_plan_approval', false))
            <p class="mt-2 text-sm text-gray-600">Absensi lembur di luar perencanaan PIC ditahan sampai disetujui HRD. Scan mulai dan pulang diperiksa masing-masing; keduanya harus lolos agar sesi dapat dihitung.</p>
        @else
            <p role="status" class="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Kewajiban perencanaan PIC dan approval HRD untuk perhitungan lembur sedang dinonaktifkan. Perhitungan mengikuti alur sebelumnya; status pada halaman ini hanya untuk pencatatan dan tidak menahan uang lembur.</p>
        @endif
    </div>
    @if(session('success'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('success') }}</p>@endif
    @if($errors->any())<p role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>@endif
    <nav aria-label="Status approval" class="flex flex-wrap gap-2">
        @foreach(['pending' => 'Menunggu Approval', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'matched' => 'Sesuai Perencanaan'] as $key => $label)
            <a href="{{ route('master.approval-lembur-hrd.index', array_merge(request()->except('page'), ['status' => $key])) }}" class="rounded-lg border px-4 py-2 text-sm {{ $status === $key ? 'bg-blue-600 text-white' : 'bg-white text-gray-700' }}">{{ $label }} @if($key === 'pending')({{ $pendingCount }})@endif</a>
        @endforeach
    </nav>
    <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4">
        <input type="hidden" name="status" value="{{ $status }}">
        <label class="text-sm">Nama / NIK<input name="search" value="{{ request('search') }}" maxlength="255" class="mt-1 block rounded-lg border-gray-300"></label>
        <label class="text-sm">Tanggal kerja mulai<input type="date" name="start_date" value="{{ request('start_date') }}" class="mt-1 block rounded-lg border-gray-300"></label>
        <label class="text-sm">Sampai<input type="date" name="end_date" value="{{ request('end_date') }}" class="mt-1 block rounded-lg border-gray-300"></label>
        <button class="rounded-lg bg-blue-600 px-4 py-2 text-white">Cari</button>
    </form>
    <div class="overflow-x-auto rounded-xl border bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-50"><tr>
                @foreach(['Karyawan', 'Tanggal Kerja', 'Jam Absen Lembur', 'Rencana PIC', 'Hasil Pemeriksaan', 'Keputusan HRD'] as $label)<th class="p-4">{{ $label }}</th>@endforeach
            </tr></thead>
            <tbody class="divide-y">
                @forelse($reviews as $review)
                    @php($employee = $review->karyawan ?? $review->employeeByNik)
                    <tr>
                        <td class="p-4 align-top">{{ $employee?->nama_lengkap ?? 'Karyawan belum terdaftar' }}<div class="text-xs text-gray-500">{{ $review->nik }} · {{ $employee?->departemen }}</div></td>
                        <td class="p-4 align-top whitespace-nowrap">{{ $review->tanggal_kerja->format('d/m/Y') }}</td>
                        <td class="p-4 align-top whitespace-nowrap">
                            <div class="text-base font-semibold tabular-nums text-gray-900">{{ $review->waktu->format('H:i:s') }}</div>
                            <div class="mt-1 text-xs text-gray-500">{{ $review->waktu->format('d/m/Y') }}</div>
                            <div class="mt-1 text-xs font-medium text-gray-700">{{ ucwords(str_replace('_', ' ', $review->tipe)) }}</div>
                        </td>
                        <td class="p-4 align-top">
                            @forelse($review->rencana_snapshot ?? [] as $plan)
                                <div class="mb-2">{{ $plan['pic'] ?? '-' }}<div class="text-xs">{{ $plan['jam_mulai'] ?? '-' }} – {{ $plan['jam_selesai'] ?? 'Sampai selesai' }}</div><div class="text-xs text-gray-500">{{ $plan['keterangan'] ?? '' }}</div></div>
                            @empty Tidak ada rencana PIC. @endforelse
                        </td>
                        <td class="p-4 align-top">{{ $review->alasan }}</td>
                        <td class="p-4 align-top min-w-64">
                            @if($review->status === 'pending')
                                @can('approval-lembur-hrd-approve')
                                    <form method="POST" action="{{ route('master.approval-lembur-hrd.decide', $review) }}" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="revision" value="{{ $review->revision }}">
                                        <label for="note-{{ $review->id }}" class="block text-xs">Catatan / alasan HRD (wajib)</label>
                                        <textarea id="note-{{ $review->id }}" name="catatan_hrd" required maxlength="2000" rows="2" class="w-full rounded-lg border-gray-300"></textarea>
                                        <div class="flex gap-2"><button name="status" value="approved" class="rounded-lg bg-green-700 px-3 py-2 text-white">Setujui</button><button name="status" value="rejected" class="rounded-lg bg-red-700 px-3 py-2 text-white">Tolak</button></div>
                                    </form>
                                @else Menunggu keputusan HRD. @endcan
                            @elseif($review->decided_at)
                                <div>{{ $review->decider?->username ?? '-' }} · {{ $review->decided_at->format('d/m/Y H:i') }}</div>
                                <p class="mt-2 whitespace-pre-wrap">{{ $review->catatan_hrd }}</p>
                            @else Otomatis sesuai perencanaan. @endif
                        </td>
                    </tr>
                @empty <tr><td colspan="6" class="p-8 text-center text-gray-500">Tidak ada data pada status ini.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
    {{ $reviews->links() }}
</div>
@endsection
