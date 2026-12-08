<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class InvestmentRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function assets(int $tenant):array{return $this->database->fetchAll("SELECT uuid,name,ticker,asset_type,currency FROM investment_assets WHERE tenant_id=:t AND active=TRUE ORDER BY name",['t'=>$tenant]);}
 public function asset(int $tenant,string $uuid):?array{return $this->database->fetch("SELECT id,name,currency FROM investment_assets WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE",['t'=>$tenant,'uuid'=>$uuid]);}
 public function createAsset(int $tenant,array $data):void{$this->database->execute("INSERT INTO investment_assets(tenant_id,name,ticker,asset_type,currency) VALUES(:t,:name,:ticker,:type,:currency)",['t'=>$tenant,'name'=>$data['name'],'ticker'=>$data['ticker']?:null,'type'=>$data['type'],'currency'=>$data['currency']]);}
 public function createPosition(int $tenant,int $asset,array $data,?int $user):int
 {
  $row=$this->database->fetch("INSERT INTO investment_positions(tenant_id,asset_id,custodian,units,average_cost,current_price,cost_basis,market_value,as_of_date,notes) VALUES(:t,:asset,:custodian,:units, :average,:price,ROUND(CAST(:units_cost AS NUMERIC)*CAST(:average_cost AS NUMERIC),4),ROUND(CAST(:units_market AS NUMERIC)*CAST(:market_price AS NUMERIC),4),:date,:notes) RETURNING id",['t'=>$tenant,'asset'=>$asset,'custodian'=>$data['custodian'],'units'=>$data['units'],'average'=>$data['average_cost'],'price'=>$data['current_price'],'units_cost'=>$data['units'],'average_cost'=>$data['average_cost'],'units_market'=>$data['units'],'market_price'=>$data['current_price'],'date'=>$data['as_of_date'],'notes'=>$data['notes']]);
  $id=(int)$row['id'];$this->snapshot($tenant,$id,$user);return $id;
 }
 public function position(int $tenant,string $uuid,bool $lock=false):?array{return $this->database->fetch("SELECT id,asset_id,custodian FROM investment_positions WHERE tenant_id=:t AND uuid=:uuid AND active=TRUE".($lock?' FOR UPDATE':''),['t'=>$tenant,'uuid'=>$uuid]);}
 public function updatePosition(int $tenant,int $id,array $data,?int $user):void
 {
  $this->database->execute("UPDATE investment_positions SET units=:units,average_cost=:average,current_price=:price,cost_basis=ROUND(CAST(:units_cost AS NUMERIC)*CAST(:average_cost AS NUMERIC),4),market_value=ROUND(CAST(:units_market AS NUMERIC)*CAST(:market_price AS NUMERIC),4),as_of_date=:date,notes=:notes,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND id=:id",['units'=>$data['units'],'average'=>$data['average_cost'],'price'=>$data['current_price'],'units_cost'=>$data['units'],'average_cost'=>$data['average_cost'],'units_market'=>$data['units'],'market_price'=>$data['current_price'],'date'=>$data['as_of_date'],'notes'=>$data['notes'],'t'=>$tenant,'id'=>$id]);
  $this->snapshot($tenant,$id,$user);
 }
 private function snapshot(int $tenant,int $position,?int $user):void
 {
  $this->database->execute("INSERT INTO investment_valuations(tenant_id,position_id,units,average_cost,current_price,cost_basis,market_value,as_of_date,notes,created_by) SELECT tenant_id,id,units,average_cost,current_price,cost_basis,market_value,as_of_date,notes,:user FROM investment_positions WHERE tenant_id=:t AND id=:id",['user'=>$user,'t'=>$tenant,'id'=>$position]);
 }
 public function positions(int $tenant):array
 {
  return $this->database->fetchAll("SELECT p.uuid,p.custodian,p.units,p.average_cost,p.current_price,p.cost_basis,p.market_value,p.market_value-p.cost_basis unrealized_result,p.as_of_date,p.notes,a.name asset_name,a.ticker,a.asset_type,a.currency FROM investment_positions p JOIN investment_assets a ON a.tenant_id=p.tenant_id AND a.id=p.asset_id WHERE p.tenant_id=:t AND p.active=TRUE AND a.active=TRUE ORDER BY a.name,p.custodian LIMIT 200",['t'=>$tenant]);
 }
 public function totals(int $tenant):array
 {
  return $this->database->fetchAll("SELECT a.currency,SUM(p.cost_basis) cost_basis,SUM(p.market_value) market_value,SUM(p.market_value-p.cost_basis) unrealized_result,COUNT(*) positions_count FROM investment_positions p JOIN investment_assets a ON a.tenant_id=p.tenant_id AND a.id=p.asset_id WHERE p.tenant_id=:t AND p.active=TRUE AND a.active=TRUE GROUP BY a.currency ORDER BY a.currency",['t'=>$tenant]);
 }
 public function allocation(int $tenant):array
 {
  return $this->database->fetchAll("SELECT a.currency,a.asset_type,SUM(p.market_value) market_value,COUNT(*) positions_count FROM investment_positions p JOIN investment_assets a ON a.tenant_id=p.tenant_id AND a.id=p.asset_id WHERE p.tenant_id=:t AND p.active=TRUE AND a.active=TRUE GROUP BY a.currency,a.asset_type ORDER BY a.currency,market_value DESC",['t'=>$tenant]);
 }
 public function recentValuations(int $tenant):array
 {
  return $this->database->fetchAll("SELECT v.as_of_date,v.units,v.current_price,v.cost_basis,v.market_value,a.name asset_name,a.currency,p.custodian FROM investment_valuations v JOIN investment_positions p ON p.tenant_id=v.tenant_id AND p.id=v.position_id JOIN investment_assets a ON a.tenant_id=p.tenant_id AND a.id=p.asset_id WHERE v.tenant_id=:t ORDER BY v.as_of_date DESC,v.id DESC LIMIT 30",['t'=>$tenant]);
 }
}
