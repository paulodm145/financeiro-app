<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class FinanceAiRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function transactionsForSuggestion(int $tenant):array
 {
  return $this->database->fetchAll("SELECT t.uuid,t.transaction_type,t.description,t.amount,t.occurred_on,COALESCE(a.currency,'BRL') currency,c.name category_name FROM financial_transactions t LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id LEFT JOIN categories c ON c.tenant_id=t.tenant_id AND c.id=t.category_id WHERE t.tenant_id=:t AND t.status='posted' AND t.transaction_type IN ('income','expense') AND NOT EXISTS(SELECT 1 FROM ai_category_suggestions s WHERE s.tenant_id=t.tenant_id AND s.transaction_id=t.id AND s.status='pending') ORDER BY t.occurred_on DESC,t.id DESC LIMIT 50",['t'=>$tenant]);
 }
 public function transaction(int $tenant,string $uuid,bool $lock=false):?array
 {
  return $this->database->fetch("SELECT id,uuid,transaction_type,description,amount,occurred_on,category_id,account_id,credit_card_id,status,COALESCE((SELECT currency FROM bank_accounts a WHERE a.tenant_id=t.tenant_id AND a.id=t.account_id),'BRL') currency FROM financial_transactions t WHERE t.tenant_id=:t AND t.uuid=:uuid AND t.status='posted' AND t.transaction_type IN ('income','expense') AND NOT EXISTS(SELECT 1 FROM ai_category_suggestions s WHERE s.tenant_id=t.tenant_id AND s.transaction_id=t.id AND s.status='pending')".($lock?' FOR UPDATE':''),['t'=>$tenant,'uuid'=>$uuid]);
 }
 public function transactionById(int $tenant,int $id,bool $lock=false):?array{return $this->database->fetch("SELECT id,transaction_type,description,amount,occurred_on,category_id,account_id,credit_card_id,status,COALESCE((SELECT currency FROM bank_accounts a WHERE a.tenant_id=financial_transactions.tenant_id AND a.id=financial_transactions.account_id),'BRL') currency FROM financial_transactions WHERE tenant_id=:t AND id=:id".($lock?' FOR UPDATE':''),['t'=>$tenant,'id'=>$id]);}
 public function categoryById(int $tenant,int $id):?array{return $this->database->fetch("SELECT id,category_type FROM categories WHERE tenant_id=:t AND id=:id AND active=TRUE",['t'=>$tenant,'id'=>$id]);}
 public function categories(int $tenant,string $type):array
 {
  return $this->database->fetchAll("SELECT id,uuid,name,category_type FROM categories WHERE tenant_id=:t AND active=TRUE AND category_type IN (:type,'both') ORDER BY name LIMIT 100",['t'=>$tenant,'type'=>$type]);
 }
 public function category(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,category_type FROM categories WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function createSuggestion(int $tenant,int $transaction,array $data):array
 {
  return $this->database->fetch("INSERT INTO ai_category_suggestions(tenant_id,transaction_id,original_category_id,transaction_context_hash,suggested_category_id,confidence,explanation,model,prompt_version,status) VALUES(:t,:transaction,:original,:context,:category,:confidence,:explanation,:model,:version,:status) RETURNING uuid",['t'=>$tenant,'transaction'=>$transaction,'original'=>$data['original_category_id'],'context'=>$data['context_hash'],'category'=>$data['category_id'],'confidence'=>$data['confidence'],'explanation'=>$data['explanation'],'model'=>$data['model'],'version'=>'cat-v1','status'=>$data['status']])??[];
 }
 public function pendingSuggestions(int $tenant):array
 {
  return $this->database->fetchAll("SELECT s.uuid,s.confidence,s.explanation,s.created_at,t.uuid transaction_uuid,t.description,t.transaction_type,t.amount,t.occurred_on,c.name category_name FROM ai_category_suggestions s JOIN financial_transactions t ON t.tenant_id=s.tenant_id AND t.id=s.transaction_id LEFT JOIN categories c ON c.tenant_id=s.tenant_id AND c.id=s.suggested_category_id WHERE s.tenant_id=:t AND s.status='pending' AND t.status='posted' ORDER BY s.created_at DESC LIMIT 30",['t'=>$tenant]);
 }
 public function suggestion(int $tenant,string $uuid,bool $lock=false):?array
 {
  return $this->database->fetch("SELECT id,transaction_id,original_category_id,transaction_context_hash,suggested_category_id,status FROM ai_category_suggestions WHERE tenant_id=:t AND uuid=:uuid".($lock?' FOR UPDATE':''),['t'=>$tenant,'uuid'=>$uuid]);
 }
 public function applySuggestion(int $tenant,int $transaction,int $category):void
 {
  $this->database->execute("UPDATE financial_transactions SET category_id=:category,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND id=:transaction AND status='posted' AND transaction_type IN ('income','expense')",['category'=>$category,'t'=>$tenant,'transaction'=>$transaction]);
 }
 public function markApplied(int $tenant,int $suggestion,?int $user):void{$this->database->execute("UPDATE ai_category_suggestions SET status='applied',reviewed_at=CURRENT_TIMESTAMP,reviewed_by=:user WHERE tenant_id=:t AND id=:id AND status='pending'",['user'=>$user,'t'=>$tenant,'id'=>$suggestion]);}
 public function reject(int $tenant,int $suggestion,?int $user):void{$this->database->execute("UPDATE ai_category_suggestions SET status='rejected',reviewed_at=CURRENT_TIMESTAMP,reviewed_by=:user WHERE tenant_id=:t AND id=:id AND status='pending'",['user'=>$user,'t'=>$tenant,'id'=>$suggestion]);}
}
