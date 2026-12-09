<?php
namespace App\Repositories;
use App\Database\Database;
use App\Models\Tenant;
final class TenantAiSettingsRepository extends Repository
{
 protected string $model=Tenant::class;
 public function __construct(?Database $db=null){parent::__construct($db);}
 public function find(int $tenant):?array{return $this->database->fetch("SELECT provider,encrypted_api_key,key_last_four,model,enabled,daily_request_limit,last_tested_at FROM tenant_ai_settings WHERE tenant_id=:t",['t'=>$tenant]);}
 public function save(int $tenant,array $data):void
 {
  $this->database->execute("INSERT INTO tenant_ai_settings(tenant_id,provider,encrypted_api_key,key_last_four,model,enabled,daily_request_limit) VALUES(:t,:provider,:secret,:last,:model,:enabled,:limit) ON CONFLICT(tenant_id) DO UPDATE SET provider=EXCLUDED.provider,encrypted_api_key=EXCLUDED.encrypted_api_key,key_last_four=EXCLUDED.key_last_four,model=EXCLUDED.model,enabled=EXCLUDED.enabled,daily_request_limit=EXCLUDED.daily_request_limit,last_tested_at=CASE WHEN tenant_ai_settings.provider IS DISTINCT FROM EXCLUDED.provider OR tenant_ai_settings.encrypted_api_key IS DISTINCT FROM EXCLUDED.encrypted_api_key OR tenant_ai_settings.model IS DISTINCT FROM EXCLUDED.model THEN NULL ELSE tenant_ai_settings.last_tested_at END,updated_at=CURRENT_TIMESTAMP",['t'=>$tenant,'provider'=>$data['provider'],'secret'=>$data['encrypted_api_key'],'last'=>$data['key_last_four'],'model'=>$data['model'],'enabled'=>$data['enabled'],'limit'=>$data['daily_request_limit']]);
 }
 public function markTested(int $tenant):void{$this->database->execute("UPDATE tenant_ai_settings SET last_tested_at=CURRENT_TIMESTAMP,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t",['t'=>$tenant]);}
 public function reserveRequest(int $tenant,int $limit):bool
 {
  $row=$this->database->fetch("INSERT INTO ai_usage_daily(tenant_id,usage_date,requests) VALUES(:t,CURRENT_DATE,1) ON CONFLICT(tenant_id,usage_date) DO UPDATE SET requests=ai_usage_daily.requests+1,updated_at=CURRENT_TIMESTAMP WHERE ai_usage_daily.requests < :limit RETURNING requests",['t'=>$tenant,'limit'=>$limit]);
  return $row!==null;
 }
 public function addUsage(int $tenant,int $inputTokens,int $outputTokens):void
 {
  $this->database->execute("UPDATE ai_usage_daily SET input_tokens=input_tokens+:input,output_tokens=output_tokens+:output,updated_at=CURRENT_TIMESTAMP WHERE tenant_id=:t AND usage_date=CURRENT_DATE",['input'=>max(0,$inputTokens),'output'=>max(0,$outputTokens),'t'=>$tenant]);
 }
 public function todayUsage(int $tenant):array
 {
  return $this->database->fetch("SELECT requests,input_tokens,output_tokens FROM ai_usage_daily WHERE tenant_id=:t AND usage_date=CURRENT_DATE",['t'=>$tenant])??['requests'=>0,'input_tokens'=>0,'output_tokens'=>0];
 }
}
