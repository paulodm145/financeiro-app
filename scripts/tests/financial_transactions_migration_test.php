<?php
declare(strict_types=1);
echo "\nFinancialTransactions migration\n";
it('garante isolamento por tenant, estrutura de tipos e cálculo de saldos', function (): void {
 $db=testDatabase();if($db->driver()!=='pgsql')return;
 $db->pdo()->exec("CREATE TABLE tenants(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,uuid UUID NOT NULL DEFAULT gen_random_uuid() UNIQUE,name VARCHAR(160) NOT NULL)");
 $db->pdo()->exec("CREATE TABLE users(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE categories(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,uuid UUID NOT NULL DEFAULT gen_random_uuid(),name VARCHAR(100) NOT NULL,category_type VARCHAR(20) NOT NULL,active BOOLEAN NOT NULL DEFAULT TRUE,UNIQUE(tenant_id,id),UNIQUE(tenant_id,uuid),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("CREATE TABLE bank_accounts(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,uuid UUID NOT NULL DEFAULT gen_random_uuid(),name VARCHAR(120) NOT NULL,currency CHAR(3) NOT NULL DEFAULT 'BRL',opening_balance NUMERIC(19,4) NOT NULL DEFAULT 0,opening_balance_date DATE NULL,active BOOLEAN NOT NULL DEFAULT TRUE,UNIQUE(tenant_id,id),UNIQUE(tenant_id,uuid),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("CREATE TABLE credit_cards(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,uuid UUID NOT NULL DEFAULT gen_random_uuid(),name VARCHAR(120) NOT NULL,active BOOLEAN NOT NULL DEFAULT TRUE,UNIQUE(tenant_id,id),UNIQUE(tenant_id,uuid),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("INSERT INTO tenants(name) VALUES('A'),('B')");
 $ids=$db->fetchAll("SELECT id FROM tenants ORDER BY id");$a=(int)$ids[0]['id'];$b=(int)$ids[1]['id'];
 $db->execute("INSERT INTO categories(tenant_id,name,category_type) VALUES(:t,'Receita','income'),(:t,'Despesa','expense')",['t'=>$a]);
 $cat=$db->fetchAll("SELECT id FROM categories WHERE tenant_id=:t ORDER BY id",['t'=>$a]);
 $db->execute("INSERT INTO bank_accounts(tenant_id,name,opening_balance) VALUES(:t,'Conta A',100),(:t,'Conta B',0)",['t'=>$a]);
 $accounts=$db->fetchAll("SELECT id FROM bank_accounts WHERE tenant_id=:t ORDER BY id",['t'=>$a]);$one=(int)$accounts[0]['id'];$two=(int)$accounts[1]['id'];
 $db->execute("INSERT INTO bank_accounts(tenant_id,name) VALUES(:t,'Conta de outro tenant')",['t'=>$b]);
 $other=(int)$db->fetch("SELECT id FROM bank_accounts WHERE tenant_id=:t",['t'=>$b])['id'];
 runMigrationFixture($db,'015_create_financial_transactions.pgsql.sql');
 $db->execute("INSERT INTO financial_transactions(tenant_id,transaction_type,description,amount,occurred_on,category_id,account_id) VALUES(:t,'income','Recebimento',20,'2026-01-02',:c,:a)",['t'=>$a,'c'=>(int)$cat[0]['id'],'a'=>$one]);
 $db->execute("INSERT INTO financial_transactions(tenant_id,transaction_type,description,amount,occurred_on,category_id,account_id) VALUES(:t,'expense','Mercado',10,'2026-01-03',:c,:a)",['t'=>$a,'c'=>(int)$cat[1]['id'],'a'=>$one]);
 $db->execute("INSERT INTO financial_transactions(tenant_id,transaction_type,description,amount,occurred_on,account_id,destination_account_id) VALUES(:t,'transfer','Entre contas',15,'2026-01-04',:a,:d)",['t'=>$a,'a'=>$one,'d'=>$two]);
 assertThrows(function()use($db,$a,$other,$cat):void{$db->execute("INSERT INTO financial_transactions(tenant_id,transaction_type,description,amount,occurred_on,category_id,account_id) VALUES(:t,'income','Tenant errado',5,'2026-01-05',:c,:a)",['t'=>$a,'c'=>(int)$cat[0]['id'],'a'=>$other]);},'FK composta não pode aceitar conta de outro tenant');
 assertThrows(function()use($db,$a,$one):void{$db->execute("INSERT INTO financial_transactions(tenant_id,transaction_type,description,amount,occurred_on,account_id,destination_account_id) VALUES(:t,'transfer','Transferência inválida',5,'2026-01-05',:a,:a)",['t'=>$a,'a'=>$one]);},'transferência não pode ter mesma origem e destino');
 $repo=new App\Repositories\FinancialTransactionRepository($db);$balances=$repo->summary($a);
 assertSame('95.0000',(string)$balances[0]['current_balance'],'saldo da origem deve refletir receita, despesa e transferência');
 assertSame('15.0000',(string)$balances[1]['current_balance'],'saldo de destino deve receber transferência sem criar receita');
});
