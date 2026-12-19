<?php

namespace App\Http\Controllers;

use App\Models\SuratJalanArrival;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;

class CheckpointArrivalController extends Controller
{
    private function authorizedDocument(Request $request, string $type, int $id): Model
    {
        $class = SuratJalanArrival::DOCUMENTS[$type] ?? null;
        abort_unless($class, 404);
        $document = $class::findOrFail($id);
        $user = $request->user();
        abort_unless($user && $user->isSupir(), 403, 'Fitur ini hanya untuk supir.');
        $driver = trim((string) $document->supir);
        $names = [$user->karyawan?->nama_lengkap, $user->karyawan?->nama, $user->name, $user->username];
        $matches = collect($names)->contains(fn ($name) => $driver !== ''
            && filled($name) && strcasecmp(trim((string) $name), $driver) === 0);
        abort_unless($matches, 403, 'Anda tidak ditugaskan pada surat jalan ini.');

        return $document;
    }

    public function create(Request $request, string $type, int $id)
    {
        $document = $this->authorizedDocument($request, $type, $id);
        $arrivals = SuratJalanArrival::where('document_type', $type)->where('document_id', $id)->get()->keyBy('location');

        return view('supir.checkpoint-arrival', compact('document', 'type', 'arrivals'));
    }

    public function store(Request $request, string $type, int $id)
    {
        $this->authorizedDocument($request, $type, $id);
        $data = $request->validate([
            'location' => 'required|in:gudang_customer,pelabuhan',
            'arrived_at' => 'required|date_format:Y-m-d\TH:i|before_or_equal:now',
        ]);

        // Keep the original arrival and recorder if the form is submitted twice.
        SuratJalanArrival::firstOrCreate([
            'document_type' => $type,
            'document_id' => $id,
            'location' => $data['location'],
        ], [
            'arrived_at' => $data['arrived_at'],
            'recorded_by' => $request->user()->id,
            'recorder_name' => $request->user()->name ?: $request->user()->username,
        ]);

        return redirect()->route('supir.checkpoint.arrival.create', [$type, $id])
            ->with('success', 'Kedatangan telah tercatat.');
    }
}
