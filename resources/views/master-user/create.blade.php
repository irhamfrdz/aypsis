@extends('layouts.app')

@section('title','Tambah Pengguna Baru')
@section('content')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css"/>
    <style>
        /* Permission Matrix Styles */
        .permission-matrix {
            border-collapse: collapse;
            width: 100%;
        }

        .permission-matrix th,
        .permission-matrix td {
            padding: 8px 12px;
            text-align: center;
            border: 1px solid #e5e7eb;
        }

        .permission-matrix th {
            background-color: #f9fafb;
            font-weight: 600;
            color: #374151;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .module-header {
            text-align: left !important;
            font-weight: 600;
            background-color: #f3f4f6;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .module-header:hover {
            background-color: #e5e7eb;
        }

        .submodule {
            text-align: left !important;
            padding-left: 40px !important;
            background-color: #fafafa;
        }

        .permission-checkbox {
            accent-color: #3b82f6;
            transform: scale(1.1);
        }

        .expand-icon {
            display: inline-block;
            width: 20px;
            text-align: center;
            transition: transform 0.2s;
        }

        .module-row.expanded .module-header {
            background-color: #dbeafe;
        }

        .submodule-row {
            transition: all 0.2s ease;
        }

        .submodule-row.visible {
            background-color: #fefefe;
        }

        /* Copy Permission Feature Styles */
        .copy-permission-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .permission-matrix {
                font-size: 12px;
            }

            .permission-matrix th,
            .permission-matrix td {
                padding: 6px 8px;
            }

            .submodule {
                padding-left: 30px !important;
            }
        }

        /* Toast Styles */
        .toast-notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            padding: 12px 16px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transform: translateX(400px);
            transition: transform 0.3s ease;
        }

        .toast-notification.show {
            transform: translateX(0);
        }
    </style>
@endpush

<div class="bg-white shadow-md rounded-lg p-6">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Formulir User Baru</h2>

    @if (isset($errors) && is_object($errors) && method_exists($errors, 'any') && $errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-md mb-6">
            <strong class="font-bold">Terjadi kesalahan:</strong>
            <ul class="mt-2 list-disc list-inside">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('master.user.store') }}" method="POST">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700">Username</label>
                <input name="username" required value="{{ old('username') }}" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 p-2.5" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" required class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 p-2.5" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Konfirmasi Password</label>
                <input type="password" name="password_confirmation" required class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 p-2.5" />
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-2">Hubungkan dengan Karyawan (Opsional)</label>

                {{-- Tab Toggle --}}
                <div class="flex rounded-lg border border-gray-300 overflow-hidden mb-3 w-fit">
                    <button type="button" id="tab-tetap"
                        class="px-4 py-1.5 text-sm font-medium tab-karyawan-btn bg-indigo-600 text-white transition-colors"
                        onclick="switchKaryawanTab('tetap')">
                        Karyawan Tetap
                    </button>
                    <button type="button" id="tab-tidak-tetap"
                        class="px-4 py-1.5 text-sm font-medium tab-karyawan-btn bg-white text-gray-600 transition-colors"
                        onclick="switchKaryawanTab('tidak-tetap')">
                        Karyawan Tidak Tetap
                    </button>
                </div>

                {{-- Karyawan Tetap Select --}}
                <div id="panel-tetap">
                    <select name="karyawan_id" id="karyawan_id">
                        <option value="">-- Tidak dihubungkan --</option>
                        @foreach ($karyawans as $karyawan)
                            <option value="{{ $karyawan->id }}" data-nama="{{ $karyawan->nama_panggilan ?: $karyawan->nama_lengkap }}">{{ $karyawan->nama_panggilan ?: $karyawan->nama_lengkap }} @if($karyawan->nik) ({{ $karyawan->nik }}) @endif</option>
                        @endforeach
                    </select>
                </div>

                {{-- Karyawan Tidak Tetap Select --}}
                <div id="panel-tidak-tetap" style="display:none">
                    <select name="karyawan_tidak_tetap_id" id="karyawan_tidak_tetap_id" disabled>
                        <option value="">-- Tidak dihubungkan --</option>
                        @foreach ($karyawanTidakTetaps as $ktt)
                            <option value="{{ $ktt->id }}" data-nama="{{ $ktt->nama_panggilan ?: $ktt->nama_lengkap }}">{{ $ktt->nama_panggilan ?: $ktt->nama_lengkap }} @if($ktt->nik) ({{ $ktt->nik }}) @endif</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <hr class="my-6" />

        {{-- Permissions System - Accurate Style --}}
        <div class="border border-gray-200 rounded-lg p-6 bg-gray-50">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800">Sistem Izin Akses (Accurate Style)</h3>
            </div>

            {{-- Permission Matrix --}}
            <div class="permission-section">
                <div class="permission-section-header">
                    <div class="permission-section-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;"></div>
                    <div>
                        <h4 class="permission-section-title">Matriks Izin Akses Detail</h4>
                        <p class="text-sm text-gray-600 mt-1">Atur izin akses untuk setiap modul dan sub-modul</p>
                    </div>
                </div>

                <div class="overflow-x-auto bg-white rounded-lg border border-gray-200">
                    <div class="p-4 bg-gray-50 border-b border-gray-200 flex justify-between items-center">
                        <div class="text-sm text-gray-600">
                            <strong>Tip:</strong> Gunakan tombol "Centang Semua" untuk memberikan semua izin akses, atau centang secara manual untuk kontrol lebih detail.
                        </div>
                        <button type="button" id="check_all_permissions" class="px-4 py-2 bg-blue-600 text-white text-sm rounded-md hover:bg-blue-700 transition-colors">
                            Centang Semua
                        </button>
                    </div>
                    <table class="permission-matrix">
                        <thead>
                            <tr>
                                <th class="module-header" style="min-width: 200px;">Modul / Sub-Modul</th>
                                <th style="min-width: 80px;">Lihat<br><small class="text-xs text-gray-500">(View)</small></th>
                                <th style="min-width: 80px;">Input<br><small class="text-xs text-gray-500">(Create)</small></th>
                                <th style="min-width: 80px;">Edit<br><small class="text-xs text-gray-500">(Update)</small></th>
                                <th style="min-width: 80px;">Hapus<br><small class="text-xs text-gray-500">(Delete)</small></th>
                                <th style="min-width: 80px;">Setuju<br><small class="text-xs text-gray-500">(Approve)</small></th>
                                <th style="min-width: 80px;">Cetak<br><small class="text-xs text-gray-500">(Print)</small></th>
                                <th style="min-width: 80px;">Export<br><small class="text-xs text-gray-500">(Export)</small></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="module-row" data-module="rekap-premi-abk">
                                <td class="module-header"><div class="font-semibold">REKAP PREMI ABK</div><div class="text-xs text-gray-500">Rekap dan Laporan</div></td>
                                <td class="text-center"><input type="checkbox" name="permissions[rekap-premi-abk][view]" value="1" class="permission-checkbox" @checked(old('permissions.rekap-premi-abk.view'))></td>
                                <td class="text-center"><input type="checkbox" name="permissions[rekap-premi-abk][create]" value="1" class="permission-checkbox" @checked(old('permissions.rekap-premi-abk.create'))></td>
                                <td class="text-center"><input type="checkbox" name="permissions[rekap-premi-abk][update]" value="1" class="permission-checkbox" aria-label="Edit Detail Premi ABK" @checked(old('permissions.rekap-premi-abk.update'))></td>
                                <td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td>
                            </tr>
                            {{-- Dashboard --}}
                            <tr class="module-row" data-module="dashboard">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Dashboard</div>
                                            <div class="text-xs text-gray-500">Halaman utama sistem</div>
                                        </div>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[dashboard][view]" value="1" class="permission-checkbox" checked></td>
                                <td>-</td>
                                <td>-</td>
                                <td>-</td>
                                <td>-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- User --}}
                            <tr class="module-row" data-module="user">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">User</div>
                                            <div class="text-xs text-gray-500">Modul pengelolaan user dan karyawan</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="user-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            {{-- User Sub-modules --}}
                            {{-- Hidden checkbox for master-karyawan main permission --}}
                            <tr style="display:none;">
                                <td>
                                    <input type="hidden" name="permissions[master-karyawan][main]" value="0" id="master-karyawan-main">
                                    <input type="checkbox" name="permissions[master-karyawan][main]" value="1" id="master-karyawan-main-checkbox" class="hidden">
                                </td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data User</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-user][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-user][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-user][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-user][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Karyawan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-karyawan][view]" value="1" class="permission-checkbox karyawan-permission"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan][create]" value="1" class="permission-checkbox karyawan-permission"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan][update]" value="1" class="permission-checkbox karyawan-permission"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan][delete]" value="1" class="permission-checkbox karyawan-permission"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td><input type="checkbox" name="permissions[master-karyawan][print]" value="1" class="permission-checkbox karyawan-permission"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan][export]" value="1" class="permission-checkbox karyawan-permission"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-blue-600 font-bold">Master Data ABK</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-karyawan-abk][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan-abk][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan-abk][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan-abk][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td><input type="checkbox" name="permissions[master-karyawan-abk][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-karyawan-abk][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-amber-600 font-bold italic">Persetujuan Edit Karyawan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-karyawan-approval][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Group BP Jamsostek</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-group-bp-jamsostek][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-group-bp-jamsostek][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-group-bp-jamsostek][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-group-bp-jamsostek][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Divisi</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-divisi][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-divisi][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-divisi][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-divisi][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Pekerjaan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pekerjaan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pekerjaan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pekerjaan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pekerjaan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td><input type="checkbox" name="permissions[master-pekerjaan][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pekerjaan][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Pajak</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pajak][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pajak][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pajak][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pajak][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Mobil</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-mobil][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-mobil][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-mobil][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-mobil][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Master Chasis Batam --}}
                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Master Chasis Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-chasis-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-chasis-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-chasis-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-chasis-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Bank</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-bank][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-bank][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-bank][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-bank][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Persetujuan User</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[user-approval][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[user-approval][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[user-approval][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[user-approval][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td><input type="checkbox" name="permissions[user-approval][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[user-approval][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Kelola Absensi (Akses Penuh) --}}
                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Kelola Absensi (Akses Penuh)</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[kelola-absensi][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Data Absensi --}}
                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data & Rekap Absensi</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[absensi][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[absensi][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[absensi][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[absensi][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td>
                                    <div class="flex flex-col items-center">
                                        <input type="checkbox" name="permissions[absensi][rekap]" value="1" class="permission-checkbox">
                                        <span class="text-[10px] text-gray-500 font-medium mt-1">Rekap</span>
                                    </div>
                                </td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Dashboard HRD --}}
                            <tr class="submodule-row" data-parent="user">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Dashboard HRD</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[hrd-dashboard][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[hrd-dashboard][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Persetujuan Absensi Lupa --}}
                            <tr class="module-row" data-module="approval">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div><div class="font-semibold">Approval</div><div class="text-xs text-gray-500">Persetujuan absensi dan lembur HRD</div></div>
                                    </div>
                                </td>
                                <td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td>
                            </tr>
                            <tr class="submodule-row" data-parent="approval">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Persetujuan Absensi Lupa</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lupa][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lupa][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lupa][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lupa][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lupa][approve]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>
                            <tr class="submodule-row" data-parent="approval">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Persetujuan Absen Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lembur][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lembur][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lembur][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lembur][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[approval-absensi-lembur][approve]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>
                            @include('master-user.partials.approval-lembur-hrd-permissions')

                            {{-- Data Karyawan (Cuti & Uang Makan) --}}
                            <tr class="module-row" data-module="data-karyawan">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Data Uang Makan & Cuti</div>
                                            <div class="text-xs text-gray-500">Kelola uang makan dan cuti karyawan</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="data-karyawan-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="data-karyawan-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="data-karyawan-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="data-karyawan-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Data Uang Makan --}}
                            <tr class="submodule-row" data-parent="data-karyawan">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Data Uang Makan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[data-uang-makan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[data-uang-makan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[data-uang-makan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[data-uang-makan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Data Cuti --}}
                            <tr class="submodule-row" data-parent="data-karyawan">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Data Uang Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[data-cuti][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[data-cuti][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[data-cuti][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[data-cuti][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Data --}}
                            <tr class="module-row" data-module="master">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Master Data</div>
                                            <div class="text-xs text-gray-500">Data master sistem</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Kontainer</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-kontainer][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kontainer][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kontainer][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kontainer][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Perbaikan Kontainer --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Perbaikan Kontainer</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[perbaikan-kontainer][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[perbaikan-kontainer][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[perbaikan-kontainer][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[perbaikan-kontainer][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Pranota Perbaikan Kontainer --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pranota Perbaikan Kontainer</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-perbaikan-kontainer][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-perbaikan-kontainer][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-perbaikan-kontainer][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-perbaikan-kontainer][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[pranota-perbaikan-kontainer][print]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pranota Uang Makan --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pranota Uang Makan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-uang-makan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-makan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-makan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-makan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-makan][print]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Riwayat Pranota PUML --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Riwayat Pranota PUML</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-puml][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-puml][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-puml][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-puml][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Permission</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-permission][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-permission][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-permission][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-permission][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Template WA</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-wa-templates][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-wa-templates][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-wa-templates][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-wa-templates][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Kelola Mesin --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Kelola Mesin</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[mesin][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[mesin][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[mesin][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[mesin][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Mobil</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-mobil][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-mobil][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-mobil][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-mobil][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Kapal</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-kapal][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kapal][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kapal][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kapal][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td><input type="checkbox" name="permissions[master-kapal][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kapal][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Pricelist Sewa Kontainer</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-sewa-kontainer][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-sewa-kontainer][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-sewa-kontainer][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-sewa-kontainer][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Pricelist Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Pricelist Uang Jalan Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-uang-jalan-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-uang-jalan-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-uang-jalan-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-uang-jalan-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Pricelist Kanisir Ban</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-kanisir-ban][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-kanisir-ban][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-kanisir-ban][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-kanisir-ban][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="inline-block w-3 h-3 bg-indigo-100 rounded-full mr-3"></span>
                                        <div class="text-sm">Kelola BBM</div>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-kelola-bbm][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kelola-bbm][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kelola-bbm][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kelola-bbm][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Tipe Akun</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-tipe-akun][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-tipe-akun][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-tipe-akun][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-tipe-akun][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Data Kode Nomor --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Data Kode Nomor</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-kode-nomor][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kode-nomor][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kode-nomor][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kode-nomor][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Data Nomor Terakhir --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Data Nomor Terakhir</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-nomor-terakhir][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-nomor-terakhir][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-nomor-terakhir][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-nomor-terakhir][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Vendor Supir --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Vendor Supir</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-vendor-supir][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-vendor-supir][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-vendor-supir][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-vendor-supir][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Vendor Amprahan --}}
                             <tr class="submodule-row" data-parent="master">
                                 <td class="submodule">
                                     <div class="flex items-center">
                                         <span class="text-sm mr-2">└─</span>
                                         <span>Master Vendor Amprahan</span>
                                     </div>
                                 </td>
                                 <td><input type="checkbox" name="permissions[master-vendor-amprahan][view]" value="1" class="permission-checkbox"></td>
                                 <td><input type="checkbox" name="permissions[master-vendor-amprahan][create]" value="1" class="permission-checkbox"></td>
                                 <td><input type="checkbox" name="permissions[master-vendor-amprahan][update]" value="1" class="permission-checkbox"></td>
                                 <td><input type="checkbox" name="permissions[master-vendor-amprahan][delete]" value="1" class="permission-checkbox"></td>
                                 <td class="empty-cell"></td>
                                 <td class="empty-cell"></td>
                                 <td class="empty-cell"></td>
                             </tr>

                             {{-- Lokasi Absensi --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Lokasi Absensi</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-lokasi-absensi][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lokasi-absensi][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lokasi-absensi][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lokasi-absensi][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lokasi-absensi][approve]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Jam Kerja --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Jam Kerja</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-jam-kerja][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-jam-kerja][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-jam-kerja][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-jam-kerja][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Perencanaan Lembur --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Perencanaan Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-perencanaan-lembur][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-perencanaan-lembur][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-perencanaan-lembur][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-perencanaan-lembur][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                             {{-- Master Gudang Ban --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Gudang Ban</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-gudang-ban][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-gudang-ban][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-gudang-ban][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-gudang-ban][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td><input type="checkbox" name="permissions[master-gudang-ban][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Riwayat Pasang Ban --}}
                            <tr class="submodule-row" data-parent="master">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Riwayat Pasang Ban</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[riwayat-pasang-ban][view]" value="1" class="permission-checkbox" @if(old('permissions.riwayat-pasang-ban.view')) checked @endif></td>
                                <td class="text-center text-gray-400">-</td>
                                <td class="text-center text-gray-400">-</td>
                                <td class="text-center text-gray-400">-</td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td><input type="checkbox" name="permissions[riwayat-pasang-ban][export]" value="1" class="permission-checkbox" @if(old('permissions.riwayat-pasang-ban.export')) checked @endif></td>
                            </tr>

                            {{-- Aktivitas Supir --}}
                            <tr class="module-row" data-module="aktivitas-supir">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Aktivitas Supir</div>
                                            <div class="text-xs text-gray-500">Modul pengelolaan aktivitas dan kegiatan supir</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-supir-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            {{-- Aktivitas Supir Sub-modules --}}
                            <tr class="submodule-row" data-parent="aktivitas-supir">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Tujuan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-tujuan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-tujuan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-tujuan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-tujuan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="aktivitas-supir">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Data Kegiatan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-kegiatan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kegiatan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kegiatan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-kegiatan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="aktivitas-supir">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Biaya Bensin</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[biaya-bensin][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[biaya-bensin][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[biaya-bensin][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[biaya-bensin][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>


                            {{-- Uang Jalan Supir --}}
                            <tr class="module-row" data-module="uang-jalan-supir">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Uang Jalan Supir</div>
                                            <div class="text-xs text-gray-500">Modul permohonan, pranota dan approval uang jalan supir</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="uang-jalan-supir-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            {{-- Uang Jalan Supir Sub-modules --}}
                            
                            {{-- Permintaan Amprahan --}}
                            <tr class="submodule-row" data-parent="aktivitas">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Permintaan Amprahan (PWA)</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-amprahan][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Permohonan Pinjaman Karyawan --}}
                            <tr class="submodule-row" data-parent="aktivitas">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">&boxur;&boxh;</span>
                                        <span class="font-bold text-amber-600">Permohonan Pinjaman Karyawan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[permohonan-pinjaman-karyawan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[permohonan-pinjaman-karyawan][create]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[permohonan-pinjaman-karyawan][approve]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>



                            {{-- Master Tarif --}}
                            <tr class="module-row" data-module="master-tarif">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Master Tarif</div>
                                            <div class="text-xs text-gray-500">Pengaturan tarif dan harga</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-tarif-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-tarif-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-tarif-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="master-tarif-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pricelist Biaya Trucking --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Pricelist Biaya Trucking</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-trucking][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-trucking][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-trucking][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-trucking][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist Lembur --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lembur][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master LWBP Lama --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master LWBP Lama</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-lwbp-lama][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lwbp-lama][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lwbp-lama][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-lwbp-lama][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist Labuh Tambat --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist Labuh Tambat</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-labuh-tambat][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-labuh-tambat][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-labuh-tambat][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-labuh-tambat][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist Freight --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist Freight</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-freight][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-freight][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-freight][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-freight][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist LOLO --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist LOLO</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist LOLO Batam --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist LOLO Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-lolo-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist Langsir Batam --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist Langsir Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-langsir-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-langsir-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-langsir-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-langsir-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Master Pricelist Biaya Storage --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Master Pricelist Biaya Storage</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pricelist Biaya Storage Pelindo --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule"><div class="flex items-center"><span class="text-sm mr-2">â””â”€</span><span>Pricelist Biaya Storage Pelindo</span></div></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage-pelindo][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage-pelindo][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage-pelindo][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-biaya-storage-pelindo][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td>
                            </tr>

                            {{-- Pricelist Vendor Supir --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Pricelist Vendor Supir</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-vendor-supir][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-vendor-supir][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-vendor-supir][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-vendor-supir][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>
                            {{-- Pricelist Meratus --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Pricelist Meratus</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-meratus][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-meratus][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-meratus][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-meratus][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pricelist Temas --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-blue-600 font-bold">Pricelist Temas</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-temas][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-temas][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-temas][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-temas][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pricelist Tanto --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-purple-600 font-bold">Pricelist Tanto</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-tanto][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-tanto][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-tanto][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-tanto][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pricelist Pelindo --}}
                            <tr class="submodule-row" data-parent="master-tarif">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-blue-600 font-bold">Pricelist Pelindo</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[master-pricelist-pelindo][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-pelindo][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-pelindo][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[master-pricelist-pelindo][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Operational --}}
                            <tr class="module-row" data-module="operational">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Operational</div>
                                            <div class="text-xs text-gray-500">Modul operasional untuk surat jalan, uang jalan, dan proses operasional lainnya</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="operational-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            {{-- Operational Sub-modules --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Uang Jalan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[uang-jalan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Uang Jalan Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Uang Jalan Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[uang-jalan-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Uang Jalan Bongkaran --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Uang Jalan Bongkaran</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Uang Jalan Bongkaran Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-blue-600 font-bold">Uang Jalan Bongkaran Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[uang-jalan-bongkaran-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Pranota Uang Jalan --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Pranota Uang Jalan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-uang-jalan][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Tanda Terima Tanpa Surat Jalan --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Tanda Terima (Tanpa Surat Jalan)</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[tanda-terima-tanpa-surat-jalan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-tanpa-surat-jalan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-tanpa-surat-jalan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-tanpa-surat-jalan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Dokumen Tanda Terima --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Dokumen Tanda Terima</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[dokumen-tanda-terima][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule"><div class="flex items-center"><span class="text-sm mr-2">??</span><span>Pengisian Tanggal Dokumen</span></div></td>
                                <td><input type="checkbox" name="permissions[pengisian-tanggal-dokumen][manage]" value="1" class="permission-checkbox" title="Izin akses dan kelola Pengisian Tanggal Dokumen" @checked(old('permissions.pengisian-tanggal-dokumen.manage'))></td>
                                <td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td>
                            </tr>


                            {{-- Surat Jalan Bongkaran --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Surat Jalan Bongkaran</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][view]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][create]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][update]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][delete]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.delete')) checked @endif></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][print]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][export]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.export')) checked @endif></td>
                            </tr>

                            {{-- Outstanding Surat Jalan Bongkaran --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-amber-600 font-semibold">Outstanding Surat Jalan Bongkaran</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran][outstanding]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran.outstanding')) checked @endif></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Surat Jalan Bongkaran Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-blue-600 font-bold">Surat Jalan Bongkaran Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran-batam][view]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran-batam.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran-batam][create]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran-batam.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran-batam][update]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran-batam.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran-batam][delete]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran-batam.delete')) checked @endif></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran-batam][print]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran-batam.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-bongkaran-batam][export]" value="1" class="permission-checkbox" @if(old('permissions.surat-jalan-bongkaran-batam.export')) checked @endif></td>
                            </tr>

                            {{-- Pranota Lembur --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Pranota Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-lembur][export]" value="1" class="permission-checkbox"></td>
                            </tr>
                            {{-- Surat Jalan Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-green-600 font-bold">Surat Jalan Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-batam][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Surat Jalan Tarik Kosong Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-blue-600 font-bold">Surat Jalan Tarik Kosong Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[surat-jalan-tarik-kosong-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-tarik-kosong-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-tarik-kosong-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-tarik-kosong-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[surat-jalan-tarik-kosong-batam][print]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Tanda Terima Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-green-600 font-bold">Tanda Terima Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[tanda-terima-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>

                            {{-- Tanda Terima SJ Tarik Kosong Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-blue-600 font-bold">Tanda Terima SJ Tarik Kosong Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[tanda-terima-surat-jalan-tarik-kosong-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-surat-jalan-tarik-kosong-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-surat-jalan-tarik-kosong-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-surat-jalan-tarik-kosong-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-surat-jalan-tarik-kosong-batam][print]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Langsir Kontainer Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-purple-600 font-bold">Langsir Kontainer Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[langsir-batam][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[langsir-batam][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[langsir-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[langsir-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Tagihan LOLO Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-teal-600 font-bold">Tagihan LOLO Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][view]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][create]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][update]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][delete]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.delete')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][approve]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.approve')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][print]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-lolo-batam][export]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-lolo-batam.export')) checked @endif></td>
                            </tr>

                            {{-- Tagihan Lain Lain Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule"><div class="flex items-center"><span class="text-sm mr-2">└─</span><span class="text-blue-600 font-bold">Tagihan Lain Lain Batam</span></div></td>
                                <td><input type="checkbox" name="permissions[tagihan-service-kendaraan-batam][view]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-service-kendaraan-batam.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-service-kendaraan-batam][create]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-service-kendaraan-batam.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-service-kendaraan-batam][update]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-service-kendaraan-batam.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tagihan-service-kendaraan-batam][delete]" value="1" class="permission-checkbox" @if(old('permissions.tagihan-service-kendaraan-batam.delete')) checked @endif></td>
                                <td class="empty-cell"></td><td class="empty-cell"></td><td class="empty-cell"></td>
                            </tr>

                            {{-- Pranota LOLO Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span class="text-teal-600 font-bold">Pranota LOLO Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][view]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][create]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][update]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][delete]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.delete')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][approve]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.approve')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][print]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pranota-lolo-batam][export]" value="1" class="permission-checkbox" @if(old('permissions.pranota-lolo-batam.export')) checked @endif></td>
                            </tr>

                            {{-- Tanda Terima Bongkaran --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Tanda Terima Bongkaran</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran][view]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran][create]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran][update]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran][delete]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran.delete')) checked @endif></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran][print]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran][export]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran.export')) checked @endif></td>
                            </tr>

                            {{-- Tanda Terima Bongkaran Batam --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Tanda Terima Bongkaran Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran-batam][view]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran-batam.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran-batam][create]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran-batam.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran-batam][update]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran-batam.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran-batam][delete]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran-batam.delete')) checked @endif></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran-batam][print]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran-batam.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[tanda-terima-bongkaran-batam][export]" value="1" class="permission-checkbox" @if(old('permissions.tanda-terima-bongkaran-batam.export')) checked @endif></td>
                            </tr>
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center text-teal-600 font-bold">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Prospek Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[prospek-batam][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[prospek-batam][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[prospek-batam][delete]" value="1" class="permission-checkbox"></td>
                                <td class="text-center text-gray-400">-</td>
                                <td>-</td>
                                <td>-</td>
                            </tr>
                            
                            {{-- Monitoring Cek Kendaraan --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Monitoring Cek Kendaraan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[monitoring-cek-kendaraan][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Monitoring Cek Harian --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Dashboard Cek Harian</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[monitoring-cek-kendaraan-daily][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Monitoring Cek Mingguan --}}
                            <tr class="submodule-row" data-parent="operational">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Dashboard Cek Mingguan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[monitoring-cek-kendaraan-weekly][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Aktivitas Lain-lain --}}
                            <tr class="module-row" data-module="aktivitas-lainnya">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Aktivitas Lain-lain</div>
                                            <div class="text-xs text-gray-500">Pengelolaan aktivitas dan pembayaran lain-lain</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="aktivitas-lainnya-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            <tr class="submodule-row" data-parent="aktivitas-lainnya">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Aktivitas Lain-lain</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[aktivitas-lainnya][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="aktivitas-lainnya">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pembayaran Aktivitas Lain-lain</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-aktivitas-lainnya][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Stock Amprahan --}}
                            <tr class="submodule-row" data-parent="aktivitas-lainnya">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Stock Amprahan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[stock-amprahan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[stock-amprahan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[stock-amprahan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[stock-amprahan][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                            </tr>

                            {{-- Pranota Stock Amprahan --}}
                            <tr class="submodule-row" data-parent="aktivitas-lainnya">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <span>Pranota Stock Amprahan</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pranota-stock-amprahan][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Pembayaran --}}
                            <tr class="module-row" data-module="pembayaran">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold">Pembayaran</div>
                                            <div class="text-xs text-gray-500">Modul pengelolaan pembayaran uang muka dan OB</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="create">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="update">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="delete">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="approve">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="print">
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="pembayaran-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            {{-- Pembayaran Sub-modules --}}
                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pembayaran DP OB</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][print]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pembayaran Uang Muka</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-uang-muka][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Realisasi Uang Muka</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[realisasi-uang-muka][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Pembayaran Pranota Uang Jalan Batam --}}
                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <svg class="w-4 h-4 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span class="text-green-600 font-bold">Pembayaran Pranota Uang Jalan Batam</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][view]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][create]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][update]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][delete]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.delete')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][approve]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.approve')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][print]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-uang-jalan-batam][export]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-uang-jalan-batam.export')) checked @endif></td>
                            </tr>

                            {{-- Pembayaran Pranota Rit --}}
                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <svg class="w-4 h-4 mr-2 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span class="text-purple-600 font-bold">Pembayaran Pranota Rit</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][view]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][create]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][update]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][delete]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.delete')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][approve]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.approve')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][print]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-rit][export]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-rit.export')) checked @endif></td>
                            </tr>
 
                            {{-- Pembayaran Pranota Lembur --}}
                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <svg class="w-4 h-4 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span class="text-indigo-600 font-bold">Pembayaran Pranota Lembur</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][view]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][create]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][update]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][delete]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.delete')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][approve]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.approve')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][print]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.print')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-lembur][export]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-lembur.export')) checked @endif></td>
                            </tr>

                            {{-- Pembayaran Pranota Stock --}}
                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span class="text-sm mr-2">└─</span>
                                        <svg class="w-4 h-4 mr-2 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span class="text-orange-600 font-bold">Pembayaran Pranota Stock</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-stock][view]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-stock.view')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-stock][create]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-stock.create')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-stock][update]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-stock.update')) checked @endif></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-stock][delete]" value="1" class="permission-checkbox" @if(old('permissions.pembayaran-pranota-stock.delete')) checked @endif></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pembayaran OB</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][delete]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][approve]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][print]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-ob][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                            {{-- Pembayaran Pranota OB Antar Gudang --}}
                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center text-teal-600 font-bold">
                                        <span>Pembayaran Pranota OB Antar Gudang</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-ob-antar-gudang][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-ob-antar-gudang][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-ob-antar-gudang][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-ob-antar-gudang][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-pranota-ob-antar-gudang][print]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            <tr class="submodule-row" data-parent="pembayaran">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <span>Pembayaran Biaya Kapal</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[pembayaran-biaya-kapal][view]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-biaya-kapal][create]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-biaya-kapal][update]" value="1" class="permission-checkbox"></td>
                                <td><input type="checkbox" name="permissions[pembayaran-biaya-kapal][delete]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                            </tr>

                            {{-- Chatbox --}}
                            <tr class="module-row" data-module="chatbox">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2" style="display: none;">▶</span>
                                        <div>
                                            <div class="font-semibold">Chatbox Management</div>
                                            <div class="text-xs text-gray-500">Kelola obrolan pengunjung dari landing page</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center py-3">
                                    <input type="checkbox" name="permissions[chatbox][view]" value="1" class="permission-checkbox">
                                </td>
                                <td class="text-center py-3">
                                    <input type="checkbox" name="permissions[chatbox][create]" value="1" class="permission-checkbox">
                                </td>
                                <td class="text-center py-3">
                                    <input type="checkbox" name="permissions[chatbox][update]" value="1" class="permission-checkbox">
                                </td>
                                <td class="text-center py-3">
                                    <input type="checkbox" name="permissions[chatbox][delete]" value="1" class="permission-checkbox">
                                </td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                                <td class="empty-cell"></td>
                            </tr>

                            {{-- Audit Log --}}
                            <tr class="module-row" data-module="audit-log">
                                <td class="module-header">
                                    <div class="flex items-center">
                                        <span class="expand-icon text-lg mr-2">▶</span>
                                        <div>
                                            <div class="font-semibold flex items-center">
                                                <svg class="w-4 h-4 mr-2 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                                Audit Log
                                            </div>
                                            <div class="text-xs text-gray-500">Pengelolaan log aktivitas sistem</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="audit-log-header-checkbox permission-checkbox" data-permission="view">
                                </td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="text-center text-gray-500 text-sm py-3">
                                    <input type="checkbox" class="audit-log-header-checkbox permission-checkbox" data-permission="export">
                                </td>
                            </tr>

                            <tr class="submodule-row" data-parent="audit-log">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <svg class="w-3 h-3 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        <span>Lihat Log Aktivitas</span>
                                    </div>
                                </td>
                                <td><input type="checkbox" name="permissions[audit-log][view]" value="1" class="permission-checkbox"></td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                            </tr>

                            <tr class="submodule-row" data-parent="audit-log">
                                <td class="submodule">
                                    <div class="flex items-center">
                                        <svg class="w-3 h-3 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                        <span>Export Log ke CSV</span>
                                    </div>
                                </td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td class="empty-cell text-center text-gray-400">-</td>
                                <td><input type="checkbox" name="permissions[audit-log][export]" value="1" class="permission-checkbox"></td>
                            </tr>

                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Copy Permission Feature --}}
            <div class="bg-indigo-50 border border-indigo-200 rounded-lg p-4 mb-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <svg class="w-5 h-5 text-indigo-600 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M8 3a1 1 0 011-1h2a1 1 0 110 2H9a1 1 0 01-1-1z"/>
                                <path d="M6 3a2 2 0 00-2 2v11a2 2 0 002 2h8a2 2 0 002-2V5a2 2 0 00-2-2 3 3 0 01-3 3H9a3 3 0 01-3-3z"/>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-medium text-indigo-800">Copy Permission dari User Lain</h4>
                            <p class="text-sm text-indigo-700 mt-1">
                                Pilih user yang sudah ada untuk menyalin semua izin aksesnya ke user baru ini.
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center space-x-2">
                        <select id="copy_user_select" class="text-sm border border-gray-300 rounded-md px-3 py-2 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="">-- Pilih User --</option>
                            @foreach($users as $existingUser)
                                <option value="{{ $existingUser->id }}">
                                    {{ $existingUser->username }}
                                </option>
                            @endforeach
                        </select>
                        <button type="button" id="copy_permissions_btn" class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                            Copy Permission
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end mt-4 gap-3">
            <a href="{{ route('master.user.index') }}" class="inline-flex items-center px-4 py-2 border rounded">Batal</a>
            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded">Simpan</button>
        </div>
    </form>
</div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // ---- Karyawan Tab Switcher ----
            window.switchKaryawanTab = function(tab) {
                const panelTetap       = document.getElementById('panel-tetap');
                const panelTidakTetap  = document.getElementById('panel-tidak-tetap');
                const btnTetap         = document.getElementById('tab-tetap');
                const btnTidakTetap    = document.getElementById('tab-tidak-tetap');
                const selTetap         = document.getElementById('karyawan_id');
                const selTidakTetap    = document.getElementById('karyawan_tidak_tetap_id');

                if (tab === 'tetap') {
                    panelTetap.style.display      = 'block';
                    panelTidakTetap.style.display  = 'none';
                    btnTetap.classList.add('bg-indigo-600','text-white');
                    btnTetap.classList.remove('bg-white','text-gray-600');
                    btnTidakTetap.classList.add('bg-white','text-gray-600');
                    btnTidakTetap.classList.remove('bg-indigo-600','text-white');
                    selTetap.disabled        = false;
                    selTidakTetap.disabled   = true;
                    selTidakTetap.value      = '';
                } else {
                    panelTetap.style.display      = 'none';
                    panelTidakTetap.style.display  = 'block';
                    btnTidakTetap.classList.add('bg-indigo-600','text-white');
                    btnTidakTetap.classList.remove('bg-white','text-gray-600');
                    btnTetap.classList.add('bg-white','text-gray-600');
                    btnTetap.classList.remove('bg-indigo-600','text-white');
                    selTidakTetap.disabled   = false;
                    selTetap.disabled        = true;
                    selTetap.value           = '';
                }
            };

            // Choices for karyawan tetap select
            const karyawanElement = document.getElementById('karyawan_id');
            if (karyawanElement) {
                new Choices(karyawanElement, {
                    searchEnabled: true,
                    shouldSort: false,
                    placeholder: true,
                    placeholderValue: 'Cari atau pilih karyawan tetap...'
                });
            }

            // Choices for karyawan tidak tetap select
            const karyawanTtElement = document.getElementById('karyawan_tidak_tetap_id');
            if (karyawanTtElement) {
                new Choices(karyawanTtElement, {
                    searchEnabled: true,
                    shouldSort: false,
                    placeholder: true,
                    placeholderValue: 'Cari atau pilih karyawan tidak tetap...'
                });
            }

            // Copy Permission Feature

            // Module Expand/Collapse Functionality
            // Add click event listeners to module rows
            document.querySelectorAll('.module-row').forEach(function(row) {
                row.addEventListener('click', function(e) {
                    // Don't trigger if clicking on a checkbox
                    if (e.target.type === 'checkbox') {
                        return;
                    }

                    const module = this.dataset.module;
                    const icon = this.querySelector('.expand-icon');
                    const isExpanded = icon.classList.contains('expanded');

                    if (isExpanded) {
                        // Collapse
                        collapseModule(module);
                    } else {
                        // Expand
                        expandModule(module);
                    }
                });
            });

            // Initially hide all sub-modules
            document.querySelectorAll('.submodule-row').forEach(function(row) {
                row.style.display = 'none';
            });

            // Expand Module Function
            function expandModule(moduleName) {
                const moduleRow = document.querySelector(`[data-module="${moduleName}"]`);
                const icon = moduleRow.querySelector('.expand-icon');
                const submodules = document.querySelectorAll(`[data-parent="${moduleName}"]`);

                // Update icon
                icon.classList.add('expanded');
                icon.textContent = '▼';

                // Show sub-modules
                submodules.forEach(function(submodule) {
                    submodule.style.display = 'table-row';
                    submodule.classList.add('visible');
                });

                // Update row styling
                moduleRow.classList.add('expanded');
            }

            // Collapse Module Function
            function collapseModule(moduleName) {
                const moduleRow = document.querySelector(`[data-module="${moduleName}"]`);
                const icon = moduleRow.querySelector('.expand-icon');
                const submodules = document.querySelectorAll(`[data-parent="${moduleName}"]`);

                // Update icon
                icon.classList.remove('expanded');
                icon.textContent = '▶';

                // Hide sub-modules
                submodules.forEach(function(submodule) {
                    submodule.style.display = 'none';
                    submodule.classList.remove('visible');
                });

                // Update row styling
                moduleRow.classList.remove('expanded');
            }

            // Copy Permission Feature
            document.getElementById('copy_permissions_btn').addEventListener('click', function(){
                const select = document.getElementById('copy_user_select');
                const userId = select.value;

                if (!userId) {
                    showToast('⚠️ Pilih user terlebih dahulu', 'warning');
                    return;
                }

                // Show loading state
                this.disabled = true;
                this.innerHTML = '⏳ Loading...';

                // Fetch user permissions via AJAX
                fetch(`/master/user/${userId}/permissions-for-copy`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const permissions = data.permissions;
                            const userName = data.user.username;

                            // Uncheck all permissions first
                            document.querySelectorAll('.permission-checkbox').forEach(cb => cb.checked = false);

                            // Apply permissions from the copied user
                            Object.keys(permissions).forEach(module => {
                                if (permissions[module] && typeof permissions[module] === 'object') {
                                    Object.keys(permissions[module]).forEach(action => {
                                        const checkbox = document.querySelector(`input[name="permissions[${module}][${action}]"]`);
                                        if (checkbox) {
                                            checkbox.checked = true;
                                        }
                                    });
                                }
                            });

                            showToast(`✅ Berhasil menyalin permission dari ${userName}`, 'success');
                        } else {
                            showToast('❌ Gagal mengambil data permission', 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('❌ Terjadi kesalahan saat mengambil data', 'error');
                    })
                    .finally(() => {
                        // Reset button state
                        this.disabled = false;
                        this.innerHTML = 'Copy Permission';
                    });
            });

            // Enable/disable copy button based on selection
            document.getElementById('copy_user_select').addEventListener('change', function(){
                const btn = document.getElementById('copy_permissions_btn');
                btn.disabled = !this.value;
            });

            // Initialize copy button state
            document.getElementById('copy_permissions_btn').disabled = true;

            // Toast notification function
            function showToast(message, type = 'info') {
                const colors = {
                    success: 'bg-green-500',
                    error: 'bg-red-500',
                    warning: 'bg-yellow-500',
                    info: 'bg-blue-500'
                };

                const toast = document.createElement('div');
                toast.className = `fixed top-4 right-4 ${colors[type]} text-white px-4 py-2 rounded-lg shadow-lg z-50 transition-all duration-300`;
                toast.textContent = message;
                document.body.appendChild(toast);

                // Auto remove after 3 seconds
                setTimeout(() => {
                    toast.remove();
                }, 3000);
            }

            // Initialize with dashboard view permission checked by default
            document.querySelector('input[name="permissions[dashboard][view]"]').checked = true;

            // Master Karyawan Permission Logic
            // When any karyawan permission is checked, also check the main permission
            function updateKaryawanMainPermission() {
                const mainCheckbox = document.getElementById('master-karyawan-main-checkbox');
                const karyawanCheckboxes = document.querySelectorAll('.karyawan-permission');

                if (!mainCheckbox) {
                    console.warn('Master karyawan main checkbox not found');
                    return;
                }

                // Check if any karyawan permission is checked
                const anyChecked = Array.from(karyawanCheckboxes).some(cb => cb.checked);

                // Set main permission accordingly
                mainCheckbox.checked = anyChecked;

                // Update hidden input value
                const hiddenInput = document.getElementById('master-karyawan-main');
                if (hiddenInput) {
                    hiddenInput.value = anyChecked ? '0' : '0'; // Hidden input is always 0, checkbox handles the value
                }

                console.log('Karyawan main permission updated:', anyChecked);
            }

            // Add event listeners to karyawan permission checkboxes
            document.querySelectorAll('.karyawan-permission').forEach(function(checkbox) {
                checkbox.addEventListener('change', function() {
                    updateKaryawanMainPermission();

                    const karyawanCheckboxes = document.querySelectorAll('.karyawan-permission');
                    const anyChecked = Array.from(karyawanCheckboxes).some(cb => cb.checked);

                    if (anyChecked) {
                        showToast('✅ Permission menu Master Karyawan telah diaktifkan', 'success');
                    } else {
                        showToast('⚠️ Permission menu Master Karyawan telah dinonaktifkan', 'warning');
                    }
                });
            });

            // Initialize main permission on page load
            updateKaryawanMainPermission();

            // Initialize check all user permissions
            initializeCheckAllUser();
            initializeCheckAllDataKaryawan();
            initializeCheckAllAktivitasLainnya();

            // Initialize check all operational permissions
            initializeCheckAllOperational();

            // Initialize check all aktivitas supir permissions
            initializeCheckAllAktivitasSupir();

            // Initialize check all uang jalan supir permissions
            initializeCheckAllUangJalanSupir();

            // Initialize check all master permissions
            initializeCheckAllMaster();

            // Initialize check all pembayaran permissions
            initializeCheckAllPembayaran();

            // Initialize check all audit log permissions
            initializeCheckAllAuditLog();

            // Check All Permissions Button
            document.getElementById('check_all_permissions').addEventListener('click', function() {
                const checkboxes = document.querySelectorAll('.permission-checkbox');
                const isAllChecked = Array.from(checkboxes).every(cb => cb.checked);

                if (isAllChecked) {
                    // If all are checked, uncheck them
                    checkboxes.forEach(cb => cb.checked = false);
                    this.innerHTML = '✅ Centang Semua';
                    this.classList.remove('bg-red-600', 'hover:bg-red-700');
                    this.classList.add('bg-blue-600', 'hover:bg-blue-700');
                    showToast('❌ Semua izin telah dihapus', 'warning');
                } else {
                    // If not all checked, check them all
                    checkboxes.forEach(cb => cb.checked = true);
                    this.innerHTML = '❌ Hapus Semua';
                    this.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                    this.classList.add('bg-red-600', 'hover:bg-red-700');
                    showToast('✅ Semua izin telah dicentang', 'success');
                }
            });

            function initializeCheckAllUser() {
                // Handle header checkbox changes
                document.querySelectorAll('.user-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in user sub-modules
                        const userCheckboxes = document.querySelectorAll(`[data-parent="user"] input[name*="[${permission}]"]`);
                        userCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} User telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} User telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="user"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateUserHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateUserHeaderCheckboxes();
            }

            function updateUserHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.user-header-checkbox[data-permission="${permission}"]`);
                    const userCheckboxes = document.querySelectorAll(`[data-parent="user"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && userCheckboxes.length > 0) {
                        const allChecked = Array.from(userCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(userCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            // Initialize checkbox handling for Operational
            function initializeCheckAllOperational() {
                // Handle header checkbox changes
                document.querySelectorAll('.operational-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in operational sub-modules
                        const operationalCheckboxes = document.querySelectorAll(`[data-parent="operational"] input[name*="[${permission}]"]`);
                        operationalCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Operational telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Operational telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="operational"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateOperationalHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateOperationalHeaderCheckboxes();
            }

            function updateOperationalHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.operational-header-checkbox[data-permission="${permission}"]`);
                    const operationalCheckboxes = document.querySelectorAll(`[data-parent="operational"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && operationalCheckboxes.length > 0) {
                        const allChecked = Array.from(operationalCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(operationalCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            // Initialize checkbox handling for Data Karyawan
            function initializeCheckAllDataKaryawan() {
                // Handle header checkbox changes
                document.querySelectorAll('.data-karyawan-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in data karyawan sub-modules
                        const dataKaryawanCheckboxes = document.querySelectorAll(`[data-parent="data-karyawan"] input[name*="[${permission}]"]`);
                        dataKaryawanCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`Semua izin ${permission} Data Uang Makan & Cuti telah dicentang`, 'success');
                        } else {
                            showToast(`Semua izin ${permission} Data Uang Makan & Cuti telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="data-karyawan"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateDataKaryawanHeaderCheckboxes();
                    });
                });

                // Initial check of header checkboxes
                updateDataKaryawanHeaderCheckboxes();
            }

            function updateDataKaryawanHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.data-karyawan-header-checkbox[data-permission="${permission}"]`);
                    const dataKaryawanCheckboxes = document.querySelectorAll(`[data-parent="data-karyawan"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && dataKaryawanCheckboxes.length > 0) {
                        const allChecked = Array.from(dataKaryawanCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(dataKaryawanCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            // Initialize checkbox handling for Aktivitas Lain-lain
            function initializeCheckAllAktivitasLainnya() {
                // Handle header checkbox changes
                document.querySelectorAll('.aktivitas-lainnya-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in aktivitas-lainnya sub-modules
                        const aktivitasCheckboxes = document.querySelectorAll(`[data-parent="aktivitas-lainnya"] input[name*="[${permission}]"]`);
                        aktivitasCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Aktivitas Lain-lain telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Aktivitas Lain-lain telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="aktivitas-lainnya"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateAktivitasLainnyaHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateAktivitasLainnyaHeaderCheckboxes();
            }

            function updateAktivitasLainnyaHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.aktivitas-lainnya-header-checkbox[data-permission="${permission}"]`);
                    const aktivitasCheckboxes = document.querySelectorAll(`[data-parent="aktivitas-lainnya"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && aktivitasCheckboxes.length > 0) {
                        const allChecked = Array.from(aktivitasCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(aktivitasCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            function initializeCheckAllAktivitasSupir() {
                // Handle header checkbox changes
                document.querySelectorAll('.aktivitas-supir-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in aktivitas supir sub-modules
                        const aktivitasSupirCheckboxes = document.querySelectorAll(`[data-parent="aktivitas-supir"] input[name*="[${permission}]"]`);
                        aktivitasSupirCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Aktivitas Supir telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Aktivitas Supir telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="aktivitas-supir"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateAktivitasSupirHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateAktivitasSupirHeaderCheckboxes();
            }

            function updateAktivitasSupirHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.aktivitas-supir-header-checkbox[data-permission="${permission}"]`);
                    const aktivitasSupirCheckboxes = document.querySelectorAll(`[data-parent="aktivitas-supir"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && aktivitasSupirCheckboxes.length > 0) {
                        const allChecked = Array.from(aktivitasSupirCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(aktivitasSupirCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            function initializeCheckAllUangJalanSupir() {
                // Handle header checkbox changes
                document.querySelectorAll('.uang-jalan-supir-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in uang jalan supir sub-modules
                        const uangJalanSupirCheckboxes = document.querySelectorAll(`[data-parent="uang-jalan-supir"] input[name*="[${permission}]"]`);
                        uangJalanSupirCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Uang Jalan Supir telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Uang Jalan Supir telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="uang-jalan-supir"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateUangJalanSupirHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateUangJalanSupirHeaderCheckboxes();
            }

            function updateUangJalanSupirHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.uang-jalan-supir-header-checkbox[data-permission="${permission}"]`);
                    const uangJalanSupirCheckboxes = document.querySelectorAll(`[data-parent="uang-jalan-supir"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && uangJalanSupirCheckboxes.length > 0) {
                        const allChecked = Array.from(uangJalanSupirCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(uangJalanSupirCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            function initializeCheckAllMaster() {
                // Handle header checkbox changes
                document.querySelectorAll('.master-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in master sub-modules
                        const masterCheckboxes = document.querySelectorAll(`[data-parent="master"] input[name*="[${permission}]"]`);
                        masterCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`Semua izin ${permission} Master Data telah dicentang`, 'success');
                        } else {
                            showToast(`Semua izin ${permission} Master Data telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="master"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateMasterHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateMasterHeaderCheckboxes();
            }

            function updateMasterHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.master-header-checkbox[data-permission="${permission}"]`);
                    const masterCheckboxes = document.querySelectorAll(`[data-parent="master"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && masterCheckboxes.length > 0) {
                        const allChecked = Array.from(masterCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(masterCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            function initializeCheckAllAuditLog() {
                // Handle header checkbox changes
                document.querySelectorAll('.audit-log-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in audit log sub-modules
                        const auditLogCheckboxes = document.querySelectorAll(`[data-parent="audit-log"] input[name*="[${permission}]"]`);
                        auditLogCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Audit Log telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Audit Log telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="audit-log"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateAuditLogHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateAuditLogHeaderCheckboxes();
            }

            function updateAuditLogHeaderCheckboxes() {
                const permissions = ['view', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.audit-log-header-checkbox[data-permission="${permission}"]`);
                    const auditLogCheckboxes = document.querySelectorAll(`[data-parent="audit-log"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && auditLogCheckboxes.length > 0) {
                        const allChecked = Array.from(auditLogCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(auditLogCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }

            // Initialize checkbox handling for Pembayaran
            function initializeCheckAllPembayaran() {
                // Handle header checkbox changes
                document.querySelectorAll('.pembayaran-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in pembayaran sub-modules
                        const pembayaranCheckboxes = document.querySelectorAll(`[data-parent="pembayaran"] input[name*="[${permission}]"]`);
                        pembayaranCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Pembayaran telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Pembayaran telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="pembayaran"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updatePembayaranHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updatePembayaranHeaderCheckboxes();
            }

            function updatePembayaranHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete', 'approve', 'print', 'export'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.pembayaran-header-checkbox[data-permission="${permission}"]`);
                    const pembayaranCheckboxes = document.querySelectorAll(`[data-parent="pembayaran"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && pembayaranCheckboxes.length > 0) {
                        const allChecked = Array.from(pembayaranCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(pembayaranCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }
            // Initialize Master Tarif checkbox handling
            initializeCheckAllMasterTarif();

            function initializeCheckAllMasterTarif() {
                // Handle header checkbox changes
                document.querySelectorAll('.master-tarif-header-checkbox').forEach(function(headerCheckbox) {
                    headerCheckbox.addEventListener('change', function() {
                        const permission = this.dataset.permission;
                        const isChecked = this.checked;

                        // Update all checkboxes for this permission in master tarif sub-modules
                        const masterTarifCheckboxes = document.querySelectorAll(`[data-parent="master-tarif"] input[name*="[${permission}]"]`);
                        masterTarifCheckboxes.forEach(function(checkbox) {
                            checkbox.checked = isChecked;
                        });

                        // Show toast notification
                        if (isChecked) {
                            showToast(`✅ Semua izin ${permission} Master Tarif telah dicentang`, 'success');
                        } else {
                            showToast(`❌ Semua izin ${permission} Master Tarif telah dihapus`, 'warning');
                        }
                    });
                });

                // Handle sub-module checkbox changes to update header checkboxes
                document.querySelectorAll('[data-parent="master-tarif"] .permission-checkbox').forEach(function(subCheckbox) {
                    subCheckbox.addEventListener('change', function() {
                        updateMasterTarifHeaderCheckboxes();
                    });
                });

                // Initialize header checkboxes state
                updateMasterTarifHeaderCheckboxes();
            }

            function updateMasterTarifHeaderCheckboxes() {
                const permissions = ['view', 'create', 'update', 'delete'];

                permissions.forEach(function(permission) {
                    const headerCheckbox = document.querySelector(`.master-tarif-header-checkbox[data-permission="${permission}"]`);
                    const masterTarifCheckboxes = document.querySelectorAll(`[data-parent="master-tarif"] input[name*="[${permission}]"]`);

                    if (headerCheckbox && masterTarifCheckboxes.length > 0) {
                        const allChecked = Array.from(masterTarifCheckboxes).every(cb => cb.checked);
                        const someChecked = Array.from(masterTarifCheckboxes).some(cb => cb.checked);

                        headerCheckbox.checked = allChecked;
                        headerCheckbox.indeterminate = someChecked && !allChecked;
                    }
                });
            }
        });
    </script>
@endpush
