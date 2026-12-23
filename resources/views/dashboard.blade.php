
@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
<div class="space-y-8">
    @if(strtolower((string) auth()->user()?->username) === 'kiky')
        <div class="flex justify-end">
            <a href="{{ route('dashboard.nomor-terakhir.download') }}" class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700">
                <i class="fas fa-file-excel" aria-hidden="true"></i> Download Nomor Terakhir Semua Menu
            </a>
        </div>
    @endif
    <!-- Welcome Message & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-semibold text-gray-800">Selamat Datang, {{ Auth::user()->name }}!</h2>
            <p class="text-gray-500">Berikut adalah ringkasan aktivitas sistem Anda.</p>
        </div>
        
        <div class="flex items-center gap-3">
            <form action="{{ route('dashboard') }}" method="GET" class="flex items-center gap-2">
                @foreach(request()->except(['tanggal_dashboard', 'page']) as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <label for="tanggal_dashboard" class="text-sm text-gray-600 font-medium whitespace-nowrap">Lihat per Tanggal:</label>
                <input type="date" id="tanggal_dashboard" name="tanggal_dashboard" 
                       value="{{ $filterDate ?? date('Y-m-d') }}" 
                       class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm py-1.5">
                <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700 transition-colors">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if(request('tanggal_dashboard'))
                    <a href="{{ route('dashboard', request()->except(['tanggal_dashboard', 'page'])) }}" class="px-3 py-1.5 bg-gray-100 text-gray-600 text-sm font-medium rounded-md hover:bg-gray-200 transition-colors" title="Reset Tanggal">
                        <i class="fas fa-times"></i>
                    </a>
                @endif
            </form>
        
        @if(auth()->check() && auth()->user()->isSuperAdmin())
        <div class="mt-4 sm:mt-0 flex space-x-2">
            <!-- Form is hidden, but will be submitted by JS -->
            <form id="reset-permissions-form" action="{{ route('master.user.reset-all-permissions') }}" method="POST" class="hidden">
                @csrf
                <input type="hidden" name="password" id="reset-password-input">
            </form>
            
            <button type="button" onclick="openResetModal()" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-orange-600 hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 transition-all duration-200">
                <i class="fas fa-user-shield mr-2"></i>
                Reset All Permissions
            </button>
            
            <a href="{{ route('backup.database') }}" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-all duration-200">
                <i class="fas fa-database mr-2"></i>
                Backup Database
            </a>
        </div>
        @endif
        </div> <!-- End of flex gap-3 wrapper -->
    </div> <!-- End of header flex wrapper -->
        
        @if(auth()->check() && auth()->user()->isSuperAdmin())
        <!-- Modal Reset Permission -->
        <div id="resetPermissionModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <!-- Background overlay -->
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity backdrop-blur-sm" aria-hidden="true" onclick="closeResetModal()"></div>

                <!-- This element is to trick the browser into centering the modal contents. -->
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <!-- Modal panel -->
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-orange-200">
                    <div class="bg-orange-600 px-4 py-3 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-white flex items-center">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            Konfirmasi Keamanan
                        </h3>
                        <button type="button" class="text-white hover:text-orange-200 transition-colors focus:outline-none" onclick="closeResetModal()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    
                    <div class="bg-white px-6 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-orange-100 sm:mx-0 sm:h-10 sm:w-10">
                                <i class="fas fa-shield-alt text-orange-600"></i>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <div class="mt-2">
                                    <p class="text-sm text-gray-600 leading-relaxed">
                                        Anda akan menghapus semua permission user (kecuali Admin dan Kiky). Tindakan ini <span class="font-bold text-red-600 underline decoration-red-300 decoration-2">tidak dapat dibatalkan</span>.
                                    </p>
                                    <p class="mt-2 text-xs text-gray-500 italic">
                                        Masukkan password login Anda untuk mengonfirmasi tindakan ini.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-6">
                            <label for="modal-password" class="block text-sm font-bold text-gray-700 mb-2">Password Anda</label>
                            <div class="relative group">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i class="fas fa-key text-gray-400 group-focus-within:text-orange-500 transition-colors"></i>
                                </div>
                                <input type="password" id="modal-password" 
                                       class="block w-full pl-11 pr-12 py-3.5 border-2 border-gray-100 rounded-2xl focus:ring-0 focus:border-orange-500 text-sm transition-all bg-gray-50 focus:bg-white placeholder-gray-300" 
                                       placeholder="Masukkan password konfirmasi..."
                                       onkeyup="if(event.key === 'Enter') submitResetForm()">
                                <button type="button" onclick="togglePasswordVisibility()" class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-orange-600 transition-colors focus:outline-none">
                                    <i id="password-toggle-icon" class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-gray-50 px-6 py-4 sm:flex sm:flex-row-reverse gap-3">
                        <button type="button" onclick="submitResetForm()"
                                class="w-full inline-flex justify-center rounded-xl border border-transparent shadow-md px-6 py-2.5 bg-orange-600 text-base font-semibold text-white hover:bg-orange-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:w-auto sm:text-sm transition-all hover:-translate-y-0.5">
                            Reset Sekarang
                        </button>
                        <button type="button" onclick="closeResetModal()"
                                class="mt-3 w-full inline-flex justify-center rounded-xl border border-gray-300 shadow-sm px-6 py-2.5 bg-white text-base font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-orange-500 sm:mt-0 sm:w-auto sm:text-sm transition-all">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            function openResetModal() {
                document.getElementById('resetPermissionModal').classList.remove('hidden');
                setTimeout(() => {
                    document.getElementById('modal-password').focus();
                }, 100);
            }

            function closeResetModal() {
                document.getElementById('resetPermissionModal').classList.add('hidden');
                document.getElementById('modal-password').value = '';
                // Reset input type and icon
                const input = document.getElementById('modal-password');
                const icon = document.getElementById('password-toggle-icon');
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }

            function togglePasswordVisibility() {
                const input = document.getElementById('modal-password');
                const icon = document.getElementById('password-toggle-icon');
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            }

            function submitResetForm() {
                const password = document.getElementById('modal-password').value;
                if (!password) {
                    alert('Silakan masukkan password Anda.');
                    document.getElementById('modal-password').focus();
                    return;
                }
                
                document.getElementById('reset-password-input').value = password;
                document.getElementById('reset-permissions-form').submit();
            }
        </script>
        @endif

    <!-- Data Prospek Berdasarkan Tujuan dan Ukuran Kontainer -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="bg-gray-50 px-4 py-2 border-b border-gray-200">
            <h3 class="text-base font-semibold text-gray-800 flex items-center">
                <i class="fas fa-chart-bar mr-1 text-blue-600"></i>
                Data Prospek Berdasarkan Tujuan dan Ukuran Kontainer
            </h3>
            <p class="text-xs text-gray-600">Data prospek yang belum dimuat ke kapal</p>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">
                            <i class="fas fa-map-marker-alt mr-1"></i>
                            Tujuan
                        </th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">
                            <i class="fas fa-cube mr-1"></i>
                            20ft
                        </th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">
                            <i class="fas fa-cubes mr-1"></i>
                            40ft
                        </th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">
                            <i class="fas fa-truck mr-1"></i>
                            Cargo
                        </th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">
                            <i class="fas fa-calculator mr-1"></i>
                            Total
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @php
                        $tujuanColors = [
                            'Jakarta' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-800', 'badge' => 'bg-blue-100'],
                            'Batam' => ['bg' => 'bg-green-50', 'text' => 'text-green-800', 'badge' => 'bg-green-100'],
                            'Pinang' => ['bg' => 'bg-orange-50', 'text' => 'text-orange-800', 'badge' => 'bg-orange-100']
                        ];
                    @endphp
                    
                    @foreach($prospekData as $tujuan => $data)
                        @php
                            $colors = $tujuanColors[$tujuan] ?? ['bg' => 'bg-gray-50', 'text' => 'text-gray-800', 'badge' => 'bg-gray-100'];
                            $total = $data['20ft'] + $data['40ft'] + $data['Cargo'];
                        @endphp
                        <tr class="hover:{{ $colors['bg'] }} transition-colors duration-150">
                            <td class="px-3 py-2 whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium {{ $colors['badge'] }} {{ $colors['text'] }}">
                                    <i class="fas fa-map-marker-alt mr-1"></i>
                                    {{ $tujuan }}
                                </span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-center">
                                <span class="text-lg font-bold text-gray-900">{{ $data['20ft'] }}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-center">
                                <span class="text-lg font-bold text-gray-900">{{ $data['40ft'] }}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-center">
                                <span class="text-lg font-bold text-gray-900">{{ $data['Cargo'] }}</span>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-center">
                                <span class="text-lg font-bold {{ $colors['text'] }}">{{ $total }}</span>
                            </td>
                        </tr>
                    @endforeach
                    
                    <!-- Total Row -->
                    <tr class="bg-gray-100 border-t-2 border-gray-300">
                        <td class="px-3 py-2 whitespace-nowrap">
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-gray-800 text-white">
                                <i class="fas fa-calculator mr-1"></i>
                                TOTAL
                            </span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-center">
                            <span class="text-lg font-bold text-purple-600">
                                {{ array_sum(array_column($prospekData, '20ft')) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-center">
                            <span class="text-lg font-bold text-indigo-600">
                                {{ array_sum(array_column($prospekData, '40ft')) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-center">
                            <span class="text-lg font-bold text-yellow-600">
                                {{ array_sum(array_column($prospekData, 'Cargo')) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 whitespace-nowrap text-center">
                            <span class="text-xl font-bold text-gray-800">
                                {{ array_sum(array_column($prospekData, '20ft')) + array_sum(array_column($prospekData, '40ft')) + array_sum(array_column($prospekData, 'Cargo')) }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Rekap Kerja Supir (Jakarta) -->
    @if(isset($rekapKerjaSupirJakarta) && $rekapKerjaSupirJakarta->count() > 0)
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mt-8">
        <div class="bg-blue-50 px-4 py-3 border-b border-blue-200 flex justify-between items-center">
            <div>
                <h3 class="text-base font-semibold text-blue-800 flex items-center">
                    <i class="fas fa-truck mr-2 text-blue-600"></i>
                    Rekap Kerja Supir (Cabang Jakarta)
                </h3>
                <p class="text-xs text-blue-600">Memonitor supir yang bekerja berdasarkan waktu terakhir mendapatkan Surat Jalan</p>
            </div>
        </div>
        
        <div class="p-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($rekapKerjaSupirJakarta as $data)
                @php
                    $hariIni = now()->startOfDay();
                    $lamaTidakKerja = 0;
                    $isIdle = false;
                    $isVeryIdle = false;
                    
                    if ($data->terakhir_surat_jalan) {
                        $tanggalTerakhir = \Carbon\Carbon::parse($data->terakhir_surat_jalan)->startOfDay();
                        $lamaTidakKerja = $tanggalTerakhir->diffInDays($hariIni);
                        $isIdle = $lamaTidakKerja >= 3 && $lamaTidakKerja < 7;
                        $isVeryIdle = $lamaTidakKerja >= 7;
                    } else {
                        $isVeryIdle = true; // Belum pernah dapat SJ
                    }
                    
                    if ($isVeryIdle) {
                        $cardClass = 'bg-red-50 border-red-200 hover:border-red-400 hover:shadow-sm';
                        $supirClass = 'text-red-700';
                        $statusClass = 'text-red-900';
                        $labelClass = 'text-red-600';
                    } elseif ($isIdle) {
                        $cardClass = 'bg-orange-50 border-orange-200 hover:border-orange-400 hover:shadow-sm';
                        $supirClass = 'text-orange-700';
                        $statusClass = 'text-orange-900';
                        $labelClass = 'text-orange-600';
                    } else {
                        $cardClass = 'bg-gray-50 border-gray-200 hover:border-blue-300 hover:shadow-sm';
                        $supirClass = 'text-gray-600 group-hover:text-blue-700';
                        $statusClass = 'text-gray-800 group-hover:text-blue-900';
                        $labelClass = 'text-gray-500 group-hover:text-blue-600';
                    }
                @endphp
                <div class="{{ $cardClass }} rounded-lg p-3 border flex flex-col items-center justify-center text-center transition-all duration-200 group relative">
                    <div class="flex items-center justify-center gap-1 mb-1">
                        <span class="text-xs {{ $supirClass }} font-semibold uppercase tracking-wider truncate w-full" title="{{ $data->nama_lengkap }}">
                            {{ $data->nama_panggilan ?: 'Tanpa Nama' }}
                        </span>
                        @if($isVeryIdle)
                            <i class="fas fa-exclamation-triangle text-red-500 text-[10px]" title="Lebih dari 7 hari atau belum pernah"></i>
                        @endif
                    </div>
                    <span class="text-xl font-bold {{ $statusClass }}">
                        @if($data->terakhir_surat_jalan)
                            {{ $lamaTidakKerja }} <span class="text-[11px] font-normal">Hari</span>
                        @else
                            <span class="text-sm">Belum Ada</span>
                        @endif
                    </span>
                    <span class="text-[10px] {{ $labelClass }} mt-1 block">
                        @if($data->terakhir_surat_jalan)
                            Terakhir SJ: {{ \Carbon\Carbon::parse($data->terakhir_surat_jalan)->format('d/m/Y') }}
                        @else
                            Tidak Ada SJ
                        @endif
                    </span>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Rekap Supir Menunggu Approval Tanda Terima & Rekap Kerja -->
    @if($rekapSupirBelumTandaTerima->count() > 0)
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mt-8">
        <div class="bg-indigo-50 px-4 py-3 border-b border-indigo-200 flex justify-between items-center">
            <div>
                <h3 class="text-base font-semibold text-indigo-800 flex items-center">
                    <i class="fas fa-users mr-2 text-indigo-600"></i>
                    Rekap Supir Menunggu Approval Tanda Terima & Status Kerja
                </h3>
                <p class="text-xs text-indigo-600">Total {{ $rekapSupirBelumTandaTerima->sum('total') }} surat jalan muat/bongkaran belum selesai tanda terima. Status warna juga menandakan berapa lama supir tidak mendapat Surat Jalan.</p>
            </div>
            @if(request('supir'))
                <a href="{{ route('dashboard', request()->except(['supir', 'page'])) }}" class="text-xs bg-white text-indigo-600 px-2 py-1 rounded border border-indigo-200 hover:bg-indigo-50 transition-colors">
                    Reset Filter
                </a>
            @endif
        </div>
        
        <div class="p-4">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                @foreach($rekapSupirBelumTandaTerima as $data)
                @php
                    $isActive = request('supir') == $data->supir;
                    $hasOverdue = false;
                    if ($data->oldest_uang_jalan) {
                        $tanggalUj = \Carbon\Carbon::parse($data->oldest_uang_jalan)->startOfDay();
                        $hariIni = \Carbon\Carbon::parse($filterDate ?? now())->startOfDay();
                        $hasOverdue = $tanggalUj->diffInDays($hariIni) > 3 && $tanggalUj->isBefore($hariIni);
                    }
                    
                    // Logic for work status
                    $hariIni = \Carbon\Carbon::parse($filterDate ?? now())->startOfDay();
                    $lamaTidakKerja = 0;
                    $isIdle = false;
                    $isVeryIdle = false;
                    
                    if ($data->terakhir_surat_jalan) {
                        $tanggalTerakhir = \Carbon\Carbon::parse($data->terakhir_surat_jalan)->startOfDay();
                        $lamaTidakKerja = $tanggalTerakhir->diffInDays($hariIni);
                        $isIdle = $lamaTidakKerja >= 3 && $lamaTidakKerja < 7;
                        $isVeryIdle = $lamaTidakKerja >= 7;
                    } else {
                        $isVeryIdle = true; // Belum pernah dapat SJ
                    }
                    
                    if ($isActive) {
                        $cardClass = $hasOverdue ? 'bg-red-100 border-red-500 ring-1 ring-red-500' : 'bg-indigo-100 border-indigo-500 ring-1 ring-indigo-500';
                    } else {
                        if ($isVeryIdle) {
                            $cardClass = 'bg-red-50 border-red-200 hover:border-red-400 hover:shadow-sm';
                        } elseif ($isIdle) {
                            $cardClass = 'bg-orange-50 border-orange-200 hover:border-orange-400 hover:shadow-sm';
                        } else {
                            $cardClass = 'bg-gray-50 border-gray-200 hover:border-indigo-300 hover:shadow-sm';
                        }
                    }
                    
                    $supirClass = $isActive ? ($hasOverdue ? 'text-red-700' : 'text-indigo-700') : ($isVeryIdle ? 'text-red-600' : ($isIdle ? 'text-orange-600' : 'text-gray-600'));
                    $totalClass = $isActive ? ($hasOverdue ? 'text-red-900' : 'text-indigo-900') : ($isVeryIdle ? 'text-red-800' : ($isIdle ? 'text-orange-800' : 'text-gray-800'));
                    $labelClass = $isActive ? ($hasOverdue ? 'text-red-600' : 'text-indigo-600') : ($isVeryIdle ? 'text-red-500' : ($isIdle ? 'text-orange-500' : 'text-gray-500'));
                @endphp
                <a href="{{ route('dashboard', array_merge(request()->except('page'), ['supir' => $isActive ? null : $data->supir])) }}" 
                   class="{{ $cardClass }} rounded-lg p-3 border flex flex-col items-center justify-center text-center transition-all duration-200 cursor-pointer group relative">
                    <div class="flex flex-col items-center justify-center gap-1 mb-1">
                        <div class="flex items-center justify-center gap-1">
                            <span class="text-xs {{ $supirClass }} font-semibold uppercase tracking-wider truncate max-w-[100px]" title="{{ $data->nama_lengkap ?? $data->supir }}">
                                {{ $data->supir ?: 'Tanpa Nama' }}
                            </span>
                            @if($hasOverdue)
                                <i class="fas fa-exclamation-triangle text-red-500 text-[10px]" title="Ada SJ tertunda > 3 hari"></i>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center justify-center gap-1">
                            @if(isset($data->is_customer) && $data->is_customer)
                                <span class="text-[9px] px-1.5 py-0.5 rounded bg-purple-100 text-purple-700 font-medium">NON-AYP</span>
                            @endif
                            @if(isset($data->is_vendor) && $data->is_vendor)
                                <span class="text-[9px] px-1.5 py-0.5 rounded bg-teal-100 text-teal-700 font-medium">VENDOR</span>
                            @endif
                        </div>
                    </div>
                    
                    @if($data->total > 0)
                        <span class="text-2xl font-bold {{ $totalClass }}">
                            {{ $data->total }}
                        </span>
                        <span class="text-[10px] {{ $labelClass }}">Surat Jalan Tertunda</span>
                    @else
                        <span class="text-2xl font-bold text-green-600">
                            <i class="fas fa-check-circle"></i>
                        </span>
                        <span class="text-[10px] text-green-600">Semua SJ Selesai</span>
                    @endif
                    
                    <div class="mt-2 pt-2 border-t {{ $isVeryIdle ? 'border-red-200' : ($isIdle ? 'border-orange-200' : 'border-gray-200') }} w-full">
                        <span class="text-[10px] font-medium {{ $isVeryIdle ? 'text-red-600' : ($isIdle ? 'text-orange-600' : 'text-gray-500') }} block leading-tight">
                            @if($data->terakhir_surat_jalan)
                                {{ $lamaTidakKerja }} Hari Tidak SJ<br>
                                <span class="text-[9px] opacity-75">Trx: {{ \Carbon\Carbon::parse($data->terakhir_surat_jalan)->format('d/m/Y') }}</span>
                            @else
                                Belum Pernah SJ
                            @endif
                        </span>
                    </div>

                    @if(isset($data->mutasi))
                    <div class="mt-2 pt-2 border-t {{ $isVeryIdle ? 'border-red-200' : ($isIdle ? 'border-orange-200' : 'border-gray-200') }} w-full grid grid-cols-2 gap-x-2 gap-y-2 text-left">
                        <div class="bg-white/50 rounded px-1.5 py-1">
                            <div class="text-[9px] text-gray-500 font-medium uppercase tracking-wider mb-0.5">Awal</div>
                            <div class="font-bold text-gray-800 text-xs truncate" title="Rp {{ number_format($data->mutasi->saldo_akhir <= 0 ? 0 : $data->mutasi->saldo_awal, 0, ',', '.') }}">Rp {{ number_format($data->mutasi->saldo_akhir <= 0 ? 0 : $data->mutasi->saldo_awal, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-red-50/50 rounded px-1.5 py-1">
                            <div class="text-[9px] text-red-500 font-medium uppercase tracking-wider mb-0.5">Debit</div>
                            <div class="font-bold text-red-700 text-xs truncate" title="Rp {{ number_format($data->mutasi->saldo_akhir <= 0 ? 0 : $data->mutasi->debit, 0, ',', '.') }}">Rp {{ number_format($data->mutasi->saldo_akhir <= 0 ? 0 : $data->mutasi->debit, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-green-50/50 rounded px-1.5 py-1">
                            <div class="text-[9px] text-green-500 font-medium uppercase tracking-wider mb-0.5">Kredit</div>
                            <div class="font-bold text-green-700 text-xs truncate" title="Rp {{ number_format($data->mutasi->saldo_akhir <= 0 ? 0 : $data->mutasi->kredit, 0, ',', '.') }}">Rp {{ number_format($data->mutasi->saldo_akhir <= 0 ? 0 : $data->mutasi->kredit, 0, ',', '.') }}</div>
                        </div>
                        <div class="bg-indigo-50/50 rounded px-1.5 py-1">
                            <div class="text-[9px] text-indigo-500 font-medium uppercase tracking-wider mb-0.5">Akhir</div>
                            <div class="font-bold {{ $data->mutasi->saldo_akhir > 0 ? 'text-red-700' : 'text-green-700' }} text-xs truncate" title="Rp {{ number_format($data->mutasi->saldo_akhir, 0, ',', '.') }}">Rp {{ number_format($data->mutasi->saldo_akhir, 0, ',', '.') }}</div>
                        </div>
                    </div>
                    @endif
                </a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <!-- Data Surat Jalan Menunggu Approval Tanda Terima -->
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mt-8">
        <div class="bg-red-50 px-4 py-3 border-b border-red-200 flex flex-col sm:flex-row justify-between items-center gap-4">
            <div>
                <h3 class="text-base font-semibold text-red-800 flex items-center">
                    <i class="fas fa-exclamation-circle mr-1 text-red-600"></i>
                    Surat Jalan Menunggu Approval Tanda Terima
                </h3>
                <p class="text-xs text-red-600">Surat jalan muat/bongkaran yang sudah dibayar uang jalannya dan belum selesai tanda terima.</p>
            </div>
            
            <form method="GET" action="{{ route('dashboard') }}" class="flex items-center gap-2">
                <!-- Preserve existing query params except per_page -->
                @foreach(request()->except('per_page', 'page') as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                
                <label for="per_page" class="text-xs text-red-700 font-medium whitespace-nowrap">Tampilkan:</label>
                <select name="per_page" id="per_page" onchange="this.form.submit()" class="text-xs border-red-300 focus:border-red-500 focus:ring-red-500 rounded shadow-sm bg-white text-gray-700 py-1 pl-2 pr-6">
                    <option value="5" {{ request('per_page') == 5 ? 'selected' : '' }}>5</option>
                    <option value="10" {{ request('per_page') == 10 ? 'selected' : (!request('per_page') ? 'selected' : '') }}>10</option>
                    <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                </select>
            </form>
        </div>
        
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">No Surat Jalan</th>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tanggal Uang Jalan</th>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Pengirim</th>
                         <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tujuan</th>
                        <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Supir</th>
                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-500 uppercase">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($suratJalanBelumTandaTerima as $sj)
                        @php
                            $isLebihDari3Hari = false;
                            if (optional($sj->uangJalan)->tanggal_uang_jalan) {
                                $tanggalUj = $sj->uangJalan->tanggal_uang_jalan->copy()->startOfDay();
                                $hariIni = now()->startOfDay();
                                $isLebihDari3Hari = $tanggalUj->diffInDays($hariIni) > 3 && $tanggalUj->isBefore($hariIni);
                            }
                            $rowClass = $isLebihDari3Hari ? 'bg-red-50 hover:bg-red-100' : 'hover:bg-red-50';
                            $textClassPrimary = $isLebihDari3Hari ? 'text-red-700 font-bold' : 'text-gray-900 font-medium';
                            $textClassSecondary = $isLebihDari3Hari ? 'text-red-600 font-medium' : 'text-gray-500';
                        @endphp
                        <tr class="{{ $rowClass }} transition-colors duration-150">
                            <td class="px-3 py-2 whitespace-nowrap {{ $textClassPrimary }}">
                                {{ $sj->no_surat_jalan }}
                                @if($sj->dashboard_bongkaran)<span class="ml-1 text-xs text-indigo-600">Bongkaran</span>@endif
                                @if($isLebihDari3Hari)
                                    <i class="fas fa-exclamation-triangle ml-1 text-red-500" title="Lebih dari 3 hari"></i>
                                @endif
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap {{ $textClassSecondary }}">
                                {{ optional($sj->uangJalan)->tanggal_uang_jalan ? $sj->uangJalan->tanggal_uang_jalan->format('d/m/Y') : '-' }}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap {{ $textClassSecondary }}">
                                {{ $sj->dashboard_bongkaran ? $sj->pengirim : ($sj->pengirimRelation->nama ?? $sj->pengirim) }}
                            </td>
                             <td class="px-3 py-2 whitespace-nowrap {{ $textClassSecondary }}">
                                {{ $sj->dashboard_bongkaran ? $sj->tujuan_pengiriman : ($sj->tujuanPengirimanRelation->nama ?? $sj->order->tujuan_kirim ?? $sj->tujuan_pengiriman) }}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap {{ $textClassPrimary }}">
                                {{ $sj->supir }}
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap text-center">
                                <a href="{{ route($sj->dashboard_bongkaran ? 'surat-jalan-bongkaran.show' : 'surat-jalan.show', $sj->id) }}" class="text-blue-600 hover:text-blue-900 text-xs font-medium">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-4 text-center text-gray-500 italic">
                                Semua surat jalan sudah selesai tanda terima.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($suratJalanBelumTandaTerima->hasPages())
        <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
            {{ $suratJalanBelumTandaTerima->links() }}
        </div>
        @endif
    </div>

    {{-- Mutasi Uang Jalan per Supir --}}
    @if(isset($mutasiUangJalan) && $mutasiUangJalan)
    <div class="bg-white rounded-lg shadow-sm overflow-hidden mt-8">
        <div class="bg-blue-50 px-4 py-3 border-b border-blue-200">
            <h3 class="text-base font-semibold text-blue-800 flex items-center">
                <i class="fas fa-wallet mr-2 text-blue-600"></i>
                Rekap Uang Jalan — {{ $mutasiUangJalan->supir === 'NON_AYP' ? 'Supir Non-AYP' : $mutasiUangJalan->supir }}
            </h3>
            <p class="text-xs text-blue-600">Ringkasan mutasi uang jalan sampai dengan {{ \Carbon\Carbon::parse($filterDate ?? now())->format('d/m/Y') }}</p>
        </div>
        
        <div class="p-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                {{-- Saldo Awal --}}
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200 text-center">
                    <span class="text-xs text-gray-500 font-medium uppercase tracking-wider block mb-1">Saldo Awal</span>
                    <span class="text-lg font-bold text-gray-800">Rp {{ number_format($mutasiUangJalan->saldo_akhir <= 0 ? 0 : $mutasiUangJalan->saldo_awal, 0, ',', '.') }}</span>
                </div>
                
                {{-- Total Debit (Uang Jalan Keluar) --}}
                <div class="bg-red-50 rounded-lg p-4 border border-red-200 text-center">
                    <span class="text-xs text-red-500 font-medium uppercase tracking-wider block mb-1">
                        <i class="fas fa-arrow-up mr-1"></i> Debit (UJ Keluar)
                    </span>
                    <span class="text-lg font-bold text-red-700">Rp {{ number_format($mutasiUangJalan->saldo_akhir <= 0 ? 0 : $mutasiUangJalan->total_debit, 0, ',', '.') }}</span>
                </div>
                
                {{-- Total Kredit (Tanda Terima Disetujui Pelabuhan) --}}
                <div class="bg-green-50 rounded-lg p-4 border border-green-200 text-center">
                    <span class="text-xs text-green-500 font-medium uppercase tracking-wider block mb-1">
                        <i class="fas fa-arrow-down mr-1"></i> Kredit (TT Disetujui)
                    </span>
                    <span class="text-lg font-bold text-green-700">Rp {{ number_format($mutasiUangJalan->saldo_akhir <= 0 ? 0 : $mutasiUangJalan->total_kredit, 0, ',', '.') }}</span>
                </div>
                
                {{-- Saldo Akhir --}}
                <div class="bg-indigo-50 rounded-lg p-4 border border-indigo-200 text-center">
                    <span class="text-xs text-indigo-500 font-medium uppercase tracking-wider block mb-1">Saldo Akhir (Outstanding)</span>
                    <span class="text-lg font-bold {{ $mutasiUangJalan->saldo_akhir > 0 ? 'text-red-700' : 'text-green-700' }}">
                        Rp {{ number_format($mutasiUangJalan->saldo_akhir, 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
    @endif

</div>

@php
    $authUser = auth()->user();
    $karyawan = $authUser->karyawan;
    $isAuthorizedApprover = false;
    
    if ($karyawan) {
        $pekerjaan = strtoupper($karyawan->pekerjaan ?? '');
        if (in_array($pekerjaan, ['HRD', 'IT'])) {
            $isAuthorizedApprover = true;
        } else {
            // Check if they are a supervisor (have subordinates)
            $subordinatesCount = \App\Models\Karyawan::where('nik_supervisor', $karyawan->nik)->count();
            if ($subordinatesCount > 0) {
                $isAuthorizedApprover = true;
            }
        }
    }
    
    // Also allow super-admin or specific users
    if ($authUser->hasRole('super-admin') || $authUser->isSuperAdmin()) {
        $isAuthorizedApprover = true;
    }
@endphp

@if($isAuthorizedApprover)
    <!-- Modal Notifikasi Persetujuan Absensi -->
    <div id="approvalNotifModal" class="fixed inset-0 z-[100] hidden items-center justify-center p-4 bg-gray-900/60 backdrop-blur-sm transition-opacity opacity-0">
        <div class="bg-white rounded-xl shadow-2xl max-w-sm w-full overflow-hidden transform scale-95 transition-transform duration-300">
            <div class="bg-blue-600 px-4 py-4 flex items-center justify-center relative">
                <div class="absolute -top-6 -right-6 w-24 h-24 bg-white opacity-10 rounded-full blur-xl"></div>
                <div class="absolute -bottom-6 -left-6 w-24 h-24 bg-white opacity-10 rounded-full blur-xl"></div>
                
                <div class="relative z-10 flex flex-col items-center">
                    <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mb-2 shadow-inner">
                        <i class="fas fa-bell text-3xl text-blue-600 animate-pulse"></i>
                    </div>
                    <h3 class="text-lg font-bold text-white text-center">Permintaan Persetujuan</h3>
                </div>
            </div>
            
            <div class="p-6 text-center">
                <p class="text-gray-600 mb-4 text-sm leading-relaxed">
                    Terdapat <strong id="approvalNotifCount" class="text-blue-600 text-lg">0</strong> permohonan izin/absensi yang menunggu persetujuan Anda.
                </p>
                
                <div class="flex flex-col gap-2">
                    <a href="{{ route('master.persetujuan-absensi.index') }}" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-4 rounded-lg shadow transition-colors flex items-center justify-center">
                        <i class="fas fa-external-link-alt mr-2"></i> Tinjau Sekarang
                    </a>
                    <button onclick="closeApprovalNotifModal()" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium py-2 px-4 rounded-lg transition-colors">
                        Nanti Saja
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', async function() {
            // Check session storage so we don't spam the user every time they go to dashboard
            if (sessionStorage.getItem('approval_notif_shown')) {
                return;
            }

            try {
                // Fetch attendance requests
                const resAtt = await fetch('{{ url("/master/api/admin/pending-attendance") }}');
                const dataAtt = await resAtt.json();
                
                // Fetch permission/leave requests
                const resPerm = await fetch('{{ url("/master/api/admin/pending-permissions") }}');
                const dataPerm = await resPerm.json();
                
                const totalPending = dataAtt.length + dataPerm.length;
                
                if (totalPending > 0) {
                    const modal = document.getElementById('approvalNotifModal');
                    document.getElementById('approvalNotifCount').innerText = totalPending;
                    
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                    
                    // Trigger animation
                    setTimeout(() => {
                        modal.classList.remove('opacity-0');
                        modal.querySelector('.transform').classList.remove('scale-95');
                        modal.querySelector('.transform').classList.add('scale-100');
                    }, 50);
                    
                    // Mark as shown for this session
                    sessionStorage.setItem('approval_notif_shown', 'true');
                }
            } catch (err) {
                console.error('Error fetching pending approvals:', err);
            }
        });

        function closeApprovalNotifModal() {
            const modal = document.getElementById('approvalNotifModal');
            modal.classList.add('opacity-0');
            modal.querySelector('.transform').classList.remove('scale-100');
            modal.querySelector('.transform').classList.add('scale-95');
            
            setTimeout(() => {
                modal.classList.remove('flex');
                modal.classList.add('hidden');
            }, 300);
        }
    </script>
@endif

@endsection
