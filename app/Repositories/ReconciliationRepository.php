<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class ReconciliationRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function pending(int $tenant):array
 {
  return $this->database->fetchAll("SELECT t.uuid,t.transaction_type,t.description,t.amount,t.occurred_on,t.external_id,c.name category_name,a.name account_name,a.uuid account_uuid,a.currency account_currency,b.original_filename FROM financial_transactions t JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id LEFT JOIN categories c ON c.tenant_id=t.tenant_id AND c.id=t.category_id LEFT JOIN bank_import_batches b ON b.tenant_id=t.tenant_id AND b.id=t.import_batch_id WHERE t.tenant_id=:t AND t.source='import' AND t.status='posted' AND t.reconciliation_status='pending' ORDER BY t.occurred_on DESC,t.id DESC LIMIT 300",['t'=>$tenant]);
 }
 public function reviewed(int $tenant):array
 {
  return $this->database->fetchAll("SELECT t.uuid,t.transaction_type,t.description,t.amount,t.occurred_on,t.reconciliation_status,t.reviewed_at,c.name category_name,a.name account_name,d.name destination_account_name FROM financial_transactions t LEFT JOIN bank_accounts d ON d.tenant_id=t.tenant_id AND d.id=t.destination_account_id LEFT JOIN categories c ON c.tenant_id=t.tenant_id AND c.id=t.category_id LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id WHERE t.tenant_id=:t AND t.source='import' AND t.status='posted' AND t.reconciliation_status IN ('reconciled','ignored') ORDER BY t.reviewed_at DESC,t.id DESC LIMIT 30",['t'=>$tenant]);
 }
 public function categories(int $tenant):array{return $this->database->fetchAll("SELECT uuid,name,category_type FROM categories WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]);}
 public function accounts(int $tenant):array{return $this->database->fetchAll("SELECT uuid,name,currency FROM bank_accounts WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]);}
 public function pendingTransaction(int $tenant,string $uuid,bool $lock=false):?array{return $this->database->fetch("SELECT id,transaction_type,account_id,amount,occurred_on,status FROM financial_transactions WHERE tenant_id=:t AND uuid=:uuid AND source='import' AND status='posted' AND reconciliation_status='pending'".($lock?' FOR UPDATE':''),['t'=>$tenant,'uuid'=>$uuid]);}
 public function accountById(int $tenant,int $id):?array{return $this->database->fetch("SELECT id,currency FROM bank_accounts WHERE tenant_id=:t AND id=:id",['t'=>$tenant,'id'=>$id]);}
 public function category(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,category_type FROM categories WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function account(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,currency FROM bank_accounts WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function classify(int $tenant,string $uuid,int $category,?int $user):void{$this->database->execute("UPDATE financial_transactions SET category_id=:category,reconciliation_status='reconciled',reviewed_at=CURRENT_TIMESTAMP,reviewed_by=:user,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid AND source='import' AND reconciliation_status='pending'",['category'=>$category,'user'=>$user,'t'=>$tenant,'uuid'=>$uuid]);}
 public function transfer(int $tenant,string $uuid,int $source,int $destination,?int $user):void{$this->database->execute("UPDATE financial_transactions SET transaction_type='transfer',category_id=NULL,account_id=:source,destination_account_id=:destination,credit_card_id=NULL,reconciliation_status='reconciled',reviewed_at=CURRENT_TIMESTAMP,reviewed_by=:user,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid AND source='import' AND reconciliation_status='pending'",['source'=>$source,'destination'=>$destination,'user'=>$user,'t'=>$tenant,'uuid'=>$uuid]);}
 public function ignore(int $tenant,string $uuid,?int $user):void{$this->database->execute("UPDATE financial_transactions SET reconciliation_status='ignored',reviewed_at=CURRENT_TIMESTAMP,reviewed_by=:user,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid AND source='import' AND reconciliation_status='pending'",['user'=>$user,'t'=>$tenant,'uuid'=>$uuid]);}
}
