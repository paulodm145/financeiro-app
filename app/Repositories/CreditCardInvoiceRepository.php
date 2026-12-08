<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class CreditCardInvoiceRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function cardPurchases(int $tenant):array
 {
  return $this->database->fetchAll("SELECT DISTINCT t.credit_card_id,t.occurred_on,c.closing_day,c.due_day FROM financial_transactions t JOIN credit_cards c ON c.tenant_id=t.tenant_id AND c.id=t.credit_card_id WHERE t.tenant_id=:t AND t.transaction_type='expense' AND t.credit_card_id IS NOT NULL AND t.status='posted' ORDER BY t.occurred_on",['t'=>$tenant]);
 }
 public function ensureInvoice(int $tenant,int $card,array $cycle):void
 {
  $this->database->execute("INSERT INTO credit_card_invoices(tenant_id,credit_card_id,period_start,period_end,closing_on,due_on) VALUES(:t,:card,:start,:end,:closing,:due) ON CONFLICT(tenant_id,credit_card_id,period_start,period_end) DO NOTHING",['t'=>$tenant,'card'=>$card,'start'=>$cycle['period_start'],'end'=>$cycle['period_end'],'closing'=>$cycle['closing_on'],'due'=>$cycle['due_on']]);
 }
 public function invoiceStatus(int $tenant,int $card,array $cycle):?string
 {
  $r=$this->database->fetch("SELECT status FROM credit_card_invoices WHERE tenant_id=:t AND credit_card_id=:card AND period_start=:start AND period_end=:end",['t'=>$tenant,'card'=>$card,'start'=>$cycle['period_start'],'end'=>$cycle['period_end']]);
  return $r['status']??null;
 }
 public function invoiceStatusForUpdate(int $tenant,int $card,array $cycle):?string
 {
  $r=$this->database->fetch("SELECT status FROM credit_card_invoices WHERE tenant_id=:t AND credit_card_id=:card AND period_start=:start AND period_end=:end FOR UPDATE",['t'=>$tenant,'card'=>$card,'start'=>$cycle['period_start'],'end'=>$cycle['period_end']]);
  return $r['status']??null;
 }
 public function listInvoices(int $tenant):array
 {
  return $this->database->fetchAll("SELECT i.uuid,i.period_start,i.period_end,i.closing_on,i.due_on,i.status,c.name card_name,c.last_four,
   COALESCE((SELECT SUM(t.amount) FROM financial_transactions t WHERE t.tenant_id=i.tenant_id AND t.credit_card_id=i.credit_card_id AND t.transaction_type='expense' AND t.status='posted' AND t.occurred_on BETWEEN i.period_start AND i.period_end),0) AS total_amount,
   COALESCE((SELECT SUM(p.amount) FROM credit_card_invoice_payments p WHERE p.tenant_id=i.tenant_id AND p.invoice_id=i.id AND p.status='posted'),0) AS paid_amount,
   COALESCE((SELECT SUM(t.amount) FROM financial_transactions t WHERE t.tenant_id=i.tenant_id AND t.credit_card_id=i.credit_card_id AND t.transaction_type='expense' AND t.status='posted' AND t.occurred_on BETWEEN i.period_start AND i.period_end),0)-COALESCE((SELECT SUM(p.amount) FROM credit_card_invoice_payments p WHERE p.tenant_id=i.tenant_id AND p.invoice_id=i.id AND p.status='posted'),0) AS outstanding_amount
   FROM credit_card_invoices i JOIN credit_cards c ON c.tenant_id=i.tenant_id AND c.id=i.credit_card_id WHERE i.tenant_id=:t ORDER BY i.due_on DESC,i.id DESC",['t'=>$tenant]);
 }
 public function accounts(int $tenant):array{return $this->database->fetchAll("SELECT uuid,name,currency FROM bank_accounts WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]);}
 public function invoiceForUpdate(int $tenant,string $uuid):?array
 {
  return $this->database->fetch("SELECT i.id,i.status,i.closing_on,
   COALESCE((SELECT SUM(t.amount) FROM financial_transactions t WHERE t.tenant_id=i.tenant_id AND t.credit_card_id=i.credit_card_id AND t.transaction_type='expense' AND t.status='posted' AND t.occurred_on BETWEEN i.period_start AND i.period_end),0) AS total_amount,
   COALESCE((SELECT SUM(p.amount) FROM credit_card_invoice_payments p WHERE p.tenant_id=i.tenant_id AND p.invoice_id=i.id AND p.status='posted'),0) AS paid_amount,
   COALESCE((SELECT SUM(t.amount) FROM financial_transactions t WHERE t.tenant_id=i.tenant_id AND t.credit_card_id=i.credit_card_id AND t.transaction_type='expense' AND t.status='posted' AND t.occurred_on BETWEEN i.period_start AND i.period_end),0)-COALESCE((SELECT SUM(p.amount) FROM credit_card_invoice_payments p WHERE p.tenant_id=i.tenant_id AND p.invoice_id=i.id AND p.status='posted'),0) AS outstanding_amount
   FROM credit_card_invoices i WHERE i.tenant_id=:t AND i.uuid=:uuid FOR UPDATE",['t'=>$tenant,'uuid'=>$uuid]);
 }
 public function close(int $tenant,string $uuid):void{$this->database->execute("UPDATE credit_card_invoices SET status='closed',updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND uuid=:uuid AND status='open'",['t'=>$tenant,'uuid'=>$uuid]);}
 public function addPayment(int $tenant,int $invoice,int $account,string $amount,string $date,?string $notes,?int $user):void
 {
  $this->database->execute("INSERT INTO credit_card_invoice_payments(tenant_id,invoice_id,account_id,amount,paid_on,notes,created_by) VALUES(:t,:invoice,:account,:amount,:date,:notes,:user)",['t'=>$tenant,'invoice'=>$invoice,'account'=>$account,'amount'=>$amount,'date'=>$date,'notes'=>$notes,'user'=>$user]);
 }
 public function markPaidIfSettled(int $tenant,int $invoice):void{$this->database->execute("UPDATE credit_card_invoices i SET status='paid',updated_at=CURRENT_TIMESTAMP WHERE i.tenant_id=:t AND i.id=:id AND COALESCE((SELECT SUM(t.amount) FROM financial_transactions t WHERE t.tenant_id=i.tenant_id AND t.credit_card_id=i.credit_card_id AND t.transaction_type='expense' AND t.status='posted' AND t.occurred_on BETWEEN i.period_start AND i.period_end),0) <= COALESCE((SELECT SUM(p.amount) FROM credit_card_invoice_payments p WHERE p.tenant_id=i.tenant_id AND p.invoice_id=i.id AND p.status='posted'),0)",['t'=>$tenant,'id'=>$invoice]);}
 public function account(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,currency FROM bank_accounts WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function payments(int $tenant,string $invoiceUuid):array
 {
  return $this->database->fetchAll("SELECT p.uuid,p.amount,p.paid_on,a.name account_name FROM credit_card_invoice_payments p JOIN credit_card_invoices i ON i.tenant_id=p.tenant_id AND i.id=p.invoice_id JOIN bank_accounts a ON a.tenant_id=p.tenant_id AND a.id=p.account_id WHERE p.tenant_id=:t AND i.uuid=:uuid AND p.status='posted' ORDER BY p.paid_on DESC,p.id DESC",['t'=>$tenant,'uuid'=>$invoiceUuid]);
 }
}
