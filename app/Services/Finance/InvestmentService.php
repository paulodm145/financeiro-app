<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Repositories\InvestmentRepository;
use App\Services\ServiceResult;
final class InvestmentService
{
 private InvestmentRepository $repo;private Database $db;private int $tenant;private ?int $userId;
 public function __construct(?InvestmentRepository $repo=null,?int $tenant=null,?int $userId=null){$this->repo=$repo??new InvestmentRepository();$this->db=$this->repo->database();$this->tenant=$tenant??0;$this->userId=$userId;}
 public function data():array
 {
  if($this->tenant<1)return ['assets'=>[],'positions'=>[],'totals'=>[],'allocation'=>[],'valuations'=>[]];
  return ['assets'=>$this->repo->assets($this->tenant),'positions'=>$this->repo->positions($this->tenant),'totals'=>$this->repo->totals($this->tenant),'allocation'=>$this->repo->allocation($this->tenant),'valuations'=>$this->repo->recentValuations($this->tenant)];
 }
 public function createAsset(array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $name=trim((string)($input['name']??''));$ticker=strtoupper(trim((string)($input['ticker']??'')));$type=(string)($input['asset_type']??'other');$currency=strtoupper(trim((string)($input['currency']??'BRL')));
  if($name===''||mb_strlen($name)>160)return ServiceResult::fail('invalid_name','Informe o nome do ativo com até 160 caracteres.');
  if($ticker!==''&&(mb_strlen($ticker)>30||preg_match('/^[A-Z0-9.^-]+$/',$ticker)!==1))return ServiceResult::fail('invalid_ticker','Informe um ticker com letras, números, ponto, hífen ou acento circunflexo, até 30 caracteres.');
  if(!in_array($type,['fixed_income','stock','fund','treasury','crypto','private_pension','other'],true))return ServiceResult::fail('invalid_type','Tipo de ativo inválido.');
  if(preg_match('/^[A-Z]{3}$/',$currency)!==1)return ServiceResult::fail('invalid_currency','Informe uma moeda ISO de três letras.');
  try{$this->repo->createAsset($this->tenant,['name'=>$name,'ticker'=>$ticker,'type'=>$type,'currency'=>$currency]);return ServiceResult::ok();}
  catch(\PDOException $e){if(($e->errorInfo[0]??'')==='23505')return ServiceResult::fail('duplicate_asset','Já existe um ativo com esse ticker e moeda.');throw $e;}
 }
 public function createPosition(array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $asset=$this->repo->asset($this->tenant,trim((string)($input['asset_uuid']??'')));if(!$asset)return ServiceResult::fail('asset_required','Selecione um ativo cadastrado.');
  $data=$this->positionInput($input);if($data instanceof ServiceResult)return $data;
  try{$this->db->transaction(fn()=>$this->repo->createPosition($this->tenant,(int)$asset['id'],$data,$this->userId));return ServiceResult::ok();}
  catch(\PDOException $e){if(($e->errorInfo[0]??'')==='23505')return ServiceResult::fail('duplicate_position','Já existe uma posição desse ativo para essa instituição/custodiante.');if(($e->errorInfo[0]??'')==='22003')return ServiceResult::fail('value_overflow','Os valores informados excedem o limite suportado.');throw $e;}
 }
 public function updatePosition(string $uuid,array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $data=$this->positionInput($input);if($data instanceof ServiceResult)return $data;
  try{return $this->db->transaction(function()use($uuid,$data):ServiceResult{$position=$this->repo->position($this->tenant,$uuid,true);if(!$position)return ServiceResult::fail('not_found','Posição não encontrada.');$this->repo->updatePosition($this->tenant,(int)$position['id'],$data,$this->userId);return ServiceResult::ok();});}
  catch(\Throwable $e){return ServiceResult::fail('update_failed','Não foi possível atualizar a posição.');}
 }
 private function positionInput(array $input):array|ServiceResult
 {
  $custodian=trim((string)($input['custodian']??''));$units=$this->decimal((string)($input['units']??''));$average=$this->decimal((string)($input['average_cost']??''),true);$price=$this->decimal((string)($input['current_price']??''),true);$date=trim((string)($input['as_of_date']??''));$notes=trim((string)($input['notes']??''));
  if($custodian===''||mb_strlen($custodian)>120)return ServiceResult::fail('invalid_custodian','Informe a instituição/custodiante com até 120 caracteres.');
  if($units===null||$units==='0'||preg_match('/^0(?:\.0{1,8})?$/',$units)===1)return ServiceResult::fail('invalid_units','Quantidade inválida. Informe um valor maior que zero com até oito casas decimais.');
  if($average===null||$price===null)return ServiceResult::fail('invalid_price','Custo médio e preço atual devem ser números não negativos com até oito casas decimais.');
  if(!$this->validDate($date)||$date>date('Y-m-d'))return ServiceResult::fail('invalid_date','Informe uma data de avaliação válida, não futura.');
  if(mb_strlen($notes)>1000)return ServiceResult::fail('invalid_notes','As observações devem ter até 1.000 caracteres.');
  return ['custodian'=>$custodian,'units'=>$units,'average_cost'=>$average,'current_price'=>$price,'as_of_date'=>$date,'notes'=>$notes?:null];
 }
 private function decimal(string $value,bool $allowZero=false):?string
 {
  $value=trim(str_replace(',','.',$value));if(!preg_match('/^\d{1,11}(?:\.\d{1,8})?$/',$value))return null;
  $normalized=ltrim($value,'0');if($normalized===''||$normalized[0]==='.')$normalized='0'.$normalized;
  if(!$allowZero&&preg_match('/^0(?:\.0{1,8})?$/',$normalized)===1)return null;
  return $normalized;
 }
 private function validDate(string $date):bool
 {
  $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $parsed!==false&&$parsed->format('Y-m-d')===$date;
 }
}
