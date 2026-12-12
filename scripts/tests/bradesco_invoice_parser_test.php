<?php
declare(strict_types=1);
it('parser experimental reconhece candidatos com data completa e valor decimal', function (): void {
    $parser = new App\Services\Finance\BradescoInvoiceParser();
    $result = $parser->parse("01/12/2026 MERCADO 1.234,56\n02/12/2026 ESTORNO -20,00\n31/02/2026 INVALIDO 10,00\n03/12 LOJA 15,00");
    assertSame(2,count($result['rows']));
    assertSame('1234.56',$result['rows'][0]['amount']);
    assertSame('-20.00',$result['rows'][1]['amount']);
    assertSame(2,$result['unrecognized']);
});
