<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Helpers\FileName;
use App\Repositories\BankImportRepository;
use App\Services\ServiceResult;
final class BankImportService
{
 private BankImportRepository $repo;private Database $db;private BankStatementParser $parser;private int $tenant;private ?int $userId;
 public function __construct(?BankImportRepository $repo=null,?int $tenant=null,?int $userId=null,?BankStatementParser $parser=null){$this->repo=$repo??new BankImportRepository();$this->db=$this->repo->database();$this->parser=$parser??new BankStatementParser();$this->tenant=$tenant??0;$this->userId=$userId;}
 public function indexData():array
 {
  return ['accounts'=>$this->tenant>0?$this->repo->accounts($this->tenant):[],'batches'=>$this->tenant>0?$this->repo->batches($this->tenant):[]];
 }
 public function preview(string $accountUuid,string $filename,string $format,string $content,int $size):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  if(!in_array($format,['csv','ofx'],true)||$size<1||$size>10*1024*1024)return ServiceResult::fail('invalid_file','Envie um CSV ou OFX de até 10 MB.');
  $account=$this->repo->account($this->tenant,$accountUuid);if(!$account)return ServiceResult::fail('account_required','Selecione uma conta ativa.');
  $hash=hash('sha256',$content);if($this->repo->findBatchByHash($this->tenant,(int)$account['id'],$hash))return ServiceResult::fail('duplicate_file','Este arquivo já foi enviado para esta conta.');
  $parsed=$this->parser->parse($content,$format);if($parsed['error']!==null)return ServiceResult::fail('parse_error',(string)$parsed['error']);
  if(count($parsed['rows'])===0)return ServiceResult::fail('empty_statement','Nenhuma transação foi encontrada.');if(count($parsed['rows'])>5000)return ServiceResult::fail('too_many_rows','O arquivo excede o limite de 5 mil linhas por importação.');
  $externalIds=array_values(array_filter(array_column($parsed['rows'],'external_id'),static fn($id):bool=>is_string($id)&&$id!==''));$existing=$this->repo->existingExternalIds($this->tenant,(int)$account['id'],$externalIds);
  $seen=[];$ready=0;$duplicates=0;$invalid=0;
  foreach($parsed['rows'] as &$row){
   if($row['status']==='invalid'){$invalid++;continue;}
   $external=$row['external_id'];
   if($external!==null){if(isset($seen[$external])||isset($existing[$external])){$row['status']='duplicate';$row['error_message']='Identificador externo já importado ou repetido no arquivo.';$duplicates++;}else{$seen[$external]=true;$ready++;}}
   else $ready++;
  }unset($row);
  try{
   $batch=$this->db->transaction(function()use($account,$filename,$format,$content,$size,$hash,$parsed,$ready,$duplicates,$invalid):array{
    $created=$this->repo->createBatch($this->tenant,(int)$account['id'],['hash'=>$hash,'name'=>FileName::clean($filename),'size'=>$size,'format'=>$format,'rows'=>count($parsed['rows']),'ready'=>$ready,'duplicates'=>$duplicates,'invalid'=>$invalid],$this->userId);
    if(!isset($created['id'],$created['uuid']))throw new \RuntimeException('Não foi possível criar o lote de importação.');
    foreach($parsed['rows'] as $row)$this->repo->createRow($this->tenant,(int)$created['id'],$row);
    return $created;
   });
   return ServiceResult::ok(['uuid'=>$batch['uuid'],'ready'=>$ready,'duplicates'=>$duplicates,'invalid'=>$invalid]);
  }catch(\PDOException $e){if(($e->errorInfo[0]??'')==='23505')return ServiceResult::fail('duplicate_file','Este arquivo já foi enviado para esta conta.');throw $e;}
 }
 public function show(string $uuid):?array
 {
  if($this->tenant<1)return null;$batch=$this->repo->batch($this->tenant,$uuid);if(!$batch)return null;
  $batch['rows']=$this->repo->rows($this->tenant,(int)$batch['id']);return $batch;
 }
 public function confirm(string $uuid):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  try{return $this->db->transaction(function()use($uuid):ServiceResult{
   $batch=$this->repo->batch($this->tenant,$uuid,true);if(!$batch)return ServiceResult::fail('not_found','Lote não encontrado.');
   if($batch['status']!=='preview')return ServiceResult::fail('invalid_status','Este lote já foi processado.');
   $rows=$this->repo->readyRows($this->tenant,(int)$batch['id']);if(!$rows)return ServiceResult::fail('no_ready_rows','Não há linhas prontas para importar.');
   $category=$this->repo->categoryToClassify($this->tenant);$imported=0;
   foreach($rows as $row){$transaction=$this->repo->importTransaction($this->tenant,$row,(int)$batch['account_id'],$category,(int)$batch['id'],$this->userId);if($transaction===null){$this->repo->markRowDuplicate($this->tenant,(int)$row['id']);continue;}$this->repo->markRowImported($this->tenant,(int)$row['id'],$transaction);$imported++;}
   $raceDuplicates=count($rows)-$imported;$this->repo->finishBatch($this->tenant,(int)$batch['id'],$imported,$raceDuplicates);
   return ServiceResult::ok(['imported'=>$imported,'duplicates'=>(int)$batch['duplicate_count']+count($rows)-$imported]);
  });}catch(\Throwable $e){return ServiceResult::fail('import_failed','Não foi possível concluir a importação. Nenhum lançamento parcial foi confirmado.');}
 }
}
