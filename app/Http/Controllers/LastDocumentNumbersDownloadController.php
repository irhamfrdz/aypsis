<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class LastDocumentNumbersDownloadController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_unless(strtolower((string) $request->user()?->username) === 'kiky', 403);
        set_time_limit(300);
        $path = storage_path('app/exports/browser-nomor-terakhir-'.bin2hex(random_bytes(16)).'.xlsx');
        try {
            $exit = Artisan::call('nomor:export-terakhir', ['--output' => $path]);
            if ($exit !== 0 || ! is_file($path)) {
                throw new \RuntimeException('Gagal membuat Excel nomor terakhir.');
            }
            return response()->download($path, 'nomor-terakhir-'.now()->format('Ymd-His').'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $e;
        }
    }
}
