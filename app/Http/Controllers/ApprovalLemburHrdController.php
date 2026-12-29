<?php

namespace App\Http\Controllers;

use App\Models\ApprovalLemburHrd;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ApprovalLemburHrdController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'matched'])],
            'search' => 'nullable|string|max:255', 'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('start_date'), 'after_or_equal:start_date')],
        ]);
        $status = $filters['status'] ?? 'pending';
        $reviews = ApprovalLemburHrd::with(['karyawan', 'employeeByNik', 'decider'])->whereHas('absensi')
            ->where('status', $status)
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where(function ($query) use ($search) {
                $query->where('nik', 'like', '%'.$search.'%')
                    ->orWhereHas('karyawan', fn ($employee) => $employee->where('nama_lengkap', 'like', '%'.$search.'%'))
                    ->orWhereHas('employeeByNik', fn ($employee) => $employee->where('nama_lengkap', 'like', '%'.$search.'%'));
            }))
            ->when($filters['start_date'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_kerja', '>=', $date))
            ->when($filters['end_date'] ?? null, fn ($query, $date) => $query->whereDate('tanggal_kerja', '<=', $date))
            ->orderByDesc('tanggal_kerja')->orderBy('waktu')->paginate(25)->withQueryString();
        $pendingCount = ApprovalLemburHrd::whereHas('absensi')->where('status', 'pending')->count();

        return view('approval-lembur-hrd.index', compact('reviews', 'status', 'pendingCount'));
    }

    public function decide(Request $request, ApprovalLemburHrd $approvalLemburHrd)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'catatan_hrd' => 'required|string|max:2000',
            'revision' => 'required|integer|min:1',
        ]);
        DB::transaction(function () use ($request, $approvalLemburHrd, $data) {
            // Use the same lock order as attendance corrections.
            $attendance = \App\Models\Absensi::whereKey($approvalLemburHrd->absensi_id)->lockForUpdate()->first();
            abort_unless($attendance, 404);
            app(\App\Services\OvertimePlanApprovalService::class)->sync($attendance);
            $review = ApprovalLemburHrd::whereKey($approvalLemburHrd->id)->lockForUpdate()->firstOrFail();
            if ($review->status !== 'pending' || $review->revision !== (int) $data['revision']) {
                throw ValidationException::withMessages(['status' => 'Data sudah diproses atau telah berubah. Muat ulang halaman.']);
            }
            $review->fill([
                'status' => $data['status'], 'catatan_hrd' => $data['catatan_hrd'],
                'decided_by' => $request->user()->id, 'decided_at' => now(),
            ])->save();
        });

        return back()->with('success', $data['status'] === 'approved' ? 'Absensi lembur disetujui HRD.' : 'Absensi lembur ditolak HRD.');
    }
}
