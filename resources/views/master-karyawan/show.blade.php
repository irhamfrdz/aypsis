@extends('layouts.app')

@section('title', 'Detail Karyawan')
@section('page_title', 'Detail Karyawan')

@section('content')
<div class="max-w-4xl mx-auto p-6 bg-white shadow-md rounded-lg">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Detail Karyawan</h2>
        <div class="flex items-center space-x-3">
            <a href="{{ route('master.karyawan.print.single', $karyawan->id) }}" target="_blank" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2 px-4 rounded-lg">
                Cetak
            </a>
            <a href="{{ route('master.karyawan.edit', $karyawan->id) }}" class="bg-yellow-500 hover:bg-yellow-600 text-white font-bold py-2 px-4 rounded-lg">
                Edit
            </a>
            <a href="{{ route('master.karyawan.index') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-bold py-2 px-4 rounded-lg">
                Kembali
            </a>
        </div>
    </div>

    @php
        $formatDate = function($value, $format = 'd/M/Y') {
            if (empty($value)) return '-';
            // If it's a Carbon/DateTime instance, format directly
            if ($value instanceof \Illuminate\Support\Carbon || $value instanceof \DateTimeInterface) {
                try { return $value->format($format); } catch (\Throwable $e) { /* fallthrough */ }
            }
            // Try to parse string values
            try {
                $ts = strtotime((string)$value);
                if ($ts === false || $ts === -1) return '-';
                return date($format, $ts);
            } catch (\Throwable $e) {
                return '-';
            }
        };
    @endphp

    <details open class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Pribadi</summary>
        <div class="p-4 grid grid-cols-2 gap-6 text-sm">
            <div>
                <p class="font-semibold text-gray-600">NIK Karyawan</p>
                <p class="text-gray-800">{{ $karyawan->nik ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Nama Lengkap</p>
                <p class="text-gray-800">{{ $karyawan->nama_lengkap ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Nama Panggilan</p>
                <p class="text-gray-800">{{ $karyawan->nama_panggilan ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Email</p>
                <p class="text-gray-800">{{ $karyawan->email ?? '-' }}
                    @if(!empty($karyawan->email))
                        <button onclick="navigator.clipboard.writeText('{{ $karyawan->email }}')" class="ml-2 text-xs text-gray-500">Salin</button>
                    @endif
                </p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Tanggal Lahir</p>
                <p class="text-gray-800">{{ $formatDate($karyawan->tanggal_lahir, 'd/M/Y') }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Tempat Lahir</p>
                <p class="text-gray-800">{{ $karyawan->tempat_lahir ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Jenis Kelamin</p>
                <p class="text-gray-800">{{ $karyawan->jenis_kelamin_label ?? ($karyawan->jenis_kelamin ?? '-') }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Agama</p>
                <p class="text-gray-800">{{ $karyawan->agama ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Status Pernikahan</p>
                <p class="text-gray-800">{{ $karyawan->status_perkawinan ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">No HP</p>
                <p class="text-gray-800">{{ $karyawan->no_hp ?? '-' }}
                    @if(!empty($karyawan->no_hp))
                        <button onclick="navigator.clipboard.writeText('{{ $karyawan->no_hp }}')" class="ml-2 text-xs text-gray-500">Salin</button>
                    @endif
                </p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Nomor KTP</p>
                <p class="text-gray-800">{{ $karyawan->ktp ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Nomor KK</p>
                <p class="text-gray-800">{{ $karyawan->kk ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Nomor SIM</p>
                <p class="text-gray-800">{{ $karyawan->no_sim ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Masa Berlaku SIM</p>
                <p class="text-gray-800">
                    {{ $formatDate($karyawan->sim_berlaku_mulai, 'd/M/Y') }} s/d {{ $formatDate($karyawan->sim_berlaku_sampai, 'd/M/Y') }}
                </p>
            </div>
        </div>
    </details>

    <style>
        /* Prepare content for smooth height transitions */
        details > div {
            overflow: hidden;
            will-change: height;
            height: 0; /* JS will initialize correctly */
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function initDetails(d) {
                var summary = d.querySelector('summary');
                var content = d.querySelector('div');
                if (!summary || !content) return;

                // Initialize height based on open state
                if (d.hasAttribute('open')) {
                    content.style.height = content.scrollHeight + 'px';
                } else {
                    content.style.height = '0px';
                }

                // Prevent native toggle; implement smooth animation
                summary.addEventListener('click', function(e) {
                    e.preventDefault();
                    if (d.hasAttribute('open')) {
                        // collapse
                        // set fixed height then transition to 0
                        content.style.height = content.scrollHeight + 'px';
                        // force reflow
                        void content.offsetHeight;
                        content.style.transition = 'height 240ms ease';
                        content.style.height = '0px';
                        d.removeAttribute('open');
                        content.addEventListener('transitionend', function cb() {
                            content.style.transition = '';
                            content.removeEventListener('transitionend', cb);
                        });
                    } else {
                        // expand
                        // from 0 to scrollHeight, then set to auto
                        content.style.height = '0px';
                        d.setAttribute('open', '');
                        // force reflow
                        void content.offsetHeight;
                        var target = content.scrollHeight + 'px';
                        content.style.transition = 'height 240ms ease';
                        content.style.height = target;
                        content.addEventListener('transitionend', function cb() {
                            // allow natural height after animation
                            if (d.hasAttribute('open')) {
                                content.style.height = 'auto';
                            }
                            content.style.transition = '';
                            content.removeEventListener('transitionend', cb);
                        });
                    }
                });
            }

            document.querySelectorAll('details').forEach(function(d) { initDetails(d); });
        });

        // Inline editing functions for Catatan Pekerjaan
        function toggleEditCatatanPekerjaan() {
            const displayDiv = document.getElementById('catatanDisplay');
            const editDiv = document.getElementById('catatanEdit');
            const editBtn = document.getElementById('editCatatanBtn');
            
            displayDiv.style.display = 'none';
            editDiv.style.display = 'block';
            editBtn.style.display = 'none';
            
            // Focus on textarea
            document.getElementById('catatanTextarea').focus();
        }

        function cancelEditCatatanPekerjaan() {
            const displayDiv = document.getElementById('catatanDisplay');
            const editDiv = document.getElementById('catatanEdit');
            const editBtn = document.getElementById('editCatatanBtn');
            const textarea = document.getElementById('catatanTextarea');
            
            // Reset textarea value to original
            textarea.value = {!! json_encode($karyawan->catatan_pekerjaan) !!};
            
            displayDiv.style.display = 'block';
            editDiv.style.display = 'none';
            editBtn.style.display = 'inline-block';
        }

        async function saveCatatanPekerjaan(event) {
            event.preventDefault();
            
            const textarea = document.getElementById('catatanTextarea');
            const editBtn = document.getElementById('editCatatanBtn');
            const submitBtn = event.target.querySelector('button[type="submit"]');
            
            // Show loading state
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Menyimpan...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('{{ route("master.karyawan.update-catatan-pekerjaan", $karyawan->id, false) }}', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        catatan_pekerjaan: textarea.value
                    })
                });
                
                const data = await response.json();
                
                if (response.ok) {
                    // Update display with new value
                    const displayDiv = document.getElementById('catatanDisplay');
                    displayDiv.textContent = textarea.value || '-';
                    
                    // Show success message
                    showNotification('Catatan pekerjaan berhasil disimpan!', 'success');
                    
                    // Switch back to display mode
                    cancelEditCatatanPekerjaan();
                } else {
                    throw new Error(data.message || 'Terjadi kesalahan saat menyimpan');
                }
            } catch (error) {
                showNotification('Error: ' + error.message, 'error');
            } finally {
                // Reset button state
                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            }
        }

        function showNotification(message, type = 'success') {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg text-white z-50 transition-all duration-300 ${
                type === 'success' ? 'bg-green-500' : 'bg-red-500'
            }`;
            notification.textContent = message;
            
            // Add to page
            document.body.appendChild(notification);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }
    </script>

    <details class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Alamat</summary>
        <div class="p-4 grid grid-cols-2 gap-6 text-sm">
            <div>
                <p class="font-semibold text-gray-600">Alamat</p>
                <p class="text-gray-800">{{ $karyawan->alamat ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">RT / RW</p>
                <p class="text-gray-800">{{ $karyawan->rt_rw ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Kelurahan</p>
                <p class="text-gray-800">{{ $karyawan->kelurahan ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Kecamatan</p>
                <p class="text-gray-800">{{ $karyawan->kecamatan ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Kabupaten</p>
                <p class="text-gray-800">{{ $karyawan->kabupaten ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Provinsi</p>
                <p class="text-gray-800">{{ $karyawan->provinsi ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Kode Pos</p>
                <p class="text-gray-800">{{ $karyawan->kode_pos ?? '-' }}</p>
            </div>
            <div class="col-span-2">
                <p class="font-semibold text-gray-600">Alamat Lengkap</p>
                <p class="text-gray-800">{{ $karyawan->alamat_lengkap ?? '-' }}</p>
            </div>
        </div>
    </details>

    <details class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Pekerjaan & Riwayat</summary>
        <div class="p-4 grid grid-cols-2 gap-6 text-sm">
            <div>
                <p class="font-semibold text-gray-600">Divisi</p>
                <p class="text-gray-800">{{ $karyawan->divisi ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Departemen</p>
                <p class="text-gray-800">{{ $karyawan->departemen ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Pekerjaan</p>
                <p class="text-gray-800">{{ $karyawan->pekerjaan ?? '-' }}</p>
            </div>
            @if($karyawan->divisi === 'ABK' || $karyawan->pekerjaan === 'ABK' || $karyawan->kapalAbk->isNotEmpty())
            <div>
                <p class="font-semibold text-gray-600">Kapal</p>
                <p class="text-gray-800">{{ $karyawan->kapalAbk->first()?->nama_kapal ?? 'Belum ditempatkan' }}</p>
            </div>
            @endif

            <div>
                <p class="font-semibold text-gray-600">Tanggal Masuk</p>
                <p class="text-gray-800">{{ $formatDate($karyawan->tanggal_masuk, 'd/M/Y') }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Tanggal Akhir Kontrak</p>
                <p class="text-gray-800">{{ $formatDate($karyawan->tanggal_akhir_kontrak, 'd/M/Y') }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Tanggal Berhenti</p>
                <p class="text-gray-800">{{ $formatDate($karyawan->tanggal_berhenti, 'd/M/Y') }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Tanggal Masuk (Sebelumnya)</p>
                <p class="text-gray-800">{{ $formatDate($karyawan->tanggal_masuk_sebelumnya, 'd/M/Y') }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Tanggal Berhenti (Sebelumnya)</p>
                <p class="text-gray-800">{{ $formatDate($karyawan->tanggal_berhenti_sebelumnya, 'd/M/Y') }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">NIK Supervisor</p>
                <p class="text-gray-800">{{ $karyawan->nik_supervisor ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Supervisor</p>
                <p class="text-gray-800">{{ $karyawan->supervisor ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">PIC Persetujuan Absensi</p>
                <p class="text-gray-800">{{ $karyawan->picAbsensi ? $karyawan->picAbsensi->nama_lengkap.' ('.$karyawan->picAbsensi->nik.')' : 'Belum ditetapkan' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Kantor Cabang AYP</p>
                <p class="text-gray-800">{{ $karyawan->cabang ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Nomor Plat</p>
                <p class="text-gray-800">{{ $karyawan->plat ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600 mb-2">Group</p>
                @php
                    $grupData = $karyawan->grup;
                    if (is_string($grupData)) $grupData = json_decode($grupData, true);
                    if (!is_array($grupData)) $grupData = [];
                    $mainGroups = [];
                    $subGroups = [];
                    foreach ($grupData as $g) {
                        $parts = explode(':', $g, 2);
                        if (!empty($parts[0]) && !in_array($parts[0], $mainGroups)) {
                            $mainGroups[] = $parts[0];
                        }
                        if (!empty($parts[1]) && !in_array($parts[1], $subGroups)) {
                            $subGroups[] = $parts[1];
                        }
                    }
                @endphp
                @if(count($mainGroups) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($mainGroups as $main)
                            <span class="px-2.5 py-1 text-[11px] font-medium bg-blue-50 text-blue-700 rounded border border-blue-100">
                                {{ strtoupper($main) }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-800">-</p>
                @endif
            </div>

            <div>
                <p class="font-semibold text-gray-600 mb-2">Sub Group</p>
                @if(count($subGroups) > 0)
                    <div class="flex flex-wrap gap-2">
                        @foreach($subGroups as $sub)
                            <span class="px-2.5 py-1 text-[11px] font-medium bg-green-50 text-green-700 rounded border border-green-100">
                                {{ strtoupper($sub) }}
                            </span>
                        @endforeach
                    </div>
                @else
                    <p class="text-gray-800">-</p>
                @endif
            </div>

            <div class="col-span-2 mt-2">
                <div class="flex justify-between items-center mb-2">
                    <p class="font-semibold text-gray-600">Catatan Pekerjaan</p>
                    <button onclick="toggleEditCatatanPekerjaan()" id="editCatatanBtn" class="text-sm bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded transition-colors">
                        Edit
                    </button>
                </div>
                
                <!-- Display Mode -->
                <div id="catatanDisplay" class="mt-2 p-3 bg-gray-50 border rounded text-gray-800 min-h-[60px] whitespace-pre-wrap">
                    {{ $karyawan->catatan_pekerjaan ?? '-' }}
                </div>
                
                <!-- Edit Mode -->
                <div id="catatanEdit" class="mt-2 hidden">
                    <form onsubmit="saveCatatanPekerjaan(event)" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <textarea id="catatanTextarea" name="catatan_pekerjaan" rows="4" class="w-full p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-none" placeholder="Masukkan catatan pekerjaan...">{{ $karyawan->catatan_pekerjaan }}</textarea>
                        <div class="flex space-x-2">
                            <button type="submit" class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded text-sm transition-colors">
                                Simpan
                            </button>
                            <button type="button" onclick="cancelEditCatatanPekerjaan()" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded text-sm transition-colors">
                                Batal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </details>

    @php
        $mesins = \App\Models\Mesin::whereHas('absensi', function($q) use ($karyawan) {
            $q->where('karyawan_id', $karyawan->id);
        })->get();
        
        $lastAbsensi = \App\Models\Absensi::with('mesin')
            ->where('karyawan_id', $karyawan->id)
            ->whereNotNull('mesin_id')
            ->orderBy('waktu', 'desc')
            ->take(5)
            ->get();
    @endphp

    <details class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Informasi Mesin Finger</summary>
        <div class="p-4 text-sm">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Data Identitas di Mesin -->
                <div>
                    <h4 class="font-semibold text-gray-700 mb-3 border-b pb-2">Identitas di Mesin</h4>
                    <div class="p-4 border rounded-lg bg-gray-50 space-y-4">
                        <div class="flex items-start space-x-3">
                            <div class="bg-blue-100 text-blue-600 p-2 rounded-full">
                                <i class="fas fa-id-badge fa-fw"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase">PIN / ID User</p>
                                <p class="font-medium text-gray-800 text-base">{{ is_numeric($karyawan->nik) ? str_pad($karyawan->nik, 4, '0', STR_PAD_LEFT) : ($karyawan->nik ?? '-') }}</p>
                            </div>
                        </div>
                        
                        <div class="flex items-start space-x-3">
                            <div class="bg-indigo-100 text-indigo-600 p-2 rounded-full">
                                <i class="fas fa-user fa-fw"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase">Nama Tampilan</p>
                                <p class="font-medium text-gray-800">{{ $karyawan->nama_panggilan ?? $karyawan->nama_lengkap ?? '-' }}</p>
                            </div>
                        </div>

                        <div class="flex items-start space-x-3 {{ !$karyawan->has_photo ? 'opacity-70' : '' }}">
                            <div class="{{ $karyawan->has_photo ? 'bg-green-100 text-green-600' : 'bg-gray-200 text-gray-500' }} p-2 rounded-full">
                                <i class="fas fa-camera fa-fw"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase">Photo (Wajah)</p>
                                @if($karyawan->has_photo)
                                    <p class="font-medium text-green-700 mt-0.5">Terekam di Mesin</p>
                                @else
                                    <p class="text-xs text-gray-500 italic mt-0.5">Belum terekam</p>
                                @endif
                            </div>
                        </div>
                        
                        <div class="flex items-start space-x-3 {{ !$karyawan->has_fingerprint ? 'opacity-70' : '' }}">
                            <div class="{{ $karyawan->has_fingerprint ? 'bg-green-100 text-green-600' : 'bg-gray-200 text-gray-500' }} p-2 rounded-full">
                                <i class="fas fa-fingerprint fa-fw"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 font-semibold uppercase">Sidik Jari</p>
                                @if($karyawan->has_fingerprint)
                                    <p class="font-medium text-green-700 mt-0.5">Terekam di Mesin</p>
                                @else
                                    <p class="text-xs text-gray-500 italic mt-0.5">Belum terekam</p>
                                @endif
                            </div>
                        </div>
                    </div>
                    
                    @if($mesins->count() > 0)
                    <div class="mt-3">
                        <form action="{{ route('master.mesin.sync-users', $mesins->first()->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="w-full text-center bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 px-3 py-2 rounded text-xs font-medium transition-colors shadow-sm">
                                <i class="fas fa-sync-alt mr-1"></i> Cek & Sinkronkan Status dari Mesin Utama
                            </button>
                        </form>
                    </div>
                    @endif
                    <p class="text-xs text-gray-400 mt-2"><i class="fas fa-info-circle"></i> Sinkronisasi akan memperbarui status berdasarkan data yang ada di mesin fingerprint.</p>
                </div>

                <!-- Mesin Terdaftar -->
                <div>
                    <h4 class="font-semibold text-gray-700 mb-3 border-b pb-2">Mesin Finger Terdaftar</h4>
                    @if($mesins->count() > 0)
                        <div class="space-y-3">
                            @foreach($mesins as $mesin)
                                <div class="p-3 border rounded bg-white flex justify-between items-center shadow-sm">
                                    <div>
                                        <p class="font-medium text-gray-800">{{ $mesin->nama_mesin }}</p>
                                        <p class="text-xs text-gray-500">IP: {{ $mesin->ip_address ?? '-' }}</p>
                                    </div>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 text-xs rounded-full">Terekam</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-4 bg-gray-50 border rounded text-center">
                            <p class="text-gray-500 italic text-sm">Belum ada data mesin finger untuk karyawan ini.</p>
                        </div>
                    @endif
                </div>
                
                <!-- Riwayat Absensi Terakhir -->
                <div>
                    <h4 class="font-semibold text-gray-700 mb-3 border-b pb-2">5 Absensi Terakhir di Mesin</h4>
                    @if($lastAbsensi->count() > 0)
                        <div class="space-y-3">
                            @foreach($lastAbsensi as $absensi)
                                <div class="p-3 border rounded bg-white shadow-sm border-l-4 {{ strtolower($absensi->tipe) == 'masuk' ? 'border-l-blue-500' : 'border-l-orange-500' }}">
                                    <div class="flex justify-between items-center">
                                        <p class="font-medium text-gray-800">{{ $formatDate($absensi->waktu, 'd/M/Y H:i') }}</p>
                                        <span class="text-xs font-bold {{ strtolower($absensi->tipe) == 'masuk' ? 'text-blue-600' : 'text-orange-600' }}">{{ $absensi->tipe }}</span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1 flex items-center">
                                        <i class="fas fa-hdd mr-1"></i> {{ $absensi->mesin ? $absensi->mesin->nama_mesin : '-' }}
                                    </p>
                                </div>
                            @endforeach
                            <div class="pt-2 text-right">
                                <a href="{{ route('absensi.index', ['search' => $karyawan->nik]) }}" class="text-xs text-blue-600 hover:text-blue-800 font-medium hover:underline flex items-center justify-end">
                                    Lihat Semua Riwayat <i class="fas fa-arrow-right ml-1"></i>
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="p-4 bg-gray-50 border rounded text-center">
                            <p class="text-gray-500 italic text-sm">Belum ada riwayat absensi dari mesin.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </details>
    <details class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Bank</summary>
        <div class="p-4 grid grid-cols-2 gap-6 text-sm">
            <div>
                <p class="font-semibold text-gray-600">Nama Bank</p>
                <p class="text-gray-800">{{ $karyawan->nama_bank ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Cabang Bank</p>
                <p class="text-gray-800">{{ $karyawan->bank_cabang ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Nomor Rekening</p>
                <p class="text-gray-800">{{ $karyawan->akun_bank ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">Atas Nama</p>
                <p class="text-gray-800">{{ $karyawan->atas_nama ?? '-' }}</p>
            </div>
        </div>
    </details>

    <details class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Pajak & JKN</summary>
        <div class="p-4 grid grid-cols-2 gap-6 text-sm">
            <div>
                <p class="font-semibold text-gray-600">Status Pajak</p>
                <p class="text-gray-800">{{ $karyawan->status_pajak_label ?? ($karyawan->status_pajak ?? '-') }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">JKN</p>
                <p class="text-gray-800">{{ $karyawan->jkn ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">DPP JKN</p>
                <p class="text-gray-800">{{ $karyawan->dpp_jkn ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Status JKN</p>
                <p class="text-gray-800">{{ $karyawan->status_jkn ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">BP Jamsostek</p>
                <p class="text-gray-800">{{ $karyawan->no_ketenagakerjaan ?? '-' }}</p>
            </div>
            <div>
                <p class="font-semibold text-gray-600">DPP BP Jamsostek</p>
                <p class="text-gray-800">{{ $karyawan->dpp_bp_jamsostek ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Status BP Jamsostek</p>
                <p class="text-gray-800">{{ $karyawan->status_bp_jamsostek ?? '-' }}</p>
            </div>

            <div>
                <p class="font-semibold text-gray-600">Cabang BPJS</p>
                <p class="text-gray-800">{{ $karyawan->cabang_bpjs ?? '-' }}</p>
            </div>

            <div class="col-span-2 mt-2 pt-4 border-t border-gray-200">
                <p class="font-semibold text-gray-600 mb-2">Group BPJS</p>
                @php
                    $grupBpjsData = $karyawan->grup_bpjs;
                    if (is_string($grupBpjsData)) $grupBpjsData = json_decode($grupBpjsData, true);
                    if (!is_array($grupBpjsData)) $grupBpjsData = [];
                @endphp
                
                @if(empty($grupBpjsData))
                    <p class="text-gray-800">-</p>
                @else
                    <div class="flex flex-wrap gap-2">
                        @foreach($grupBpjsData as $grupItem)
                            @php
                                $parts = explode(':', $grupItem, 2);
                                $mainGrup = $parts[0] ?? '';
                                $subGrup = $parts[1] ?? '';
                            @endphp
                            @if($mainGrup !== '')
                                <div class="inline-flex items-center text-sm border border-gray-200 rounded overflow-hidden">
                                    <span class="bg-gray-100 px-3 py-1 font-semibold text-gray-700">{{ $mainGrup }}</span>
                                    @if($subGrup !== '')
                                        <span class="bg-white px-3 py-1 text-gray-600 border-l border-gray-200">{{ $subGrup }}</span>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </details>

    <details open class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold">Susunan Keluarga</summary>
        <div class="p-4">
            @if($karyawan->familyMembers && $karyawan->familyMembers->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-gray-300 text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">No</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">Hubungan</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">Nama</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">Tanggal Lahir</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">Alamat</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">No. Telepon</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">NIK/KTP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($karyawan->familyMembers as $index => $familyMember)
                                <tr class="{{ $index % 2 == 0 ? 'bg-white' : 'bg-gray-50' }}">
                                    <td class="border border-gray-300 px-3 py-2">{{ $index + 1 }}</td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $familyMember->hubungan ?? '-' }}</td>
                                    <td class="border border-gray-300 px-3 py-2 font-medium">{{ $familyMember->nama ?? '-' }}</td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $familyMember->tanggal_lahir ? $formatDate($familyMember->tanggal_lahir, 'd/M/Y') : '-' }}</td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $familyMember->alamat ?? '-' }}</td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $familyMember->no_telepon ?? '-' }}</td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $familyMember->nik_ktp ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 text-gray-500">
                    <p class="text-lg mb-2">💭</p>
                    <p>Belum ada data anggota keluarga</p>
                </div>
            @endif
        </div>
    </details>

    <details open class="mb-4 border rounded">
        <summary class="px-4 py-3 bg-gray-50 cursor-pointer font-semibold flex justify-between items-center">
            <span>Informasi Cuti</span>
            @can('master-karyawan-update')
            <button onclick="event.preventDefault(); openCreateSaldoCutiModal()" class="text-sm px-3 py-1 bg-teal-600 text-white rounded hover:bg-teal-700">
                <i class="fas fa-plus mr-1"></i> Tambah Saldo
            </button>
            @endcan
        </summary>
        <div class="p-4">
            @if($karyawan->saldoCutis && $karyawan->saldoCutis->count() > 0)
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-gray-300 text-sm">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">Tahun</th>
                                <th class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-700">Total Cuti</th>
                                <th class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-700">Cuti Terpakai</th>
                                <th class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-700">Sisa Cuti</th>
                                <th class="border border-gray-300 px-3 py-2 text-left font-semibold text-gray-700">Keterangan</th>
                                @can('master-karyawan-update')
                                <th class="border border-gray-300 px-3 py-2 text-center font-semibold text-gray-700">Aksi</th>
                                @endcan
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($karyawan->saldoCutis as $saldo)
                                <tr class="bg-white hover:bg-gray-50">
                                    <td class="border border-gray-300 px-3 py-2 font-bold">{{ $saldo->tahun }}</td>
                                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $saldo->total_cuti }} Hari</td>
                                    <td class="border border-gray-300 px-3 py-2 text-center">{{ $saldo->cuti_terpakai }} Hari</td>
                                    <td class="border border-gray-300 px-3 py-2 text-center font-bold {{ $saldo->sisa_cuti <= 0 ? 'text-red-600' : 'text-green-600' }}">
                                        {{ $saldo->sisa_cuti }} Hari
                                    </td>
                                    <td class="border border-gray-300 px-3 py-2">{{ $saldo->keterangan ?? '-' }}</td>
                                    @can('master-karyawan-update')
                                    <td class="border border-gray-300 px-3 py-2 text-center">
                                        <button onclick="openEditSaldoCutiModal({{ $saldo->id }}, {{ $saldo->tahun }}, {{ $saldo->total_cuti }}, {{ $saldo->sisa_cuti }}, {{ $saldo->cuti_terpakai }}, '{{ $saldo->keterangan }}')" class="text-indigo-600 hover:text-indigo-900 mr-2" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="{{ route('master.saldo-cuti.destroy', $saldo->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus data saldo cuti tahun {{ $saldo->tahun }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900" title="Hapus">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                    @endcan
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 text-gray-500">
                    <p class="text-lg mb-2">🏝️</p>
                    <p>Belum ada riwayat saldo cuti tahunan</p>
                </div>
            @endif
        </div>
    </details>

    <form id="asset-receipt-form" method="POST" action="{{ route('master.karyawan.asset-tanda-terima.print', $karyawan) }}" target="_blank" class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-indigo-100 bg-indigo-50/50 px-5 py-4" onsubmit="if (!document.querySelector('[form=asset-receipt-form]:checked')) { alert('Pilih minimal satu aset untuk dicetak.'); return false; }">
        @csrf
        <div class="flex items-center gap-3"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600"><i class="fas fa-file-signature" aria-hidden="true"></i></span><div><p class="text-sm font-semibold text-gray-900">Surat tanda terima aset</p><p class="mt-0.5 text-xs text-gray-500">Pilih aset yang akan dicetak dalam satu surat.</p></div></div>
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"><i class="fas fa-print" aria-hidden="true"></i> Cetak Tanda Terima</button>
    </form>

    <details open class="group mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
            <span class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><i class="fas fa-helmet-safety" aria-hidden="true"></i></span><span><span class="block text-sm font-semibold text-gray-900">Asset APD</span><span class="mt-0.5 block text-xs font-normal text-gray-500">Perlengkapan yang diserahkan kepada karyawan</span></span></span>
            <span class="flex shrink-0 items-center gap-3"><span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ $apdTransactions->count() }} transaksi</span><span class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600"><span class="hidden group-open:inline">Sembunyikan</span><span class="group-open:hidden">Tampilkan</span><i class="fas fa-chevron-down transition-transform group-open:rotate-180" aria-hidden="true"></i></span></span>
        </summary>
        <div class="p-5">
            @if(session('success'))<div role="status" class="mb-4 rounded bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>@endif
            @can('master-karyawan-update')
            <div class="mb-4 flex justify-end"><button type="button" id="open-apd-modal" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-50"><i class="fas fa-plus" aria-hidden="true"></i> Tambah Asset APD</button></div>
            @endcan
            <div class="overflow-x-auto rounded-lg border border-gray-200">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead><tr class="bg-gray-50"><th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Pilih</th><th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">ID Transaksi</th><th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal Serah Terima</th><th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Jenis Barang</th><th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Ukuran</th><th class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Qty</th><th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Keterangan</th><th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($apdTransactions as $transaction)
                        <tr class="transition hover:bg-blue-50/40"><td class="px-4 py-3 text-center"><input form="asset-receipt-form" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" name="selected[]" value="apd:{{ $transaction->id }}" aria-label="Pilih {{ $transaction->nomor_transaksi }} untuk tanda terima"></td><td class="px-4 py-3 text-gray-700">{{ $transaction->nomor_transaksi }}</td><td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $transaction->tanggal_serah_terima->format('d/m/Y') }}</td><td class="px-4 py-3 text-gray-700">{{ $transaction->nama_barang }}</td><td class="px-4 py-3 text-gray-700">{{ $transaction->ukuran ?: '-' }}</td><td class="whitespace-nowrap px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">{{ rtrim(rtrim($transaction->qty, '0'), '.') }}</td><td class="px-4 py-3 text-gray-700">{{ $transaction->keterangan ?: '-' }}</td><td class="px-4 py-3 text-gray-700"><span class="inline-flex whitespace-nowrap rounded-full bg-blue-50 px-2.5 py-1 text-xs font-semibold text-blue-700">{{ $transaction->status }}</span></td></tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Belum ada transaksi serah terima APD.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($assetsApd->isNotEmpty())
                <h3 class="mt-6 mb-3 text-sm font-semibold text-gray-700">Asset APD yang tercatat pada Master Asset</h3>
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead><tr class="bg-gray-50">
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Pilih</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kode Asset</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama APD</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Merk</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kuantitas</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal Tanda Terima</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kondisi</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Status</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($assetsApd as $apd)
                                <tr class="transition hover:bg-blue-50/40">
                                    <td class="px-4 py-3 text-center"><input form="asset-receipt-form" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" name="selected[]" value="master:{{ $apd->id }}" aria-label="Pilih {{ $apd->kode_asset }} untuk tanda terima"></td>
                                    <td class="px-4 py-3 text-gray-700">{{ $apd->kode_asset }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $apd->nama_asset }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $apd->nama_merk ?: '-' }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $apd->kuantitas ?? '-' }} {{ $apd->satuan }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $apd->tanggal_tanda_terima?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $apd->kondisi ?: '-' }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $apd->status ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </details>

    @can('master-karyawan-update')
    <dialog id="apd-modal" aria-labelledby="apd-modal-title" class="w-full max-w-lg rounded-xl border-0 p-0 shadow-xl backdrop:bg-black/50">
        <div class="border-b px-6 py-4"><h3 id="apd-modal-title" class="text-lg font-bold text-gray-900">Tambah Serah Terima APD</h3><p class="mt-1 text-sm text-gray-500">Catat barang APD yang diserahkan kepada {{ $karyawan->nama_lengkap }}.</p></div>
        <form method="POST" action="{{ route('master.karyawan.apd.store', $karyawan) }}" class="space-y-4 p-6">
            @csrf
            @if($errors->apd->any())<div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-800"><ul>@foreach($errors->apd->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div><label class="block text-sm font-medium text-gray-700" for="apd-id">ID Transaksi</label><input id="apd-id" value="TRX-APD-..." readonly class="mt-1 block w-full rounded-lg border-gray-300 bg-gray-100 text-sm"><p class="mt-1 text-xs text-gray-500">Nomor dibuat otomatis saat transaksi disimpan.</p></div>
            <div><label class="block text-sm font-medium text-gray-700" for="apd-date">Tanggal Serah Terima APD</label><input id="apd-date" type="date" name="tanggal_serah_terima" value="{{ old('tanggal_serah_terima', now()->toDateString()) }}" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700" for="apd-asset">Jenis Barang</label><select id="apd-asset" name="asset_id" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm"><option value="">Pilih barang APD</option>@foreach($apdOptions as $option)<option value="{{ $option->id }}" @selected(old('asset_id') == $option->id)>{{ $option->nama_asset }} ({{ $option->kode_asset }})</option>@endforeach</select></div>
            <p id="apd-stock" class="text-xs text-gray-500" aria-live="polite"></p>
            <div><label class="block text-sm font-medium text-gray-700" for="apd-size">Ukuran</label><select id="apd-size" name="ukuran" class="mt-1 block w-full rounded-lg border-gray-300 text-sm"><option value="">Pilih barang terlebih dahulu</option></select><p id="apd-size-hint" class="mt-1 text-xs text-gray-500"></p></div>
            <div><label class="block text-sm font-medium text-gray-700" for="apd-qty">Qty</label><input id="apd-qty" type="number" min="0.01" step="0.01" name="qty" value="{{ old('qty', 1) }}" required class="mt-1 block w-full rounded-lg border-gray-300 text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700" for="apd-notes">Keterangan</label><textarea id="apd-notes" name="keterangan" rows="3" maxlength="2000" class="mt-1 block w-full rounded-lg border-gray-300 text-sm">{{ old('keterangan') }}</textarea></div>
            <div class="flex justify-end gap-2"><button type="button" id="close-apd-modal" class="rounded-lg border px-4 py-2 text-sm text-gray-700">Batal</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Simpan</button></div>
        </form>
    </dialog>
    @endcan

    <details open class="group mb-5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
            <span class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600"><i class="fas fa-boxes-stacked" aria-hidden="true"></i></span><span><span class="block text-sm font-semibold text-gray-900">Asset yang Digunakan</span><span class="mt-0.5 block text-xs font-normal text-gray-500">Daftar aset yang digunakan oleh karyawan</span></span></span>
            <span class="flex shrink-0 items-center gap-3"><span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">{{ $assets->count() }} asset</span><span class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-600"><span class="hidden group-open:inline">Sembunyikan</span><span class="group-open:hidden">Tampilkan</span><i class="fas fa-chevron-down transition-transform group-open:rotate-180" aria-hidden="true"></i></span></span>
        </summary>
        <div class="p-5">
            @if($assets->isNotEmpty())
                <div class="overflow-x-auto rounded-lg border border-gray-200">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Pilih</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Jenis Asset</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kode / Nomor</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Nama Asset</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Tanggal Tanda Terima Asset</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Kondisi Fisik</th>
                                <th class="whitespace-nowrap px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 bg-white">
                            @foreach($assets as $asset)
                                <tr class="transition hover:bg-blue-50/40">
                                    <td class="px-4 py-3 text-center"><input form="asset-receipt-form" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" name="selected[]" value="used:{{ $asset['key'] }}" aria-label="Pilih {{ $asset['kode'] }} untuk tanda terima"></td>
                                    <td class="px-4 py-3 text-gray-700">{{ $asset['jenis'] }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $asset['kode'] }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $asset['nama'] }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-gray-600">{{ $asset['tanggal_tanda_terima_asset'] ? \Carbon\Carbon::parse($asset['tanggal_tanda_terima_asset'])->format('d/m/Y') : '-' }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $asset['kondisi_fisik'] }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $asset['detail'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 text-gray-500">
                    <i class="fas fa-box-open text-2xl mb-2" aria-hidden="true"></i>
                    <p>Belum ada asset yang digunakan oleh karyawan ini.</p>
                </div>
            @endif
        </div>
    </details>

    <div class="mt-6">
        <p class="font-semibold text-gray-600">Catatan Umum</p>
        <div class="mt-2 p-3 bg-gray-50 border rounded text-gray-800 min-h-[80px] whitespace-pre-wrap">
            {{ $karyawan->catatan ?? '-' }}
        </div>
    </div>

    <div class="mt-6 text-sm text-gray-500 flex flex-col sm:flex-row sm:justify-between sm:items-center border-t pt-4">
        <p>Input Oleh: <span class="font-semibold text-gray-700">{{ $karyawan->creator_name }}</span></p>
        <p>Dibuat: {{ $formatDate($karyawan->created_at, 'd/M/Y H:i') }} | Terakhir diubah: {{ $formatDate($karyawan->updated_at, 'd/M/Y H:i') }}</p>
    </div>
</div>

@can('master-karyawan-update')
<!-- Modal Tambah Saldo Cuti -->
<div id="createSaldoCutiModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeCreateSaldoCutiModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form action="{{ route('master.saldo-cuti.store') }}" method="POST">
                @csrf
                <input type="hidden" name="karyawan_id" value="{{ $karyawan->id }}">
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Tambah Saldo Cuti Tahunan</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Tahun <span class="text-red-500">*</span></label>
                            <input type="number" name="tahun" value="{{ date('Y') }}" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Total Cuti <span class="text-red-500">*</span></label>
                            <input type="number" name="total_cuti" value="12" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Sisa Cuti <span class="text-red-500">*</span></label>
                            <input type="number" name="sisa_cuti" value="0" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Cuti Terpakai <span class="text-red-500">*</span></label>
                            <input type="number" name="cuti_terpakai" value="0" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Keterangan (Opsional)</label>
                            <input type="text" name="keterangan" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-teal-600 text-base font-medium text-white hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Simpan
                    </button>
                    <button type="button" onclick="closeCreateSaldoCutiModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Saldo Cuti -->
<div id="editSaldoCutiModal" class="fixed inset-0 z-[100] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" onclick="closeEditSaldoCutiModal()"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form id="editSaldoCutiForm" method="POST">
                @csrf
                @method('PUT')
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">Edit Saldo Cuti Tahunan: <span id="edit_tahun_label"></span></h3>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Total Cuti <span class="text-red-500">*</span></label>
                            <input type="number" id="edit_total_cuti" name="total_cuti" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Sisa Cuti <span class="text-red-500">*</span></label>
                            <input type="number" id="edit_sisa_cuti" name="sisa_cuti" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Cuti Terpakai <span class="text-red-500">*</span></label>
                            <input type="number" id="edit_cuti_terpakai" name="cuti_terpakai" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Keterangan (Opsional)</label>
                            <input type="text" id="edit_keterangan" name="keterangan" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-teal-500 focus:border-teal-500 sm:text-sm">
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-indigo-600 text-base font-medium text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Simpan Perubahan
                    </button>
                    <button type="button" onclick="closeEditSaldoCutiModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openCreateSaldoCutiModal() {
        document.getElementById('createSaldoCutiModal').classList.remove('hidden');
    }

    function closeCreateSaldoCutiModal() {
        document.getElementById('createSaldoCutiModal').classList.add('hidden');
    }

    function openEditSaldoCutiModal(id, tahun, total, sisa, terpakai, ket) {
        document.getElementById('edit_tahun_label').innerText = tahun;
        document.getElementById('edit_total_cuti').value = total;
        document.getElementById('edit_sisa_cuti').value = sisa;
        document.getElementById('edit_cuti_terpakai').value = terpakai;
        document.getElementById('edit_keterangan').value = ket;
        document.getElementById('editSaldoCutiForm').action = '/master/saldo-cuti/' + id;
        document.getElementById('editSaldoCutiModal').classList.remove('hidden');
    }

    function closeEditSaldoCutiModal() {
        document.getElementById('editSaldoCutiModal').classList.add('hidden');
    }
</script>
@endcan

@endsection

@push('scripts')
@can('master-karyawan-update')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('apd-modal');
    const asset = document.getElementById('apd-asset');
    const size = document.getElementById('apd-size');
    const hint = document.getElementById('apd-size-hint');
    const stockHint = document.getElementById('apd-stock');
    const stocks = {{ Illuminate\Support\Js::from($apdOptions->mapWithKeys(fn ($item) => [$item->id => $item->kuantitas])) }};
    const sizes = {{ Illuminate\Support\Js::from($apdOptions->mapWithKeys(fn ($item) => [$item->id => collect($item->daftar_nomor_seri)->pluck('ukuran')->filter(fn ($value) => is_string($value) && trim($value) !== '')->unique()->values()])) }};
    const oldSize = {{ Illuminate\Support\Js::from(old('ukuran', '')) }};
    function updateSizes(selected = '') {
        const options = sizes[asset.value] || [];
        size.replaceChildren(new Option(options.length ? 'Pilih ukuran' : 'Tidak ada ukuran tersedia', ''));
        options.forEach(value => size.add(new Option(value, value)));
        size.value = options.includes(selected) ? selected : '';
        size.required = options.length > 0;
        size.disabled = options.length === 0;
        hint.textContent = asset.value && !options.length ? 'Barang ini tidak memiliki ukuran di Master Asset.' : '';
        const stock = stocks[asset.value];
        stockHint.textContent = asset.value ? (stock === null || stock === undefined ? 'Stok belum diisi di Master Asset.' : 'Stok tersedia: ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(stock))) : '';
    }
    asset.addEventListener('change', () => updateSizes());
    document.getElementById('open-apd-modal').addEventListener('click', () => modal.showModal());
    document.getElementById('close-apd-modal').addEventListener('click', () => modal.close());
    updateSizes(oldSize);
    if ({{ $errors->apd->any() ? 'true' : 'false' }}) modal.showModal();
});
</script>
@endcan
@endpush
