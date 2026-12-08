<?php
declare(strict_types=1);
it('interpreta CSV brasileiro com sinal, decimal e identificador externo',function():void{
 $csv="Data;Descrição;Valor;FITID\n05/12/2026;Mercado;-123,45;FIT-001\n06/12/2026;Salário;2.500,00;FIT-002\n07/12/2026;Compra;0,00;FIT-003";
 $parsed=(new App\Services\Finance\BankStatementParser())->parse($csv,'csv');
 assertSame(null,$parsed['error']);assertSame(3,count($parsed['rows']));
 assertSame('expense',$parsed['rows'][0]['transaction_type']);assertSame('123.45',$parsed['rows'][0]['amount']);assertSame('FIT-001',$parsed['rows'][0]['external_id']);
 assertSame('income',$parsed['rows'][1]['transaction_type']);assertSame('2500.00',$parsed['rows'][1]['amount']);
 assertSame('invalid',$parsed['rows'][2]['status']);
});
it('não importa transferência OFX como receita ou despesa automaticamente',function():void{
 $ofx="<OFX><BANKTRANLIST><STMTTRN><TRNTYPE>XFER\n<DTPOSTED>20261205120000\n<TRNAMT>-100.00\n<FITID>XFER-1\n<NAME>TRANSFERENCIA ENTRE CONTAS\n</STMTTRN></BANKTRANLIST></OFX>";
 $parsed=(new App\Services\Finance\BankStatementParser())->parse($ofx,'ofx');
 assertSame('invalid',$parsed['rows'][0]['status']);
 assertContains('Transferência', (string)$parsed['rows'][0]['error_message']);
});
it('interpreta OFX SGML e extrai FITID como identificador confiável',function():void{
 $ofx="<OFX><BANKTRANLIST><STMTTRN><TRNTYPE>DEBIT\n<DTPOSTED>20261205120000[-3:BRT]\n<TRNAMT>-45.67\n<FITID>OFX-123\n<NAME>SUPERMERCADO CENTRAL\n</STMTTRN></BANKTRANLIST></OFX>";
 $parsed=(new App\Services\Finance\BankStatementParser())->parse($ofx,'ofx');
 assertSame(null,$parsed['error']);assertSame(1,count($parsed['rows']));
 assertSame('2026-12-05',$parsed['rows'][0]['occurred_on']);assertSame('expense',$parsed['rows'][0]['transaction_type']);assertSame('45.67',$parsed['rows'][0]['amount']);assertSame('OFX-123',$parsed['rows'][0]['external_id']);
});

it('identifica transferências declaradas explicitamente no CSV',function():void{
 $csv="Data;Descrição;Valor;Tipo\n05/12/2026;Transferência entre contas;-100,00;Transferência";
 $parsed=(new App\Services\Finance\BankStatementParser())->parse($csv,'csv');
 assertSame('invalid',$parsed['rows'][0]['status']);
 assertContains('Transferência',(string)$parsed['rows'][0]['error_message']);
});
