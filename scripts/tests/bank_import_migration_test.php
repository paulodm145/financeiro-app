<?php
declare(strict_types=1);
it('preserva a conta original, revisa importados e impede IDs externos repetidos',function():void{
 $db=testDatabase();if($db->driver()!=='pgsql')return;
 $db->pdo()->exec("CREATE TABLE tenants(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE users(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE bank_accounts(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,UNIQUE(tenant_id,id),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("CREATE TABLE financial_transactions(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,account_id BIGINT NULL,status VARCHAR(20) NOT NULL DEFAULT 'posted')");
 $db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");$db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");
 $tenants=$db->fetchAll("SELECT id FROM tenants ORDER BY id");$a=(int)$tenants[0]['id'];$b=(int)$tenants[1]['id'];
 $db->execute("INSERT INTO bank_accounts(tenant_id) VALUES(:t)",['t'=>$a]);$db->execute("INSERT INTO bank_accounts(tenant_id) VALUES(:t)",['t'=>$a]);
 $accounts=$db->fetchAll("SELECT id FROM bank_accounts WHERE tenant_id=:t ORDER BY id",['t'=>$a]);$account=(int)$accounts[0]['id'];$otherAccount=(int)$accounts[1]['id'];
 runMigrationFixture($db,'017_create_bank_imports.pgsql.sql');
 $batch=$db->fetch("INSERT INTO bank_import_batches(tenant_id,account_id,file_sha256,original_filename,file_size,file_format,row_count,ready_count) VALUES(:t,:a,:hash,'extrato.ofx',100,'ofx',1,1) RETURNING id",['t'=>$a,'a'=>$account,'hash'=>str_repeat('a',64)]);
 $batchId=(int)$batch['id'];
 $db->execute("INSERT INTO financial_transactions(tenant_id,account_id,source,external_id,import_batch_id) VALUES(:t,:a,'import','FIT-1',:batch)",['t'=>$a,'a'=>$account,'batch'=>$batchId]);
 runMigrationFixture($db,'018_add_transaction_reconciliation.pgsql.sql');
 $imported=$db->fetch("SELECT import_account_id,reconciliation_status FROM financial_transactions WHERE tenant_id=:t AND external_id='FIT-1'",['t'=>$a]);
 assertSame((string)$account,(string)$imported['import_account_id'],'migração preserva a conta original do extrato');
 assertSame('pending',(string)$imported['reconciliation_status'],'importados existentes entram na fila de revisão');
 $db->execute("INSERT INTO financial_transactions(tenant_id,account_id) VALUES(:t,:a)",['t'=>$a,'a'=>$account]);
 assertSame('not_applicable',(string)$db->fetch("SELECT reconciliation_status FROM financial_transactions WHERE tenant_id=:t AND source='manual'",['t'=>$a])['reconciliation_status'],'lançamentos manuais não entram na fila de conciliação');
 $transaction=(int)$db->fetch("SELECT id FROM financial_transactions WHERE tenant_id=:t AND external_id='FIT-1'",['t'=>$a])['id'];
 $db->execute("INSERT INTO bank_import_rows(tenant_id,batch_id,row_number,external_id,transaction_type,occurred_on,amount,description,raw_data,status,result_transaction_id) VALUES(:t,:batch,1,'FIT-1','expense','2026-12-05',10,'Mercado','{}','imported',:transaction)",['t'=>$a,'batch'=>$batchId,'transaction'=>$transaction]);
 assertThrows(function()use($db,$a,$otherAccount,$account,$batchId):void{$db->execute("INSERT INTO financial_transactions(tenant_id,account_id,source,external_id,import_batch_id,import_account_id,reconciliation_status) VALUES(:t,:other,'import','FIT-1',:batch,:original,'pending')",['t'=>$a,'other'=>$otherAccount,'original'=>$account,'batch'=>$batchId]);},'ID externo continua único mesmo se a conta contábil for alterada');
 assertThrows(function()use($db,$b,$account):void{$db->execute("INSERT INTO bank_import_batches(tenant_id,account_id,file_sha256,original_filename,file_size,file_format) VALUES(:t,:a,:hash,'errado.csv',10,'csv')",['t'=>$b,'a'=>$account,'hash'=>str_repeat('b',64)]);},'lote não pode apontar para conta de outro tenant');
 assertThrows(function()use($db,$a,$account):void{$db->execute("INSERT INTO bank_import_batches(tenant_id,account_id,file_sha256,original_filename,file_size,file_format) VALUES(:t,:a,:hash,'repetido.ofx',100,'ofx')",['t'=>$a,'a'=>$account,'hash'=>str_repeat('a',64)]);},'mesmo arquivo não pode gerar dois lotes para a mesma conta');
});
