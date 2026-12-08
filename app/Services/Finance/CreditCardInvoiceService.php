<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Repositories\CreditCardInvoiceRepository;
use App\Services\ServiceResult;
final class CreditCardInvoiceService
{
 private CreditCardInvoiceRepository $repo;private Database $db;private int $tenant;private ?int $userId;
 public function __construct(?CreditCardInvoiceRepository $repo=null,?int $tenant=null,?int $userId=null){$this->repo=$repo??new CreditCardInvoiceRepository();$this->db=$this->repo->database();$this->tenant=$tenant??0;$this->userId=$userId;}
 public function data():array
 {
  if($this->tenant<1)return ['invoices'=>[],'accounts'=>[]];
  foreach($this->repo->cardPurchases($this->tenant) as $purchase){$cycle=CreditCardCycle::forDate((string)$purchase['occurred_on'],(int)$purchase['closing_day'],(int)$purchase['due_day']);$this->repo->ensureInvoice($this->tenant,(int)$purchase['credit_card_id'],$cycle);}
  $invoices=$this->repo->listInvoices($this->tenant);$invoices=array_values(array_filter($invoices,fn(array $invoice):bool=>$this->compareDecimal((string)$invoice['total_amount'],'0')>0||$this->compareDecimal((string)$invoice['paid_amount'],'0')>0));foreach($invoices as &$invoice)$invoice['payments']=$this->repo->payments($this->tenant,(string)$invoice['uuid']);unset($invoice);
  return ['invoices'=>$invoices,'accounts'=>$this->repo->accounts($this->tenant)];
 }
 public function close(string $uuid):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  try{return $this->db->transaction(function()use($uuid):ServiceResult{$invoice=$this->repo->invoiceForUpdate($this->tenant,$uuid);if(!$invoice)return ServiceResult::fail('not_found','Fatura não encontrada.');if($invoice['status']!=='open')return ServiceResult::fail('invalid_status','Somente faturas abertas podem ser fechadas.');if((string)$invoice['closing_on']>date('Y-m-d'))return ServiceResult::fail('not_closed_yet','O período da fatura ainda não chegou ao fechamento.');if($this->compareDecimal((string)$invoice['total_amount'],'0')<=0)return ServiceResult::fail('empty_invoice','Não é possível fechar uma fatura sem compras.');$this->repo->close($this->tenant,$uuid);return ServiceResult::ok();});}catch(\Throwable $e){return ServiceResult::fail('database_error','Não foi possível fechar a fatura.');}
 }
 public function pay(string $uuid,array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $amount=trim((string)($input['amount']??''));$date=trim((string)($input['paid_on']??''));$accountUuid=trim((string)($input['account_uuid']??''));
  if(preg_match('/^(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,4})?$/',$amount)!==1||$this->compareDecimal($amount,'0')<=0)return ServiceResult::fail('invalid_amount','Informe um valor positivo com até quatro casas decimais.');
  $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$d||$d->format('Y-m-d')!==$date)return ServiceResult::fail('invalid_date','Informe uma data de pagamento válida.');
  $account=$this->repo->account($this->tenant,$accountUuid);if(!$account)return ServiceResult::fail('account_required','Selecione uma conta ativa.');if(($account['currency']??'BRL')!=='BRL')return ServiceResult::fail('currency_mismatch','O pagamento desta fatura exige uma conta em BRL.');
  try{return $this->db->transaction(function()use($uuid,$amount,$date,$account,$input):ServiceResult{
   $invoice=$this->repo->invoiceForUpdate($this->tenant,$uuid);if(!$invoice)return ServiceResult::fail('not_found','Fatura não encontrada.');
   if($invoice['status']==='open')return ServiceResult::fail('invoice_open','Feche a fatura antes de registrar o pagamento.');
   if($invoice['status']==='paid')return ServiceResult::fail('invoice_paid','Esta fatura já está totalmente paga.');
   $outstanding=(string)$invoice['outstanding_amount'];
   if($this->compareDecimal($amount,$outstanding)>0)return ServiceResult::fail('overpayment','O pagamento não pode ser maior que o saldo da fatura.');
   $this->repo->addPayment($this->tenant,(int)$invoice['id'],(int)$account['id'],$amount,$date,trim((string)($input['notes']??''))?:null,$this->userId);
   $this->repo->markPaidIfSettled($this->tenant,(int)$invoice['id']);
   return ServiceResult::ok();
  });}catch(\Throwable $e){return ServiceResult::fail('database_error','Não foi possível registrar o pagamento.');}
 }
 private function compareDecimal(string $a,string $b):int
 {
  $parts=static function(string $value):array{$value=str_replace(',','.',$value);[$integer,$fraction]=array_pad(explode('.',$value,2),2,'');$integer=ltrim($integer,'0');$integer=$integer===''?'0':$integer;return [$integer,str_pad(substr($fraction,0,4),4,'0')];};
  [$ai,$af]=$parts($a);[$bi,$bf]=$parts($b);if(strlen($ai)!==strlen($bi))return strlen($ai)<=>strlen($bi);$cmp=strcmp($ai,$bi);return $cmp!==0?($cmp<=>0):(strcmp($af,$bf)<=>0);
 }
}
