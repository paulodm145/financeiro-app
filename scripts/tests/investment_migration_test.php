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
 $positionId=(new App\Repositories\InvestmentRepository($db))->createPosition($a,$assetId,['custodian'=>'Corretora A','units'=>'2.5','average_cost'=>'100.125','current_price'=>'120.25','as_of_date'=>'2026-12-07','notes'=>null],null);
 assertSame('250.3125',(string)$db->fetch("SELECT cost_basis FROM investment_positions WHERE id=:id",['id'=>$positionId])['cost_basis']);
 assertSame('300.6250',(string)$db->fetch("SELECT market_value FROM investment_positions WHERE id=:id",['id'=>$positionId])['market_value']);
 assertSame(1,(int)$db->fetch("SELECT COUNT(*) total FROM investment_valuations WHERE tenant_id=:t AND position_id=:id",['t'=>$a,'id'=>$positionId])['total']);
 $investmentRepo=new App\\Repositories\\InvestmentRepository($db);$investmentRepo->updatePosition($a,$positionId,['units'=>'2.5','average_cost'=>'100.125','current_price'=>'130','as_of_date'=>'2026-12-07','notes'=>'Atualização manual'],null);
 assertSame('325.0000',(string)$db->fetch("SELECT market_value FROM investment_positions WHERE id=:id",['id'=>$positionId])['market_value']);
 assertSame(2,(int)$db->fetch("SELECT COUNT(*) total FROM investment_valuations WHERE tenant_id=:t AND position_id=:id",['t'=>$a,'id'=>$positionId])['total'],'cada atualização cria novo snapshot');
 assertThrows(function()use($db,$b,$assetId):void{$db->execute("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'Corretora B',1,1,1,1,1,'2026-12-07')",['t'=>$b,'asset'=>$assetId]);},'posição não pode referenciar ativo de outro tenant');
 assertThrows(function()use($db,$a,$assetId):void{$db->execute("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'Corretora A',0,1,1,0,0,'2026-12-07')",['t'=>$a,'asset'=>$assetId]);},'quantidade deve ser positiva');
 assertThrows(function()use($db,$a,$assetId):void{$db->execute("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date) VALUES(:t,:asset,'corretora a',1,1,1,1,1,'2026-12-07')",['t'=>$a,'asset'=>$assetId]);},'custodiante não deve duplicar por diferença de caixa');
 assertThrows(function()use($db,$a):void{$db->execute("INSERT INTO investment_assets(tenant_id,name,ticker,asset_type,currency) VALUES(:t,'Outro nome','TEST3','stock','BRL')",['t'=>$a]);},'ticker deve ser único por tenant e moeda');
});
