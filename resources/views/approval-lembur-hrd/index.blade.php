@extends('layouts.app')
@section('title', 'Approval Lembur HRD')
@section('page_title', 'Approval Lembur HRD')
@push('styles')
<style>
    .hrd-decision-actions { display: flex; gap: 8px; }
    .hrd-decision-actions button { display: inline-flex; flex: 1 1 0; align-items: center; justify-content: center; gap: 6px; min-height: 38px; padding: 8px 12px; border: 1px solid transparent; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; transition: background-color .15s, border-color .15s; }
    .hrd-decision-actions .hrd-approve { background-color: #15803d; border-color: #15803d; color: #fff; }
    .hrd-decision-actions .hrd-approve:hover { background-color: #166534; border-color: #166534; }
    .hrd-decision-actions .hrd-reject { background-color: #fff; border-color: #fecdd3; color: #be123c; }
    .hrd-decision-actions .hrd-reject:hover { background-color: #fff1f2; border-color: #fda4af; }
    .hrd-decision-actions button:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
</style>
@endpush
@section('content')
@php
    $statusStyles = ['pending' => 'bg-amber-50 text-amber-800 ring-amber-200', 'approved' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'rejected' => 'bg-rose-50 text-rose-800 ring-rose-200', 'matched' => 'bg-blue-50 text-blue-800 ring-blue-200'];
    $statusLabels = ['pending' => 'Menunggu Approval', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'matched' => 'Sesuai Perencanaan'];
@endphp
<div class="mx-auto max-w-screen-2xl space-y-6 px-4 py-6 sm:px-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-600">Human Resources</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Approval Lembur HRD</h1>
            <p class="mt-2 text-sm text-slate-500">Tinjau absensi aktual, rencana PIC, dan keputusan lembur karyawan.</p>
        </div>
        <div class="flex shrink-0 items-center gap-4 rounded-xl border border-amber-200 bg-amber-50 px-5 py-4">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-white text-amber-600"><i class="fas fa-hourglass-half" aria-hidden="true"></i></span>
            <div><p class="text-2xl font-bold tabular-nums text-slate-900">{{ number_format($pendingCount, 0, ',', '.') }}</p><p class="text-xs text-amber-800">Total menunggu keputusan</p></div>
        </div>
    </header>
    <div class="rounded-xl border border-slate-200 bg-slate-50 p-5">
        @if(config('attendance.require_overtime_plan_approval', false))
            <p class="mt-2 text-sm text-gray-600">Absensi lembur di luar perencanaan PIC ditahan sampai disetujui HRD. Scan mulai dan pulang diperiksa masing-masing; keduanya harus lolos agar sesi dapat dihitung.</p>
        @else
            <p role="status" class="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Kewajiban perencanaan PIC dan approval HRD untuk perhitungan lembur sedang dinonaktifkan. Perhitungan mengikuti alur sebelumnya; status pada halaman ini hanya untuk pencatatan dan tidak menahan uang lembur.</p>
        @endif
    </div>
    @if(session('success'))<p role="status" class="rounded-lg bg-green-50 p-4 text-green-800">{{ session('success') }}</p>@endif
    @if($errors->any())<p role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>@endif
    <nav aria-label="Status approval" class="flex gap-2 overflow-x-auto rounded-xl border border-slate-200 bg-white p-2 shadow-sm">
        @foreach(['pending' => 'Menunggu Approval', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'matched' => 'Sesuai Perencanaan'] as $key => $label)
            <a href="{{ route('master.approval-lembur-hrd.index', array_merge(request()->except('page'), ['status' => $key])) }}" @if($status === $key) aria-current="page" @endif class="shrink-0 whitespace-nowrap rounded-lg px-4 py-3 text-sm font-semibold transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600 {{ $status === $key ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-900' }}">{{ $label }} @if($key === 'pending')<span class="ml-2 rounded-full bg-white/20 px-2 py-0.5 text-xs">{{ $pendingCount }}</span>@endif</a>
        @endforeach
    </nav>
    <form method="GET" class="grid grid-cols-1 items-end gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <input type="hidden" name="status" value="{{ $status }}">
        <label class="text-xs font-semibold text-slate-600">Nama / NIK<input name="search" value="{{ request('search') }}" maxlength="255" placeholder="Cari karyawan atau NIK..." class="mt-2 block w-full rounded-lg border-slate-300 text-sm font-normal focus:border-blue-500 focus:ring-blue-500"></label>
        <label class="text-xs font-semibold text-slate-600">Tanggal kerja mulai<input type="date" name="start_date" value="{{ request('start_date') }}" class="mt-2 block w-full rounded-lg border-slate-300 text-sm font-normal focus:border-blue-500 focus:ring-blue-500"></label>
        <label class="text-xs font-semibold text-slate-600">Sampai<input type="date" name="end_date" value="{{ request('end_date') }}" class="mt-2 block w-full rounded-lg border-slate-300 text-sm font-normal focus:border-blue-500 focus:ring-blue-500"></label>
        <div class="flex gap-2">
            <button class="flex-1 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-600"><i class="fas fa-magnifying-glass mr-2" aria-hidden="true"></i>Cari</button>
            <a href="{{ route('master.approval-lembur-hrd.index', ['status' => $status]) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="review-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
            <div><h2 id="review-title" class="font-bold text-slate-900">Daftar absensi lembur</h2><p class="mt-1 text-xs text-slate-500">Setiap baris mewakili satu scan absensi. Diurutkan dari tanggal kerja terbaru.</p></div>
            <span class="rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700">{{ number_format($reviews->total(), 0, ',', '.') }} scan sesuai filter</span>
        </div>
        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Pemeriksaan absensi lembur karyawan dan keputusan HRD</caption>
            <thead class="border-b border-slate-200 bg-slate-50"><tr>
                @foreach(['Karyawan', 'Tanggal Kerja', 'Jam Absen Lembur', 'Rencana PIC', 'Hasil Pemeriksaan', 'Keputusan HRD'] as $label)<th scope="col" class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold text-slate-600">{{ $label }}</th>@endforeach
            </tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($reviews as $review)
                    @php($employee = $review->karyawan ?? $review->employeeByNik)
                    <tr class="transition-colors hover:bg-slate-50/60">
                        <td class="min-w-48 px-5 py-5 align-top"><p class="font-semibold text-slate-900">{{ $employee?->nama_lengkap ?? 'Karyawan belum terdaftar' }}</p><p class="mt-1 text-xs text-slate-500">NIK {{ $review->nik }}</p>@if($employee?->departemen)<span class="mt-2 inline-block rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-600">{{ $employee->departemen }}</span>@endif</td>
                        <td class="p-4 align-top whitespace-nowrap">{{ $review->tanggal_kerja->format('d/m/Y') }}</td>
                        <td class="p-4 align-top whitespace-nowrap">
                            <div class="text-lg font-bold tabular-nums tracking-tight text-slate-900">{{ $review->waktu->format('H:i:s') }}</div>
                            <div class="mt-1 text-xs text-gray-500">{{ $review->waktu->format('d/m/Y') }}</div>
                            <div class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700"><i class="fas fa-clock" aria-hidden="true"></i>{{ ucwords(str_replace('_', ' ', $review->tipe)) }}</div>
                        </td>
                        <td class="p-4 align-top">
                            @forelse($review->rencana_snapshot ?? [] as $plan)
                                <div class="mb-3 min-w-40 border-l-2 border-blue-200 pl-3"><p class="font-medium text-slate-800">{{ $plan['pic'] ?? '-' }}</p><div class="mt-1 whitespace-nowrap text-xs tabular-nums text-slate-600">{{ $plan['jam_mulai'] ?? '-' }} – {{ $plan['jam_selesai'] ?? 'Sampai selesai' }}</div><div class="mt-1 break-words text-xs leading-relaxed text-slate-500">{{ $plan['keterangan'] ?? '' }}</div></div>
                            @empty <p class="text-xs italic text-slate-400">Tidak ada rencana PIC.</p> @endforelse
                        </td>
                        <td class="min-w-48 max-w-xs p-4 align-top">
                            <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset {{ $statusStyles[$review->status] ?? 'bg-slate-100 text-slate-700' }}">{{ $statusLabels[$review->status] ?? $review->status }}</span>
                            <p class="mt-3 break-words text-xs leading-relaxed text-slate-600">{{ $review->alasan }}</p>
                        </td>
                        <td class="p-4 align-top min-w-64">
                            @if($review->status === 'pending')
                                @can('approval-lembur-hrd-approve')
                                    <form method="POST" action="{{ route('master.approval-lembur-hrd.decide', $review) }}" class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="revision" value="{{ $review->revision }}">
                                        <label for="note-{{ $review->id }}" class="block text-xs font-semibold text-slate-600">Catatan / alasan HRD (wajib)</label>
                                        <textarea id="note-{{ $review->id }}" name="catatan_hrd" required maxlength="2000" rows="3" placeholder="Tuliskan alasan keputusan..." class="block w-full rounded-lg border-slate-300 text-xs leading-relaxed focus:border-blue-500 focus:ring-blue-500"></textarea>
                                        <div class="hrd-decision-actions">
                                            <button type="submit" name="status" value="approved" class="hrd-approve"><i class="fas fa-check" aria-hidden="true"></i>Setujui</button>
                                            <button type="submit" name="status" value="rejected" class="hrd-reject"><i class="fas fa-xmark" aria-hidden="true"></i>Tolak</button>
                                        </div>
                                    </form>
                                @else Menunggu keputusan HRD. @endcan
                            @elseif($review->decided_at)
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                                    <p class="text-xs font-semibold text-slate-800"><i class="fas fa-user-check mr-1 text-slate-400" aria-hidden="true"></i>{{ $review->decider?->username ?? '-' }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $review->decided_at->format('d/m/Y H:i') }}</p>
                                    <p class="mt-3 whitespace-pre-wrap break-words border-t border-slate-200 pt-3 text-xs leading-relaxed text-slate-600">{{ $review->catatan_hrd }}</p>
                                </div>
                            @else <p class="text-xs leading-relaxed text-blue-700"><i class="fas fa-calendar-check mr-1" aria-hidden="true"></i>Otomatis sesuai perencanaan.</p> @endif
                        </td>
                    </tr>
                @empty <tr><td colspan="6" class="px-5 py-16 text-center"><span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-slate-400"><i class="fas fa-clipboard-check text-xl" aria-hidden="true"></i></span><p class="font-semibold text-slate-800">Tidak ada data pada status ini.</p><p class="mt-2 text-sm text-slate-500">Coba ubah status atau sesuaikan filter nama dan tanggal kerja.</p></td></tr> @endforelse
            </tbody>
        </table>
        </div>
        <div class="border-t border-slate-200 px-5 py-4">
            <p class="text-xs text-slate-500">Menampilkan {{ $reviews->firstItem() ?? 0 }}–{{ $reviews->lastItem() ?? 0 }} dari {{ number_format($reviews->total(), 0, ',', '.') }} scan sesuai filter.</p>
            @if($reviews->hasPages())<div class="mt-4">{{ $reviews->links() }}</div>@endif
        </div>
    </section>
</div>
@endsection
