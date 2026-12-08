<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class FinanceReportRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function currencies(int $tenant):array
 {
  return $this->database->fetchAll("SELECT DISTINCT currency FROM (SELECT COALESCE(a.currency,'BRL') currency FROM financial_transactions t LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id WHERE t.tenant_id=:transaction_tenant AND t.status='posted' AND t.transaction_type IN ('income','expense') UNION SELECT currency FROM bank_accounts WHERE tenant_id=:account_tenant AND active=TRUE) currencies ORDER BY currency",['transaction_tenant'=>$tenant,'account_tenant'=>$tenant]);
 }
 public function summary(int $tenant,string $start,string $end,string $currency):array
 {
  return $this->database->fetch("SELECT COALESCE(SUM(CASE WHEN t.transaction_type='income' THEN t.amount ELSE 0 END),0) income,COALESCE(SUM(CASE WHEN t.transaction_type='expense' THEN t.amount ELSE 0 END),0) expense,COALESCE(SUM(CASE WHEN t.transaction_type='income' THEN t.amount ELSE 0 END),0)-COALESCE(SUM(CASE WHEN t.transaction_type='expense' THEN t.amount ELSE 0 END),0) net FROM financial_transactions t LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id WHERE t.tenant_id=:t AND t.status='posted' AND t.transaction_type IN ('income','expense') AND t.occurred_on BETWEEN :start AND :end AND COALESCE(a.currency,'BRL')=:currency",['t'=>$tenant,'start'=>$start,'end'=>$end,'currency'=>$currency])??['income'=>0,'expense'=>0,'net'=>0];
 }
 public function categories(int $tenant,string $start,string $end,string $currency):array
 {
  return $this->database->fetchAll("SELECT t.transaction_type,COALESCE(c.name,'Sem categoria') category_name,SUM(t.amount) total,COUNT(*) transaction_count FROM financial_transactions t LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id LEFT JOIN categories c ON c.tenant_id=t.tenant_id AND c.id=t.category_id WHERE t.tenant_id=:t AND t.status='posted' AND t.transaction_type IN ('income','expense') AND t.occurred_on BETWEEN :start AND :end AND COALESCE(a.currency,'BRL')=:currency GROUP BY t.transaction_type,c.name ORDER BY t.transaction_type,total DESC",['t'=>$tenant,'start'=>$start,'end'=>$end,'currency'=>$currency]);
 }
 public function trend(int $tenant,string $start,string $end,string $currency):array
 {
  return $this->database->fetchAll("SELECT TO_CHAR(DATE_TRUNC('month',t.occurred_on),'YYYY-MM') month,COALESCE(SUM(CASE WHEN t.transaction_type='income' THEN t.amount ELSE 0 END),0) income,COALESCE(SUM(CASE WHEN t.transaction_type='expense' THEN t.amount ELSE 0 END),0) expense FROM financial_transactions t LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id WHERE t.tenant_id=:t AND t.status='posted' AND t.transaction_type IN ('income','expense') AND t.occurred_on BETWEEN :start AND :end AND COALESCE(a.currency,'BRL')=:currency GROUP BY DATE_TRUNC('month',t.occurred_on) ORDER BY DATE_TRUNC('month',t.occurred_on)",['t'=>$tenant,'start'=>$start,'end'=>$end,'currency'=>$currency]);
 }
 public function transactions(int $tenant,string $start,string $end,string $currency):array
 {
  return $this->database->fetchAll("SELECT t.uuid,t.transaction_type,t.description,t.amount,t.occurred_on,c.name category_name,a.name account_name,cc.name card_name FROM financial_transactions t LEFT JOIN bank_accounts a ON a.tenant_id=t.tenant_id AND a.id=t.account_id LEFT JOIN categories c ON c.tenant_id=t.tenant_id AND c.id=t.category_id LEFT JOIN credit_cards cc ON cc.tenant_id=t.tenant_id AND cc.id=t.credit_card_id WHERE t.tenant_id=:t AND t.status='posted' AND t.transaction_type IN ('income','expense') AND t.occurred_on BETWEEN :start AND :end AND COALESCE(a.currency,'BRL')=:currency ORDER BY t.occurred_on DESC,t.id DESC LIMIT 100",['t'=>$tenant,'start'=>$start,'end'=>$end,'currency'=>$currency]);
 }
}
