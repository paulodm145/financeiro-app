<?php
declare(strict_types=1);

use App\Services\Pdf\PdfTextExtractor;

it('extrator PDF rejeita arquivo inexistente ou inválido', function (): void {
    $dir = tempDir();
    $extractor = new PdfTextExtractor();
    assertThrowsClass(InvalidArgumentException::class, fn () => $extractor->extract($dir . '/missing.pdf'));
    $path = $dir . '/invalid.pdf';
    file_put_contents($path, 'not a pdf');
    assertThrowsClass(InvalidArgumentException::class, fn () => $extractor->extract($path));
    $handle = fopen($path, 'wb');
    fwrite($handle, '%PDF-');
    ftruncate($handle, 10485761);
    fclose($handle);
    assertThrowsClass(InvalidArgumentException::class, fn () => $extractor->extract($path));
});

it('extrator PDF lê documento sintético preservando texto', function (): void {
    $dir = tempDir();
    $path = $dir . '/fatura ficticia.pdf';
    $stream = 'BT /F1 12 Tf 50 700 Td (COMPRA TESTE 123,45) Tj ET';
    $objects = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream",
    ];
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $i => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($i + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    foreach ($offsets as $offset) {
        $pdf .= sprintf("%010d 00000 n \n", $offset);
    }
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    file_put_contents($path, $pdf);
    assertContains('COMPRA TESTE 123,45', (new PdfTextExtractor())->extract($path));
});
