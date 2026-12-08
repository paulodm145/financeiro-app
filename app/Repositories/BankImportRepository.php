<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class BankImportRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function account(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,name FROM bank_accounts WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function accounts(int $tenant):array{return $this->database->fetchAll("SELECT uuid,name,currency FROM bank_accounts WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]);}
 public function findBatchByHash(int $tenant,int $account,string $hash):?array{return $this->database->fetch("SELECT uuid,status FROM bank_import_batches WHERE tenant_id=:t AND account_id=:a AND file_sha256=:hash",['t'=>$tenant,'a'=>$account,'hash'=>$hash]);}
 public function createBatch(int $tenant,int $account,array $data,?int $user):array
 {
  return $this->database->fetch("INSERT INTO bank_import_batches(tenant_id,account_id,file_sha256,original_filename,file_size,file_format,row_count,ready_count,duplicate_count,invalid_count,created_by) VALUES(:t,:a,:hash,:name,:size,:format,:rows,:ready,:duplicates,:invalid,:user) RETURNING id,uuid",['t'=>$tenant,'a'=>$account,'hash'=>$data['hash'],'name'=>$data['name'],'size'=>$data['size'],'format'=>$data['format'],'rows'=>$data['rows'],'ready'=>$data['ready'],'duplicates'=>$data['duplicates'],'invalid'=>$data['invalid'],'user'=>$user])??[];
 }
 public function createRow(int $tenant,int $batch,array $row):void
 {
  $this->database->execute("INSERT INTO bank_import_rows(tenant_id,batch_id,row_number,external_id,transaction_type,occurred_on,amount,description,raw_data,status,error_message) VALUES(:t,:batch,:number,:external,:type,:date,:amount,:description,CAST(:raw AS JSONB),:status,:error)",['t'=>$tenant,'batch'=>$batch,'number'=>$row['row_number'],'external'=>$row['external_id'],'type'=>$row['transaction_type'],'date'=>$row['occurred_on'],'amount'=>$row['amount'],'description'=>$row['description'],'raw'=>json_encode($row['raw_data'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'status'=>$row['status'],'error'=>$row['error_message']]);
 }
 public function existingExternalIds(int $tenant,int $account,array $externalIds):array
 {
  $externalIds=array_values(array_unique(array_filter($externalIds,static fn($id):bool=>is_string($id)&&$id!=='')));if(!$externalIds)return [];
  $placeholders=[];$params=['t'=>$tenant,'a'=>$account];foreach($externalIds as $index=>$external){$key='external_'.$index;$placeholders[]=':'.$key;$params[$key]=$external;}
  $rows=$this->database->fetchAll("SELECT external_id FROM financial_transactions WHERE tenant_id=:t AND import_account_id=:a AND source='import' AND external_id IN (".implode(',',$placeholders).")",$params);
  $found=[];foreach($rows as $row)$found[(string)$row['external_id']]=true;return $found;
 }
 public function batches(int $tenant):array{return $this->database->fetchAll("SELECT b.uuid,b.original_filename,b.file_format,b.status,b.row_count,b.ready_count,b.duplicate_count,b.invalid_count,b.imported_count,b.created_at,b.imported_at,a.name account_name FROM bank_import_batches b JOIN bank_accounts a ON a.tenant_id=b.tenant_id AND a.id=b.account_id WHERE b.tenant_id=:t ORDER BY b.id DESC LIMIT 20",['t'=>$tenant]);}
 public function batch(int $tenant,string $uuid,bool $lock=false):?array{return $this->database->fetch("SELECT id,uuid,account_id,status,row_count,ready_count,duplicate_count,invalid_count,imported_count,original_filename,file_format,created_at,imported_at FROM bank_import_batches WHERE tenant_id=:t AND uuid=:uuid".($lock?' FOR UPDATE':''),['t'=>$tenant,'uuid'=>$uuid]);}
 public function rows(int $tenant,int $batch):array{return $this->database->fetchAll("SELECT row_number,external_id,transaction_type,occurred_on,amount,description,status,error_message FROM bank_import_rows WHERE tenant_id=:t AND batch_id=:batch ORDER BY row_number",['t'=>$tenant,'batch'=>$batch]);}
 public function readyRows(int $tenant,int $batch):array{return $this->database->fetchAll("SELECT id,row_number,external_id,transaction_type,occurred_on,amount,description FROM bank_import_rows WHERE tenant_id=:t AND batch_id=:batch AND status='ready' ORDER BY row_number FOR UPDATE",['t'=>$tenant,'batch'=>$batch]);}
 public function categoryToClassify(int $tenant):int
 {
  $this->database->execute("INSERT INTO categories(tenant_id,name,category_type) VALUES(:t,'A classificar (importação)','both') ON CONFLICT DO NOTHING",['t'=>$tenant]);
  return (int)$this->database->fetch("SELECT id FROM categories WHERE tenant_id=:t AND parent_id IS NULL AND LOWER(name)=LOWER('A classificar (importação)') AND category_type='both'",['t'=>$tenant])['id'];
 }
 public function importTransaction(int $tenant,array $row,int $account,int $category,int $batch,?int $user):?int
 {
  $result=$this->database->fetch("INSERT INTO financial_transactions(tenant_id,transaction_type,status,description,amount,occurred_on,paid_on,category_id,account_id,notes,created_by,source,external_id,import_batch_id,reconciliation_status,import_account_id) VALUES(:t,:type,'posted',:description,:amount,:occurred,:paid,:category,:account,'Importado de extrato',:user,'import',:external,:batch,'pending',:import_account) ON CONFLICT(tenant_id,import_account_id,external_id) WHERE source='import' AND external_id IS NOT NULL DO NOTHING RETURNING id",['t'=>$tenant,'type'=>$row['transaction_type'],'description'=>$row['description'],'amount'=>$row['amount'],'occurred'=>$row['occurred_on'],'paid'=>$row['occurred_on'],'category'=>$category,'account'=>$account,'user'=>$user,'external'=>$row['external_id'],'batch'=>$batch,'import_account'=>$account]);
  return $result?(int)$result['id']:null;
 }
 public function markRowImported(int $tenant,int $row,int $transaction):void{$this->database->execute("UPDATE bank_import_rows SET status='imported',result_transaction_id=:transaction WHERE tenant_id=:t AND id=:id",['t'=>$tenant,'id'=>$row,'transaction'=>$transaction]);}
 public function markRowDuplicate(int $tenant,int $row):void{$this->database->execute("UPDATE bank_import_rows SET status='duplicate',error_message='Identificador externo já importado.' WHERE tenant_id=:t AND id=:id",['t'=>$tenant,'id'=>$row]);}
 public function finishBatch(int $tenant,int $batch,int $imported,int $duplicates):void
 {
  $this->database->execute("UPDATE bank_import_batches SET imported_count=:imported,duplicate_count=duplicate_count+:duplicates,status=CASE WHEN :imported_status=ready_count THEN 'completed' ELSE 'partial' END,imported_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND id=:id",['t'=>$tenant,'id'=>$batch,'imported'=>$imported,'imported_status'=>$imported,'duplicates'=>$duplicates]);
 }
}
