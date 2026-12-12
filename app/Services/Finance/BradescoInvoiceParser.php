<?php
declare(strict_types=1);
namespace App\Services\Finance;
final class BradescoInvoiceParser implements InvoiceParser
{
 public function parse(string $text): array
 {
  $rows=[];$unrecognized=0;
  foreach(preg_split('/\R/u',$text) ?: [] as $line){
   if(!preg_match('~^\s*(\d{2})/(\d{2})/(\d{4})\s+(.+?)\s+(-?(?:\d{1,3}(?:\.\d{3})+|\d+),\d{2})\s*$~uD',$line,$m)||!checkdate((int)$m[2],(int)$m[1],(int)$m[3])){
    if(preg_match('~^\s*\d{2}/\d{2}~',$line))$unrecognized++;continue;
   }
   $rows[]=['date'=>$m[3].'-'.$m[2].'-'.$m[1],'description'=>trim($m[4]),'amount'=>str_replace(',','.',str_replace('.','',$m[5]))];
   if(count($rows)>5000)throw new \RuntimeException('Limite de linhas excedido.');
  }
  return ['rows'=>$rows,'unrecognized'=>$unrecognized];
 }
}
