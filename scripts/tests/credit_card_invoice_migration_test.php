<?php
declare(strict_types=1);
it('cria faturas e pagamentos com integridade entre tenant, cartão e conta',function():void{
 $db=testDatabase();if($db->driver()!=='pgsql')return;
 $db->pdo()->exec("CREATE TABLE tenants(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE users(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE credit_cards(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,UNIQUE(tenant_id,id),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("CREATE TABLE bank_accounts(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,UNIQUE(tenant_id,id),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");\n $db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");
 $tenants=$db->fetchAll("SELECT id FROM tenants ORDER BY id");$a=(int)$tenants[0]['id'];$b=(int)$tenants[1]['id'];
 $db->execute("INSERT INTO credit_cards(tenant_id) VALUES(:t)",['t'=>$a]);$card=(int)$db->fetch("SELECT id FROM credit_cards WHERE tenant_id=:t",['t'=>$a])['id'];
 $db->execute("INSERT INTO bank_accounts(tenant_id) VALUES(:t)",['t'=>$a]);$account=(int)$db->fetch("SELECT id FROM bank_accounts WHERE tenant_id=:t",['t'=>$a])['id'];
 $db->execute("INSERT INTO bank_accounts(tenant_id) VALUES(:t)",['t'=>$b]);$other=(int)$db->fetch("SELECT id FROM bank_accounts WHERE tenant_id=:t",['t'=>$b])['id'];
 runMigrationFixture($db,'016_create_credit_card_invoices.pgsql.sql');
 $db->execute("INSERT INTO credit_card_invoices(tenant_id,credit_card_id,period_start,period_end,closing_on,due_on) VALUES(:t,:c,'2026-05-26','2026-06-25','2026-06-25','2026-07-05')",['t'=>$a,'c'=>$card]);
 $invoice=(int)$db->fetch("SELECT id FROM credit_card_invoices WHERE tenant_id=:t",['t'=>$a])['id'];
 $db->execute("INSERT INTO credit_card_invoice_payments(tenant_id,invoice_id,account_id,amount,paid_on) VALUES(:t,:i,:a,125.50,'2026-07-02')",['t'=>$a,'i'=>$invoice,'a'=>$account]);
 assertThrows(function()use($db,$a,$invoice,$other):void{$db->execute("INSERT INTO credit_card_invoice_payments(tenant_id,invoice_id,account_id,amount,paid_on) VALUES(:t,:i,:a,10,'2026-07-02')",['t'=>$a,'i'=>$invoice,'a'=>$other]);},'pagamento não pode usar conta de outro tenant');
 assertThrows(function()use($db,$a,$card):void{$db->execute("INSERT INTO credit_card_invoices(tenant_id,credit_card_id,period_start,period_end,closing_on,due_on) VALUES(:t,:c,'2026-06-26','2026-06-25','2026-06-25','2026-07-05')",['t'=>$a,'c'=>$card]);},'período da fatura não pode ser invertido');
});
