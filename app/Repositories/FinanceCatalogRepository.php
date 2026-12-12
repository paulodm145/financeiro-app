<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class FinanceCatalogRepository extends Repository {
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function institutions():array{return $this->database->fetchAll('SELECT uuid,name,institution_type FROM financial_institutions WHERE active=TRUE ORDER BY name');}
 private function institutionId(string $uuid):?int{$r=$this->database->fetch('SELECT id FROM financial_institutions WHERE uuid=:uuid AND active=TRUE',['uuid'=>$uuid]);return $r?(int)$r['id']:null;}
 public function data(int $tenant):array{return [
 'categories'=>$this->database->fetchAll('SELECT uuid,name,category_type,color,active FROM categories WHERE tenant_id=:t ORDER BY active DESC,name',['t'=>$tenant]),
 'accounts'=>$this->database->fetchAll('SELECT a.uuid,a.name,a.account_type,a.account_number_last4,a.currency,a.opening_balance,a.active,i.name institution_name FROM bank_accounts a LEFT JOIN financial_institutions i ON i.id=a.institution_id WHERE a.tenant_id=:t ORDER BY a.active DESC,a.name',['t'=>$tenant]),
 'cards'=>$this->database->fetchAll('SELECT c.uuid,c.name,c.brand,c.last_four,c.credit_limit,c.closing_day,c.due_day,c.active,i.name institution_name FROM credit_cards c LEFT JOIN financial_institutions i ON i.id=c.institution_id WHERE c.tenant_id=:t ORDER BY c.active DESC,c.name',['t'=>$tenant])];}
 public function createCategory(int $t,array $d):void{$this->database->execute('INSERT INTO categories(tenant_id,name,category_type,color) VALUES(:t,:n,:type,:color)',['t'=>$t,'n'=>$d['name'],'type'=>$d['type'],'color'=>$d['color']]);}
 public function createAccount(int $t,array $d):void{$iid=$d['institution_uuid']===''?null:$this->institutionId($d['institution_uuid']);if($d['institution_uuid']!==''&&$iid===null)throw new \InvalidArgumentException('Instituição financeira inválida.');$this->database->execute('INSERT INTO bank_accounts(tenant_id,institution_id,name,account_type,account_number_last4,currency,opening_balance,opening_balance_date) VALUES(:t,:iid,:n,:type,:last4,:currency,:balance,:date)',['t'=>$t,'iid'=>$iid,'n'=>$d['name'],'type'=>$d['type'],'last4'=>$d['last4']?:null,'currency'=>$d['currency'],'balance'=>$d['balance'],'date'=>$d['date']?:null]);}
 public function createCard(int $t,array $d):void{$iid=$d['institution_uuid']===''?null:$this->institutionId($d['institution_uuid']);if($d['institution_uuid']!==''&&$iid===null)throw new \InvalidArgumentException('Instituição financeira inválida.');$this->database->execute('INSERT INTO credit_cards(tenant_id,institution_id,name,brand,last_four,credit_limit,closing_day,due_day) VALUES(:t,:iid,:n,:brand,:last,:limit,:close,:due)',['t'=>$t,'iid'=>$iid,'n'=>$d['name'],'brand'=>$d['brand']?:null,'last'=>$d['last']?:null,'limit'=>$d['limit']===''?null:$d['limit'],'close'=>$d['close'],'due'=>$d['due']]);}
 public function rename(int $tenant,string $type,string $uuid,string $name):bool
 {
     $tables=['account'=>'bank_accounts','category'=>'categories','card'=>'credit_cards'];
     if(!isset($tables[$type]))return false;
     return $this->database->fetch('UPDATE '.$tables[$type].' SET name=:name,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:tenant AND uuid=:uuid RETURNING id',['name'=>$name,'tenant'=>$tenant,'uuid'=>$uuid])!==null;
 }
 public function deactivate(int $t,string $type,string $uuid):void{$tables=['category'=>'categories','account'=>'bank_accounts','card'=>'credit_cards'];if(isset($tables[$type]))$this->database->execute('UPDATE '.$tables[$type].' SET active=FALSE,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid',['t'=>$t,'uuid'=>$uuid]);}
}