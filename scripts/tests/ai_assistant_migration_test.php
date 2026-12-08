<?php
declare(strict_types=1);
it('protege chaves OpenAI, limita chamadas e registra sugestões por tenant',function():void{
 $db=testDatabase();if($db->driver()!=='pgsql')return;
 $db->pdo()->exec("CREATE TABLE tenants(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE users(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE categories(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,UNIQUE(tenant_id,id),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("CREATE TABLE financial_transactions(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,tenant_id BIGINT NOT NULL,UNIQUE(tenant_id,id),FOREIGN KEY(tenant_id) REFERENCES tenants(id))");
 $db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");$db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");
 $tenants=$db->fetchAll("SELECT id FROM tenants ORDER BY id");$a=(int)$tenants[0]['id'];$b=(int)$tenants[1]['id'];
 runMigrationFixture($db,'020_create_tenant_ai_assistant.pgsql.sql');
 $category=$db->fetch("INSERT INTO categories(tenant_id) VALUES(:t) RETURNING id",['t'=>$a]);$categoryId=(int)$category['id'];
 $transaction=$db->fetch("INSERT INTO financial_transactions(tenant_id) VALUES(:t) RETURNING id",['t'=>$a]);$transactionId=(int)$transaction['id'];
 $key=base64_encode(random_bytes(32));$cipher=new App\Services\AI\AiSecretCipher($key);$encrypted=$cipher->encrypt('sk-test-api-key-123456789');
 assertTrue($encrypted!=='sk-test-api-key-123456789','chave não pode ficar em texto puro');
 assertSame('sk-test-api-key-123456789',$cipher->decrypt($encrypted),'cifra deve permitir recuperar a chave');
 assertThrows(function()use($encrypted):void{(new App\Services\AI\AiSecretCipher(base64_encode(random_bytes(32))))->decrypt($encrypted);},'chave mestra incorreta deve falhar');
 $settings=new App\Repositories\TenantAiSettingsRepository($db);
 $settings->save($a,['encrypted_api_key'=>$encrypted,'key_last_four'=>'6789','model'=>'gpt-6.2-astra','enabled'=>true,'daily_request_limit'=>1]);
 assertSame($encrypted,(string)$settings->find($a)['encrypted_api_key'],'banco armazena apenas o payload cifrado');
 assertTrue($settings->reserveRequest($a,1),'primeira chamada deve ser reservada');
 assertTrue(!$settings->reserveRequest($a,1),'limite diário deve bloquear chamada adicional');
 $settings->addUsage($a,100,25);
 assertSame(100,(int)$settings->todayUsage($a)['input_tokens']);
 $db->execute("INSERT INTO ai_category_suggestions(tenant_id,transaction_id,original_category_id,transaction_context_hash,suggested_category_id,confidence,explanation,model,prompt_version,status) VALUES(:t,:transaction,NULL,:context,:category,0.85,'Sugestão de teste','gpt-6.2-astra','cat-v1','pending')",['t'=>$a,'transaction'=>$transactionId,'context'=>str_repeat('a',64),'category'=>$categoryId]);
 assertThrows(function()use($db,$a,$transactionId,$categoryId):void{$db->execute("INSERT INTO ai_category_suggestions(tenant_id,transaction_id,original_category_id,transaction_context_hash,suggested_category_id,confidence,explanation,model,prompt_version,status) VALUES(:t,:transaction,NULL,:context,:category,0.85,'Outra sugestão','gpt-6.2-astra','cat-v1','pending')",['t'=>$a,'transaction'=>$transactionId,'context'=>str_repeat('a',64),'category'=>$categoryId]);},'deve existir apenas uma sugestão pendente por lançamento');
 assertThrows(function()use($db,$b,$transactionId,$categoryId):void{$db->execute("INSERT INTO ai_category_suggestions(tenant_id,transaction_id,original_category_id,transaction_context_hash,suggested_category_id,confidence,explanation,model,prompt_version,status) VALUES(:t,:transaction,NULL,:context,:category,0.85,'Cross tenant','gpt-6.2-astra','cat-v1','pending')",['t'=>$b,'transaction'=>$transactionId,'context'=>str_repeat('a',64),'category'=>$categoryId]);},'sugestões não podem cruzar tenants');
});
