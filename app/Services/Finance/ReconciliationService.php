<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Repositories\ReconciliationRepository;
use App\Services\ServiceResult;
final class ReconciliationService
{
 private ReconciliationRepository $repo;
 private Database $db;
 private int $tenant;
 private ?int $userId;
 public function __construct(?ReconciliationRepository $repo=null,?int $tenant=null,?int $userId=null)
 {
  $this->repo=$repo??new ReconciliationRepository();
  $this->db=$this->repo->database();
  $this->tenant=$tenant??0;
  $this->userId=$userId;
 }
 public function data():array
 {
  return [
   'pending'=>$this->tenant>0?$this->repo->pending($this->tenant):[],
   'reviewed'=>$this->tenant>0?$this->repo->reviewed($this->tenant):[],
   'categories'=>$this->tenant>0?$this->repo->categories($this->tenant):[],
   'accounts'=>$this->tenant>0?$this->repo->accounts($this->tenant):[]
  ];
 }
 public function review(string $uuid,string $action,array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  try {
   return $this->db->transaction(function()use($uuid,$action,$input):ServiceResult {
    $item=$this->repo->pendingTransaction($this->tenant,$uuid,true);
    if(!$item)return ServiceResult::fail('not_found','Lançamento importado não encontrado ou já revisado.');
    if($action==='classify'){
     $category=$this->repo->category($this->tenant,trim((string)($input['category_uuid']??'')));
     if(!$category)return ServiceResult::fail('category_required','Selecione uma categoria ativa.');
     if($item['transaction_type']==='income'&&!in_array($category['category_type'],['income','both'],true))return ServiceResult::fail('category_type','A categoria selecionada não aceita receitas.');
     if($item['transaction_type']==='expense'&&!in_array($category['category_type'],['expense','both'],true))return ServiceResult::fail('category_type','A categoria selecionada não aceita despesas.');
     $this->repo->classify($this->tenant,$uuid,(int)$category['id'],$this->userId);
     return ServiceResult::ok();
    }
    if($action==='transfer'){
     $direction=(string)($input['direction']??'');
     $expected=$item['transaction_type']==='expense'?'outgoing':'incoming';
     if($direction!==$expected)return ServiceResult::fail('invalid_direction','A direção da transferência deve corresponder ao crédito ou débito do extrato.');
     $other=$this->repo->account($this->tenant,trim((string)($input['other_account_uuid']??'')));
     if(!$other)return ServiceResult::fail('account_required','Selecione a outra conta própria.');
     $current=$this->repo->accountById($this->tenant,(int)$item['account_id']);
     if(!$current)return ServiceResult::fail('account_required','A conta do extrato não está disponível.');
     if((int)$other['id']===(int)$current['id'])return ServiceResult::fail('same_account','A outra conta deve ser diferente da conta do extrato.');
     if($current['currency']!==$other['currency'])return ServiceResult::fail('currency_mismatch','Transferências entre moedas diferentes ainda não são suportadas.');
     $source=$direction==='outgoing'?(int)$current['id']:(int)$other['id'];
     $destination=$direction==='outgoing'?(int)$other['id']:(int)$current['id'];
     $this->repo->transfer($this->tenant,$uuid,$source,$destination,$this->userId);
     return ServiceResult::ok();
    }
    if($action==='ignore'){
     $this->repo->ignore($this->tenant,$uuid,$this->userId);
     return ServiceResult::ok();
    }
    return ServiceResult::fail('invalid_action','Ação de revisão inválida.');
   });
  } catch(\Throwable $e) {
   return ServiceResult::fail('review_failed','Não foi possível revisar o lançamento.');
  }
 }
}
