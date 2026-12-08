@extends('layouts.app')
@section('title', 'Buat Pembayaran Pranota Batam')
@section('content')
<div class="max-w-7xl mx-auto p-6 space-y-6">
    <h1 class="text-2xl font-bold">Buat Pembayaran Pranota Batam</h1>
    @if($errors->any())<div class="p-4 bg-red-100 text-red-800 rounded-lg"><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(session('error'))<div class="p-4 bg-red-100 text-red-800 rounded-lg">{{ session('error') }}</div>@endif
    <form method="GET" class="bg-white p-4 rounded-lg flex flex-wrap items-end gap-4">
        <label>Dari tanggal<input type="date" name="start_date" value="{{ request('start_date') }}" class="block border rounded px-3 py-2"></label>
        <label>Sampai tanggal<input type="date" name="end_date" value="{{ request('end_date') }}" class="block border rounded px-3 py-2"></label>
        <button class="bg-gray-200 rounded px-4 py-2">Filter Dokumen</button>
        <a href="{{ route('pembayaran-pranota-batam.create') }}" class="py-2 text-blue-600">Reset</a>
    </form>
    <form method="POST" action="{{ route('pembayaran-pranota-batam.store') }}" class="space-y-6" id="batam-payment-form">
        @csrf
        <div class="bg-white p-5 rounded-lg grid md:grid-cols-2 gap-4">
            <label>Tanggal pembayaran<input required type="date" name="tanggal_pembayaran" value="{{ old('tanggal_pembayaran', date('Y-m-d')) }}" class="block w-full border rounded px-3 py-2"></label>
            <label>Nomor Accurate<input name="nomor_accurate" maxlength="255" value="{{ old('nomor_accurate') }}" class="block w-full border rounded px-3 py-2"></label>
            <label>Kas/Bank (Kredit)<select required name="bank_coa_id" class="block w-full border rounded px-3 py-2"><option value="">Pilih Kas/Bank</option>@foreach($banks as $account)<option value="{{ $account->id }}" @selected(old('bank_coa_id') == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>@endforeach</select></label>
            <label>Akun Biaya / Hutang (Debit)<select required name="biaya_coa_id" class="block w-full border rounded px-3 py-2"><option value="">Pilih Akun</option>@foreach($accounts as $account)<option value="{{ $account->id }}" @selected(old('biaya_coa_id') == $account->id)>{{ $account->nomor_akun }} - {{ $account->nama_akun }}</option>@endforeach</select></label>
        </div>
        <p class="text-sm text-gray-600">Pilih satu atau beberapa dokumen. Biaya kapal dan stock hanya lokasi Batam; stock harus sudah disetujui. Invoice dengan riwayat pembayaran DP dilanjutkan melalui menu Bayar Biaya Kapal.</p>
        @foreach($groups as $type => $group)
        <div class="bg-white rounded-lg shadow overflow-x-auto">
            <h2 class="font-semibold text-lg p-4">{{ $group['label'] }}</h2>
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-100"><tr><th class="p-3">Pilih</th><th class="p-3">Nomor Dokumen</th><th class="p-3">Tanggal</th><th class="p-3">Penerima / Vendor</th><th class="p-3 text-right">Nominal</th></tr></thead>
                <tbody>
                    @forelse($group['documents'] as $document)
                    <tr class="border-t"><td class="p-3"><input type="checkbox" class="batam-document" name="{{ $type }}_ids[]" value="{{ $document['id'] }}" data-cents="{{ $document['cents'] }}" @checked(in_array($document['id'], old($type.'_ids', []))) @disabled($document['cents'] <= 0) aria-label="Pilih {{ $document['number'] }}"></td><td class="p-3">{{ $document['number'] }}</td><td class="p-3">{{ $document['date'] }}</td><td class="p-3">{{ $document['recipient'] }}</td><td class="p-3 text-right">Rp {{ number_format($document['cents'] / 100, 2, ',', '.') }}</td></tr>
                    @empty
                    <tr><td colspan="5" class="p-6 text-center text-gray-500">Tidak ada dokumen yang dapat dibayar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @endforeach
        <div class="bg-white p-5 rounded-lg space-y-4">
            <label class="block">Keterangan<textarea name="keterangan" maxlength="5000" class="block w-full border rounded px-3 py-2">{{ old('keterangan') }}</textarea></label>
            <div class="text-xl font-bold">Total Pembayaran: <span id="batam-total">Rp 0</span></div>
            <input type="hidden" name="total_pembayaran" id="batam-total-input" value="0">
            <div class="flex gap-3"><button id="batam-submit" class="bg-blue-600 text-white rounded px-4 py-2" disabled>Simpan Pembayaran</button><a href="{{ route('pembayaran-pranota-batam.index') }}" class="px-4 py-2 bg-gray-200 rounded">Kembali</a></div>
        </div>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('batam-payment-form');
    function updateTotal() {
        const cents = Array.from(form.querySelectorAll('.batam-document:checked')).reduce((sum, input) => sum + Number(input.dataset.cents), 0);
        document.getElementById('batam-total').textContent = (cents / 100).toLocaleString('id-ID', {style: 'currency', currency: 'IDR'});
        document.getElementById('batam-total-input').value = (cents / 100).toFixed(2);
        document.getElementById('batam-submit').disabled = cents <= 0;
    }
    form.addEventListener('change', updateTotal);
    form.addEventListener('submit', function () { document.getElementById('batam-submit').disabled = true; });
    updateTotal();
});
</script>
@endsection
