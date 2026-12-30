@extends('layouts.app')
@section('title', 'Edit Detail Premi ABK')
@section('page_title', 'Edit Detail Premi ABK')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8">
    <a href="{{ route('rekap-premi-abk.show', $rekap) }}" class="mb-5 inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-blue-700"><i class="fas fa-arrow-left" aria-hidden="true"></i>Kembali ke detail rekap</a>
    <h1 class="text-2xl font-bold text-slate-900">Edit Detail Premi ABK</h1>
    <p class="mt-2 mb-6 text-sm text-slate-500">Rekap #{{ $rekap->id }} &middot; {{ $rekap->tanggal->translatedFormat('d F Y') }}. Perubahan hanya berlaku untuk detail ini dan tetap berada di rekap yang sama.</p>
    @if($errors->any())
        <div role="alert" class="mb-4 rounded-lg bg-red-50 p-4 text-sm text-red-700"><ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form method="POST" action="{{ route('rekap-premi-abk.update', [$rekap, $premi]) }}" id="edit-premi-form">
        @csrf
        @method('PUT')
        @include('rekap-premi-abk.partials.premi-fields', ['index' => 0, 'editing' => true, 'premi' => old('premis.0', array_merge($premi->toArray(), ['tanggal' => $premi->tanggal->format('Y-m-d')]))])
        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <a href="{{ route('rekap-premi-abk.show', $rekap) }}" class="rounded-lg border border-slate-300 px-4 py-3 text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/premi-abk-bpjs.js') }}"></script>
<script>
(() => {
    const form = document.getElementById('edit-premi-form');
    const employee = form.querySelector('[data-field="karyawan_id"]');
    const date = form.querySelector('[data-field="tanggal"]');
    function updateEmployee() {
        const selected = employee.selectedOptions[0];
        form.querySelector('[data-field="nik"]').value = selected?.dataset.nik || '';
        form.querySelector('[data-field="bagian"]').value = selected?.dataset.pekerjaan || '';
    }
    function updateMonth() {
        form.querySelector('[data-field="masa"]').value = date.value ? Number(date.value.split('-')[1]) : '';
    }
    employee.addEventListener('change', updateEmployee);
    date.addEventListener('change', updateMonth);
    updateEmployee();
    updateMonth();
    window.PremiBpjsTk.init(form.querySelector('.premi-card'));
})();
</script>
@endpush
