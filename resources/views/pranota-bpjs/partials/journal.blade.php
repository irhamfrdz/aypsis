<section class="bpjs-journal" data-bpjs-journal aria-labelledby="bpjs-journal-title">
    <h3 id="bpjs-journal-title" class="text-lg font-bold text-gray-800">Jurnal</h3>
    <p class="text-xs text-gray-500 mt-1 mb-4">Nominal mengikuti filter dan pencarian karyawan yang aktif, berdasarkan komponen iuran. JKN mengikuti Tipe JKN dan Jamsostek mengikuti Tipe BP Jamsostek. Nominal dalam Rupiah.</p>
    <div class="overflow-x-auto">
        <table class="bpjs-journal-table">
            <thead>
                <tr><th scope="col">Subgroup</th><th scope="col">Jumlah Karyawan</th><th scope="col" class="bpjs-journal-tunjangan">TUNJANGAN</th><th scope="col" class="bpjs-journal-biaya">BIAYA</th><th scope="col" class="bpjs-journal-hutang">HUTANG</th><th scope="col">Keterangan / Akun</th></tr>
            </thead>
            <tbody data-journal-rows>
                <tr><td colspan="6" class="text-center text-gray-500 py-4">Belum ada rincian karyawan yang ditampilkan. Tambahkan karyawan untuk mengisi jurnal.</td></tr>
            </tbody>
            <tfoot>
                <tr><th scope="row">Total</th><td data-journal-total="employee_count">0</td><td class="bpjs-journal-total-green" data-journal-total="tunjangan">0</td><td class="bpjs-journal-total-blue" data-journal-total="biaya">0</td><td class="bpjs-journal-total-yellow" data-journal-total="hutang">0</td><td class="bpjs-journal-total-green">Grand Total: Rp <span data-journal-total="grand_total">0</span></td></tr>
                <tr><th scope="row" colspan="2">Total Tunjangan + Biaya</th><td colspan="2" class="bpjs-journal-total-green" data-journal-total="debit">0</td><td colspan="2"></td></tr>
            </tfoot>
        </table>
    </div>
</section>

@php($journalAccounts = json_decode(file_get_contents(public_path('js/bpjs-journal-accounts.json')), true))
<script>window.BpjsJournalAccounts = @json($journalAccounts);</script>
