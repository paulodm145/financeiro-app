<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Repositories\FinanceCatalogRepository;
use App\Services\ServiceResult;
final class FinanceCatalogService {
 private FinanceCatalogRepository $repo;private Database $db;private int $tenant;
 public function __construct(?FinanceCatalogRepository $r=null,?int $tenant=null){$this->repo=$r??new FinanceCatalogRepository();$this->db=$this->repo->database();$this->tenant=$tenant??0;}
 public function data():array{return $this->tenant>0?(['institutions'=>$this->repo->institutions()]+$this->repo->data($this->tenant)):['institutions'=>[],'categories'=>[],'accounts'=>[],'cards'=>[]];}
 public function create(string $type,array $i):ServiceResult {
 if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
 $name=trim((string)($i['name']??''));if($name===''||mb_strlen($name)>120)return ServiceResult::fail('invalid_name','Informe um nome de até 120 caracteres.');
 try{$this->db->transaction(function()use($type,$i,$name):void{
 if($type==='category'){$kind=(string)($i['category_type']??'expense');$color=trim((string)($i['color']??''));if(!in_array($kind,['expense','income','both'],true))throw new \InvalidArgumentException('Tipo de categoria inválido.');if($color!==''&&preg_match('/^#[0-9a-fA-F]{6}$/',$color)!==1)throw new \InvalidArgumentException('Cor inválida.');$this->repo->createCategory($this->tenant,['name'=>$name,'type'=>$kind,'color'=>$color?:null]);return;}
 if($type==='account'){$kind=(string)($i['account_type']??'checking');$currency=strtoupper(trim((string)($i['currency']??'BRL')));$balance=trim((string)($i['opening_balance']??'0'));$date=trim((string)($i['opening_balance_date']??''));$last=trim((string)($i['last4']??''));if(!in_array($kind,['checking','savings','payment','cash','investment'],true))throw new \InvalidArgumentException('Tipo de conta inválido.');if(preg_match('/^[A-Z]{3}$/',$currency)!==1||preg_match('/^-?[0-9]{1,15}(\.[0-9]{1,4})?$/',$balance)!==1)throw new \InvalidArgumentException('Moeda ou saldo inicial inválido.');if($last!==''&&preg_match('/^[0-9]{4}$/',$last)!==1)throw new \InvalidArgumentException('Informe somente os quatro últimos dígitos.');if($date!==''&&(!\DateTimeImmutable::createFromFormat('!Y-m-d',$date)||\DateTimeImmutable::createFromFormat('!Y-m-d',$date)->format('Y-m-d')!==$date))throw new \InvalidArgumentException('Data do saldo inválida.');$this->repo->createAccount($this->tenant,['name'=>$name,'type'=>$kind,'currency'=>$currency,'balance'=>$balance,'date'=>$date,'last4'=>$last,'institution_uuid'=>trim((string)($i['institution_uuid']??''))]);return;}
 if($type==='card'){$brand=trim((string)($i['brand']??''));$last=trim((string)($i['last_four']??''));$limit=trim((string)($i['credit_limit']??''));$close=filter_var($i['closing_day']??null,FILTER_VALIDATE_INT);$due=filter_var($i['due_day']??null,FILTER_VALIDATE_INT);if($brand!==''&&!in_array($brand,['visa','mastercard','elo','amex','hipercard','other'],true))throw new \InvalidArgumentException('Bandeira inválida.');if($last!==''&&preg_match('/^[0-9]{4}$/',$last)!==1)throw new \InvalidArgumentException('Informe somente os quatro últimos dígitos.');if($limit!==''&&preg_match('/^[0-9]{1,15}(\.[0-9]{1,4})?$/',$limit)!==1)throw new \InvalidArgumentException('Limite inválido.');if($close===false||$close<1||$close>31||$due===false||$due<1||$due>31)throw new \InvalidArgumentException('Fechamento e vencimento devem estar entre 1 e 31.');$this->repo->createCard($this->tenant,['name'=>$name,'brand'=>$brand,'last'=>$last,'limit'=>$limit,'close'=>$close,'due'=>$due,'institution_uuid'=>trim((string)($i['institution_uuid']??''))]);return;}
 throw new \InvalidArgumentException('Operação inválida.');
 });return ServiceResult::ok();
 }catch(\InvalidArgumentException $e){return ServiceResult::fail('invalid_data',$e->getMessage());}catch(\PDOException $e){if(($e->errorInfo[0]??'')==='23505')return ServiceResult::fail('duplicate','Já existe um cadastro com esse nome.');throw $e;}}
 public function rename(string $type,string $uuid,string $name):ServiceResult
 {
     $name=trim($name);
     if($this->tenant<1||!in_array($type,['account','category','card'],true)||!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',$uuid))
         return ServiceResult::fail('invalid_resource','Cadastro inválido.');
     if($name===''||mb_strlen($name)>($type==='category'?100:120))
         return ServiceResult::fail('invalid_name','Informe um nome válido.');
     try {
         return $this->repo->rename($this->tenant,$type,$uuid,$name)
             ? ServiceResult::ok() : ServiceResult::fail('not_found','Cadastro não encontrado.');
     } catch(\PDOException $e) {
         if(($e->errorInfo[0]??'')==='23505')return ServiceResult::fail('duplicate','Já existe um cadastro com esse nome.');
         throw $e;
     }
 }
 public function deactivate(string $type,string $uuid):ServiceResult{if($this->tenant<1||!in_array($type,['category','account','card'],true))return ServiceResult::fail('invalid_resource','Cadastro inválido.');$this->repo->deactivate($this->tenant,$type,$uuid);return ServiceResult::ok();}
}