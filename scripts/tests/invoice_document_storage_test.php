<?php
declare(strict_types=1);

use App\Services\Finance\InvoiceDocumentStorage;
use App\Storage\LocalDisk;

it('armazenamento de fatura restringe caminhos ao tenant', function (): void {
    $dir = tempDir();
    $disk = new LocalDisk($dir);
    $source = $dir . '/source.pdf';
    file_put_contents($source, '%PDF-1.4');
    $path = 'tenants/1/invoice-pdfs/2026/12/12345678-1234-1234-1234-123456789abc.pdf';
    $disk->put($path, $source);
    $service = new InvoiceDocumentStorage($disk);
    assertSame($disk->absolutePath($path), $service->localPath(1, $path));
    assertSame(null, $service->localPath(2, $path));
    assertSame(null, $service->download(2, $path));
    assertSame(null, $service->localPath(1, 'tenants/1/invoice-pdfs/../source.pdf'));
    assertFalse($service->store(0, null)->isOk());
    $service->discard(2, $path);
    assertTrue($disk->exists($path));
    assertFalse($service->download(1, $path)->inline);
    $service->discard(1, $path);
    assertFalse($disk->exists($path));
});
