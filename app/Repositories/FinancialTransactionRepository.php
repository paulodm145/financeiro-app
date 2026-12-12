<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class FinancialTransactionRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function formOptions(int $tenant):array
 {
  return [
   'accounts'=>$this->database->fetchAll("SELECT id,uuid,name,currency FROM bank_accounts WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]),
   'cards'=>$this->database->fetchAll("SELECT id,uuid,name,last_four FROM credit_cards WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]),
   'categories'=>$this->database->fetchAll("SELECT id,uuid,name,category_type FROM categories WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant])
  ];
 }
 public function list(int $tenant,array $filters=[]):array
 {
  $where=["t.tenant_id=:tenant","t.status <> 'cancelled'"];$params=['tenant'=>$tenant];
  if(($filters['type']??'')!==''){$where[]='t.transaction_type=:type';$params['type']=$filters['type'];}
  if(($filters['from']??'')!==''){$where[]='t.occurred_on >= :from_date';$params['from_date']=$filters['from'];}
  if(($filters['to']??'')!==''){$where[]='t.occurred_on <= :to_date';$params['to_date']=$filters['to'];}
  return $this->database->fetchAll("SELECT t.uuid,t.source,t.credit_card_id,t.transaction_type,t.status,t.description,t.amount,t.occurred_on,t.due_on,t.paid_on,c.name category_name,a.name account_name,d.name destination_account_name,cc.name card_name FROM financial_transactions t LEFT JOIN categories c ON c.tenant_id=t.tenant_id AND c.id=t.category_id LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id LEFT JOIN bank_accounts d ON d.tenant_id=t.tenant_id AND d.id=t.destination_account_id LEFT JOIN credit_cards cc ON cc.tenant_id=t.tenant_id AND cc.id=t.credit_card_id WHERE ".implode(' AND ',$where)." ORDER BY t.occurred_on DESC,t.id DESC LIMIT 200",$params);
 }
 public function create(int $tenant,array $data):void
 {
  $this->database->execute("INSERT INTO financial_transactions(tenant_id,transaction_type,status,description,amount,occurred_on,due_on,paid_on,category_id,account_id,destination_account_id,credit_card_id,notes,created_by) VALUES(:tenant,:type,:status,:description,:amount,:occurred,:due,:paid,:category,:account,:destination,:card,:notes,:creator)",[
   'tenant'=>$tenant,'type'=>$data['type'],'status'=>$data['status'],'description'=>$data['description'],'amount'=>$data['amount'],'occurred'=>$data['occurred_on'],'due'=>$data['due_on']?:null,'paid'=>$data['paid_on']?:null,'category'=>$data['category_id'],'account'=>$data['account_id'],'destination'=>$data['destination_account_id'],'card'=>$data['credit_card_id'],'notes'=>$data['notes']?:null,'creator'=>$data['created_by']
  ]);
 }
 public function find(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,transaction_type,status,credit_card_id,occurred_on FROM financial_transactions WHERE tenant_id=:t AND uuid=:uuid AND status <> 'cancelled'",['t'=>$tenant,'uuid'=>$uuid]);}
 public function editManual(int $tenant,string $uuid,string $description,string $amount,?string $due):bool
 {
  return $this->database->fetch("UPDATE financial_transactions SET description=:description,amount=:amount,due_on=:due,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:tenant AND uuid=:uuid AND source='manual' AND credit_card_id IS NULL AND status IN ('pending','posted') RETURNING id",['tenant'=>$tenant,'uuid'=>$uuid,'description'=>$description,'amount'=>$amount,'due'=>$due])!==null;
 }
 public function confirm(int $tenant,string $uuid):void{$this->database->execute("UPDATE financial_transactions SET status='posted',paid_on=CASE WHEN credit_card_id IS NULL THEN CURRENT_DATE ELSE NULL END,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid AND status='pending'",['t'=>$tenant,'uuid'=>$uuid]);}
 public function cancel(int $tenant,string $uuid):void{$this->database->execute("UPDATE financial_transactions SET status='cancelled',updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid AND status <> 'cancelled'",['t'=>$tenant,'uuid'=>$uuid]);}
 public function summary(int $tenant):array
 {
  return $this->database->fetchAll("SELECT a.uuid,a.name,a.currency,a.opening_balance,
   a.opening_balance
   + COALESCE((SELECT SUM(CASE WHEN t.transaction_type='income' THEN t.amount WHEN t.transaction_type='expense' THEN -t.amount WHEN t.transaction_type='transfer' AND t.destination_account_id=a.id THEN t.amount WHEN t.transaction_type='transfer' AND t.account_id=a.id THEN -t.amount ELSE 0 END) FROM financial_transactions t WHERE t.tenant_id=a.tenant_id AND (t.account_id=a.id OR t.destination_account_id=a.id) AND t.status='posted' AND (a.opening_balance_date IS NULL OR COALESCE(t.paid_on,t.occurred_on)>=a.opening_balance_date)),0)
   - COALESCE((SELECT SUM(p.amount) FROM credit_card_invoice_payments p WHERE p.tenant_id=a.tenant_id AND p.account_id=a.id AND p.status='posted' AND (a.opening_balance_date IS NULL OR p.paid_on>=a.opening_balance_date)),0) AS current_balance
   FROM bank_accounts a WHERE a.tenant_id=:t AND a.active=TRUE ORDER BY a.name",['t'=>$tenant]);
 }
 public function category(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,category_type FROM categories WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function account(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,currency FROM bank_accounts WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function cardById(int $tenant,int $id):?array{return $this->database->fetch("SELECT id,closing_day,due_day FROM credit_cards WHERE tenant_id=:t AND id=:id",['t'=>$tenant,'id'=>$id]);}
 public function card(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,closing_day,due_day FROM credit_cards WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
}
