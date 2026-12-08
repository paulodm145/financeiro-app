<?php
declare(strict_types=1);
it('calcula ciclo e vencimento de cartão respeitando fechamento e fim de mês',function():void{
 $cycle=App\Services\Finance\CreditCardCycle::forDate('2026-06-25',25,5);
 assertSame('2026-05-26',$cycle['period_start']);assertSame('2026-06-25',$cycle['period_end']);assertSame('2026-07-05',$cycle['due_on']);
 $after=App\Services\Finance\CreditCardCycle::forDate('2026-06-26',25,5);
 assertSame('2026-06-26',$after['period_start']);assertSame('2026-07-25',$after['period_end']);assertSame('2026-08-05',$after['due_on']);
 $monthEnd=App\Services\Finance\CreditCardCycle::forDate('2026-02-28',31,5);
 assertSame('2026-02-01',$monthEnd['period_start']);assertSame('2026-02-28',$monthEnd['period_end']);assertSame('2026-03-05',$monthEnd['due_on']);
});
