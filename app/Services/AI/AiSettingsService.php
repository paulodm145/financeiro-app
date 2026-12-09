<?php
namespace App\Services\AI;
use App\Repositories\TenantAiSettingsRepository;
use App\Services\ServiceResult;
final class AiSettingsService
{
 private TenantAiSettingsRepository $repo;private AiSecretCipher $cipher;private OpenAIClient $client;private int $tenant;
 public function __construct(?TenantAiSettingsRepository $repo=null,?int $tenant=null,?AiSecretCipher $cipher=null,?OpenAIClient $client=null){$this->repo=$repo??new TenantAiSettingsRepository();$this->tenant=$tenant??0;$this->cipher=$cipher??new AiSecretCipher();$this->client=$client??new OpenAIClient();}
 public function data():array
 {
  $settings=$this->tenant>0?$this->repo->find($this->tenant):null;$usage=$this->tenant>0?$this->repo->todayUsage($this->tenant):['requests'=>0,'input_tokens'=>0,'output_tokens'=>0];
  return ['configured'=>$settings!==null,'provider'=>$settings['provider']??'openai','enabled'=>(bool)($settings['enabled']??false),'model'=>(string)($settings['model']??'gpt-4.1-mini'),'key_last_four'=>(string)($settings['key_last_four']??''),'daily_request_limit'=>(int)($settings['daily_request_limit']??20),'last_tested_at'=>$settings['last_tested_at']??null,'usage'=>$usage];
 }
 public function save(array $input):ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $current=$this->repo->find($this->tenant);$submitted=trim((string)($input['api_key']??''));$model=trim((string)($input['model']??'gpt-4.1-mini'));
  $provider=(string)($input['provider']??'openai');
  if(!in_array($provider,['openai','openrouter'],true))return ServiceResult::fail('invalid_provider','Provedor inválido.');
  if($current!==null&&($current['provider']??'openai')!==$provider&&$submitted==='')return ServiceResult::fail('key_required','Informe uma nova chave ao trocar de provedor.');
  $enabled=filter_var($input['enabled']??false,FILTER_VALIDATE_BOOLEAN);$limit=filter_var($input['daily_request_limit']??20,FILTER_VALIDATE_INT);
  if($model===''||mb_strlen($model)>80||preg_match('~^[A-Za-z0-9._:/-]+$~',$model)!==1)return ServiceResult::fail('invalid_model','Informe um identificador de modelo válido.');
  if($limit===false||$limit<1||$limit>100)return ServiceResult::fail('invalid_limit','O limite diário deve estar entre 1 e 100 solicitações.');
  if($submitted!==''){
   if(strlen($submitted)<20||!str_starts_with($submitted,$provider==='openrouter'?'sk-or-':'sk-')||($provider==='openai'&&str_starts_with($submitted,'sk-or-')))return ServiceResult::fail('invalid_key','A chave informada não parece ser uma chave de API válida.');
   try{$encrypted=$this->cipher->encrypt($submitted);}catch(\Throwable $e){return ServiceResult::fail('encryption_unavailable','Configure OPENAI_ENCRYPTION_KEY no ambiente antes de salvar a chave.');}
   $last=substr($submitted,-4);
  }elseif($current!==null){$encrypted=$current['encrypted_api_key'];$last=$current['key_last_four'];}
  else return ServiceResult::fail('key_required','Informe a chave de API.');
  if($enabled&&$encrypted==='')return ServiceResult::fail('key_required','Configure uma chave antes de habilitar a IA.');
  $this->repo->save($this->tenant,['provider'=>$provider,'encrypted_api_key'=>$encrypted,'key_last_four'=>$last,'model'=>$model,'enabled'=>$enabled,'daily_request_limit'=>$limit]);
  return ServiceResult::ok();
 }
 public function testConnection():ServiceResult
 {
  if($this->tenant<1)return ServiceResult::fail('tenant_required','Selecione uma conta.');
  $settings=$this->repo->find($this->tenant);if(!$settings)return ServiceResult::fail('key_required','Configure a chave de API primeiro.');
  try{$key=$this->cipher->decrypt((string)$settings['encrypted_api_key']);$this->client->testConnection($key,(string)$settings['model'],(string)$settings['provider']);$this->repo->markTested($this->tenant);return ServiceResult::ok();}
  catch(\Throwable $e){return ServiceResult::fail('connection_failed',$e->getMessage());}
 }
}
