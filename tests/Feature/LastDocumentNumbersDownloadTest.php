<?php

namespace Tests\Feature;

use App\Http\Controllers\LastDocumentNumbersDownloadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LastDocumentNumbersDownloadTest extends TestCase
{
    public function test_kiky_receives_private_excel_download(): void
    {
        $path = null;
        Artisan::shouldReceive('call')->once()->with('nomor:export-terakhir', \Mockery::on(function ($args) use (&$path) {
            $path = $args['--output'];
            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            file_put_contents($path, 'test-export');
            return true;
        }))->andReturn(0);
        $request = Request::create('/dashboard/nomor-terakhir/excel');
        $request->setUserResolver(fn () => (object) ['username' => 'kiky', 'name' => 'IRHAM FARIDZ RIZKY']);
        try {
            $response = (new LastDocumentNumbersDownloadController)($request);
            $this->assertSame($path, $response->getFile()->getPathname());
            $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        } finally {
            if ($path && is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_other_users_cannot_generate_download(): void
    {
        Artisan::shouldReceive('call')->never();
        $request = Request::create('/dashboard/nomor-terakhir/excel');
        $request->setUserResolver(fn () => (object) ['username' => 'admin', 'name' => 'kiky']);
        try {
            (new LastDocumentNumbersDownloadController)($request);
            $this->fail('Expected forbidden');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }
}
