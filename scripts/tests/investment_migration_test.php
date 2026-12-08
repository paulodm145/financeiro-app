<?php
declare(strict_types=1);
it('cria posições e histórico de avaliações isolados por tenant',function():void{
 $db=testDatabase();if($db->driver()!=='pgsql')return;
 $db->pdo()->exec("CREATE TABLE tenants(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("CREATE TABLE users(id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY)");
 $db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");$db->pdo()->exec("INSERT INTO tenants DEFAULT VALUES");
 $tenants=$db->fetchAll("SELECT id FROM tenants ORDER BY id");$a=(int)$tenants[0]['id'];$b=(int)$tenants[1]['id'];
 runMigrationFixture($db,'019_create_investment_portfolio.pgsql.sql');
 $asset=$db->fetch("INSERT INTO investment_assets(tenant_id,name,ticker,asset_type,currency) VALUES(:t,'Ação teste','TEST3','stock','BRL') RETURNING id",['t'=>$a]);$assetId=(int)$asset['id'];
 $position=$db->fetch("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'Corretora A',2.5,100.125,120.25,ROUND(2.5*100.125,4),ROUND(2.5*120.25,4),'2026-12-07') RETURNING id",['t'=>$a,'asset'=>$assetId]);$positionId=(int)$position['id'];
 assertSame('250.3125',(string)$db->fetch("SELECT cost_basis FROM investment_positions WHERE id=:id",['id'=>$positionId])['cost_basis']);
 assertSame('300.6250',(string)$db->fetch("SELECT market_value FROM investment_positions WHERE id=:id",['id'=>$positionId])['market_value']);
 $db->execute("INSERT INTO investment_valuations(tenant_id,position_id,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:id,2.5,100.125,120.25,250.3125,300.6250,'2026-12-07')",['t'=>$a,'id'=>$positionId]);
 assertSame(1,(int)$db->fetch("SELECT COUNT(*) total FROM investment_valuations WHERE tenant_id=:t AND position_id=:id",['t'=>$a,'id'=>$positionId])['total']);
 assertThrows(function()use($db,$b,$assetId):void{$db->execute("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'Corretora B',1,1,1,1,1,'2026-12-07')",['t'=>$b,'asset'=>$assetId]);},'posição não pode referenciar ativo de outro tenant');
 assertThrows(function()use($db,$a,$assetId):void{$db->execute("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'Corretora A',0,1,1,0,0,'2026-12-07')",['t'=>$a,'asset'=>$assetId]);},'quantidade deve ser positiva');
 assertThrows(function()use($db,$a,$assetId):void{$db->execute("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'corretora a',1,1,1,1,1,'2026-12-07')",['t'=>$a,'asset'=>$assetId]);},'custodiante não deve duplicar por diferença de caixa');
 assertThrows(function()use($db,$a):void{$db->execute("INSERT INTO investment_assets(tenant_id,name,ticker,asset_type,currency) VALUES(:t,'Outro nome','TEST3','stock','BRL')",['t'=>$a]);},'ticker deve ser único por tenant e moeda');
});
