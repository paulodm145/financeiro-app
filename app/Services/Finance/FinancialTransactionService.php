<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Repositories\FinancialTransactionRepository;
use App\Repositories\CreditCardInvoiceRepository;
use App\Services\ServiceResult;
final class FinancialTransactionService
{
 private FinancialTransactionRepository $repo;private CreditCardInvoiceRepository $invoiceRepo;private Database $db;private int $tenant;private ?int $userId;
 public function __construct(?FinancialTransactionRepository $repo=null,?int $tenant=null,?int $userId=null){$this->repo=$repo??new FinancialTransactionRepository();$this->db=$this->repo->database();$this->invoiceRepo=new CreditCardInvoiceRepository($this->db);$this->tenant=$tenant??0;$this->userId=$userId;}
 public function data(array $filters=[]):array{return ['options'=>$this->repo->formOptions($this->tenant),'transactions'=>$this->repo->list($this->tenant,$filters),'balances'=>$this->repo->summary($this->tenant)];}
 public function create(array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $type=(string)($input['transaction_type']??'');$status=(string)($input['status']??'posted');
  if(!in_array($type,['income','expense','transfer'],true)||!in_array($status,['pending','posted'],true))return ServiceResult::fail('invalid_type','Tipo ou situação inválida.');
  $description=trim((string)($input['description']??''));$amount=trim((string)($input['amount']??''));
  if($description===''||mb_strlen($description)>180)return ServiceResult::fail('invalid_description','Informe uma descrição de até 180 caracteres.');
  if(preg_match('/^(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,4})?$/',$amount)!==1||(float)$amount<=0)return ServiceResult::fail('invalid_amount','Informe um valor positivo com até quatro casas decimais.');
  $occurred=trim((string)($input['occurred_on']??''));$due=trim((string)($input['due_on']??''));$paid=trim((string)($input['paid_on']??''));
  foreach(['data do lançamento'=>$occurred,'data de vencimento'=>$due,'data de pagamento'=>$paid] as $label=>$date){if($date!==''&&!$this->validDate($date))return ServiceResult::fail('invalid_date','Informe uma '.$label.' válida.');}
  if($status==='pending'&&$paid!=='')return ServiceResult::fail('invalid_status','Lançamentos pendentes não podem ter data de pagamento.');
  if($occurred==='')return ServiceResult::fail('invalid_date','Informe a data do lançamento e confira a data de pagamento.');
  $categoryUuid=trim((string)($input['category_uuid']??''));$accountUuid=trim((string)($input['account_uuid']??''));$destinationUuid=trim((string)($input['destination_account_uuid']??''));$cardUuid=trim((string)($input['credit_card_uuid']??''));
  $category=null;$account=null;$destination=null;$card=null;
  if($type!=='transfer'){
   $category=$this->repo->category($this->tenant,$categoryUuid);if(!$category)return ServiceResult::fail('category_required','Selecione uma categoria ativa.');
   if($type==='income'&&!in_array($category['category_type'],['income','both'],true))return ServiceResult::fail('category_type','A categoria selecionada não aceita receitas.');
   if($type==='expense'&&!in_array($category['category_type'],['expense','both'],true))return ServiceResult::fail('category_type','A categoria selecionada não aceita despesas.');
  }
  if($type==='income'||($type==='expense'&&$cardUuid==='')){$account=$this->repo->account($this->tenant,$accountUuid);if(!$account)return ServiceResult::fail('account_required','Selecione uma conta ativa.');}
  $cycle=null;
  if($type==='expense'&&$cardUuid!==''){$card=$this->repo->card($this->tenant,$cardUuid);if(!$card)return ServiceResult::fail('card_required','Selecione um cartão ativo.');if($status==='posted'){$cycle=CreditCardCycle::forDate($occurred,(int)$card['closing_day'],(int)$card['due_day']);$invoiceStatus=$this->invoiceRepo->invoiceStatus($this->tenant,(int)$card['id'],$cycle);if($invoiceStatus!==null&&$invoiceStatus!=='open')return ServiceResult::fail('invoice_closed','O ciclo da compra pertence a uma fatura já fechada.');}}
  if($type==='transfer'){
   $account=$this->repo->account($this->tenant,$accountUuid);$destination=$this->repo->account($this->tenant,$destinationUuid);
   if(!$account||!$destination)return ServiceResult::fail('account_required','Selecione as duas contas da transferência.');
   if((int)$account['id']===(int)$destination['id'])return ServiceResult::fail('same_account','A conta de origem e destino devem ser diferentes.');
   if($account['currency']!==$destination['currency'])return ServiceResult::fail('currency_mismatch','Transferências entre moedas diferentes ainda não são suportadas.');
  }
  try{
   $this->db->transaction(function()use($type,$status,$description,$amount,$occurred,$due,$paid,$category,$account,$destination,$card,$cycle,$input):void{
    if($card!==null&&$cycle!==null){$this->invoiceRepo->ensureInvoice($this->tenant,(int)$card['id'],$cycle);if($this->invoiceRepo->invoiceStatusForUpdate($this->tenant,(int)$card['id'],$cycle)!=='open')throw new \DomainException('O ciclo da compra pertence a uma fatura já fechada.');}
    $this->repo->create($this->tenant,['type'=>$type,'status'=>$status,'description'=>$description,'amount'=>$amount,'occurred_on'=>$occurred,'due_on'=>$due?:null,'paid_on'=>$paid?:($status==='posted'&&!$card?$occurred:null),'category_id'=>$category?(int)$category['id']:null,'account_id'=>$account?(int)$account['id']:null,'destination_account_id'=>$destination?(int)$destination['id']:null,'credit_card_id'=>$card?(int)$card['id']:null,'notes'=>trim((string)($input['notes']??'')),'created_by'=>$this->userId]);
   });
   return ServiceResult::ok();
  }catch(\DomainException $e){return ServiceResult::fail('invoice_closed',$e->getMessage());}catch(\PDOException $e){return ServiceResult::fail('database_error','Não foi possível salvar o lançamento.');}
 }
 public function edit(string $uuid,array $input):ServiceResult
 {
  if($this->tenant<1||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$uuid))return ServiceResult::fail('invalid_transaction','Lançamento inválido.');
  $description=trim((string)($input['description']??''));
  $amount=trim((string)($input['amount']??''));
  $due=trim((string)($input['due_on']??''));
  if($description===''||mb_strlen($description)>180)return ServiceResult::fail('invalid_description','Informe uma descrição de até 180 caracteres.');
  if(!preg_match('/^(?:0|[1-9][0-9]{0,14})(?:\.[0-9]{1,4})?$/D',$amount)||!preg_match('/[1-9]/',$amount))return ServiceResult::fail('invalid_amount','Informe um valor positivo com até quatro casas decimais.');
  if($due!==''&&!$this->validDate($due))return ServiceResult::fail('invalid_date','Data de vencimento inválida.');
  try {
   return $this->repo->editManual($this->tenant,$uuid,$description,$amount,$due?:null)?ServiceResult::ok():ServiceResult::fail('not_editable','Lançamento não encontrado ou não editável.');
  }catch(\PDOException $e){return ServiceResult::fail('database_error','Não foi possível atualizar o lançamento.');}
 }
 public function confirm(string $uuid):ServiceResult
 {
  if($this->tenant<1||preg_match('/^[0-9a-f-]{36}$/i',$uuid)!==1)return ServiceResult::fail('invalid_transaction','Lançamento inválido.');
  $item=$this->repo->find($this->tenant,$uuid);if(!$item)return ServiceResult::fail('not_found','Lançamento não encontrado.');
  if($item['status']!=='pending')return ServiceResult::fail('invalid_status','Somente lançamentos pendentes podem ser confirmados.');
  $card=null;$cycle=null;
  if($item['credit_card_id']!==null){$card=$this->repo->cardById($this->tenant,(int)$item['credit_card_id']);if($card){$cycle=CreditCardCycle::forDate((string)$item['occurred_on'],(int)$card['closing_day'],(int)$card['due_day']);$invoiceStatus=$this->invoiceRepo->invoiceStatus($this->tenant,(int)$card['id'],$cycle);if($invoiceStatus!==null&&$invoiceStatus!=='open')return ServiceResult::fail('invoice_closed','Não é possível confirmar uma compra de um ciclo cuja fatura já foi fechada.');}}
  try{$this->db->transaction(function()use($uuid,$card,$cycle):void{if($card!==null&&$cycle!==null){$this->invoiceRepo->ensureInvoice($this->tenant,(int)$card['id'],$cycle);if($this->invoiceRepo->invoiceStatusForUpdate($this->tenant,(int)$card['id'],$cycle)!=='open')throw new \DomainException('Não é possível confirmar uma compra de um ciclo cuja fatura já foi fechada.');}$this->repo->confirm($this->tenant,$uuid);});}catch(\DomainException $e){return ServiceResult::fail('invoice_closed',$e->getMessage());}
  return ServiceResult::ok();
 }
 public function cancel(string $uuid):ServiceResult
 {
  if($this->tenant<1||preg_match('/^[0-9a-f-]{36}$/i',$uuid)!==1)return ServiceResult::fail('invalid_transaction','Lançamento inválido.');
  $item=$this->repo->find($this->tenant,$uuid);if(!$item)return ServiceResult::fail('not_found','Lançamento não encontrado.');
  $card=$item['credit_card_id']!==null&&$item['status']==='posted'?$this->repo->cardById($this->tenant,(int)$item['credit_card_id']):null;
  $cycle=$card?CreditCardCycle::forDate((string)$item['occurred_on'],(int)$card['closing_day'],(int)$card['due_day']):null;
  try{$this->db->transaction(function()use($uuid,$card,$cycle):void{if($card!==null&&$cycle!==null){$status=$this->invoiceRepo->invoiceStatusForUpdate($this->tenant,(int)$card['id'],$cycle);if($status!==null&&$status!=='open')throw new \DomainException('Não é possível cancelar uma compra de uma fatura já fechada.');}$this->repo->cancel($this->tenant,$uuid);});}catch(\DomainException $e){return ServiceResult::fail('invoice_closed',$e->getMessage());}
  return ServiceResult::ok();
 }
 private function validDate(string $date):bool{$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $d!==false&&$d->format('Y-m-d')===$date;}
}
