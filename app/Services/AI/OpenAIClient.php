<?php
namespace App\Services\AI;
use App\Core\Env;
use App\Http\Client\HttpClient;
use App\Http\Client\Transport;

final class OpenAIClient
{
 public function __construct(private ?Transport $http=null) {}
 public function testConnection(string $apiKey,?string $model=null,string $provider='openai'):void
 {
  if($provider==='openrouter')$this->request('GET','/key',$apiKey,null,$provider);
  $response=$this->request('GET','/models',$apiKey,null,$provider);
  if($model!==null){$available=false;foreach(($response['data']??[]) as $item){if(($item['id']??'')===$model){$available=true;break;}}if(!$available)throw new \RuntimeException('O modelo configurado não está disponível para esta chave de API.');}
 }
 public function respond(string $apiKey,string $model,array $input,array $format,int $maxOutputTokens=300,string $provider='openai'):array
 {
  if($provider==='openrouter'){
   $response=$this->request('POST','/chat/completions',$apiKey,['model'=>$model,'messages'=>$input,'response_format'=>['type'=>'json_schema','json_schema'=>['name'=>$format['name'],'strict'=>true,'schema'=>$format['schema']]],'max_tokens'=>$maxOutputTokens,'provider'=>['require_parameters'=>true]],$provider);
   $choice=$response['choices'][0]??[];
   $text=$choice['message']['content']??null;
   if(($choice['finish_reason']??'')!=='stop'||!is_string($text)||$text==='')throw new \RuntimeException('Resposta incompleta do OpenRouter.');
   return ['text'=>$text,'usage'=>['input_tokens'=>$response['usage']['prompt_tokens']??0,'output_tokens'=>$response['usage']['completion_tokens']??0]];
  }
  $response=$this->request('POST','/responses',$apiKey,['model'=>$model,'input'=>$input,'text'=>['format'=>$format],'max_output_tokens'=>$maxOutputTokens]);
  if(($response['status']??'')!=='completed')throw new \RuntimeException('A resposta da IA não foi concluída.');
  $text='';
  foreach(($response['output']??[]) as $item){
   if(($item['type']??'')!=='message')continue;
   foreach(($item['content']??[]) as $part){
    if(($part['type']??'')==='refusal')throw new \RuntimeException('A IA recusou a solicitação.');
    if(($part['type']??'')==='output_text')$text.=(string)($part['text']??'');
   }
  }
  if($text==='')throw new \RuntimeException('A IA não retornou conteúdo utilizável.');
  return ['text'=>$text,'usage'=>$response['usage']??['input_tokens'=>0,'output_tokens'=>0]];
 }
 private function request(string $method,string $path,string $apiKey,?array $payload=null,string $provider='openai'):array
 {
  $base=match($provider){'openai'=>'https://api.openai.com/v1','openrouter'=>'https://openrouter.ai/api/v1',default=>throw new \RuntimeException('Provedor inválido.')};
  $http=$this->http??new HttpClient(max(1,(int)Env::get('HTTP_CONNECT_TIMEOUT','10')),max(5,(int)Env::get('OPENAI_HTTP_TIMEOUT',Env::get('HTTP_TIMEOUT','35'))));
  $response=$http->request($method,$base.$path,['Authorization'=>'Bearer '.$apiKey,'Accept'=>'application/json'],$payload);
  $status=$response->status;
  if($status<200||$status>=300){
   if($status===401)throw new \RuntimeException('A chave da API foi recusada.');
   if($status===429)throw new \RuntimeException('Limite de uso do provedor de IA atingido. Aguarde e tente novamente.');
   if($status>=500)throw new \RuntimeException('O provedor de IA está temporariamente indisponível.');
   throw new \RuntimeException('O provedor de IA recusou a solicitação. Verifique o modelo e os parâmetros.');
  }
  $decoded=$response->json();
  if(!is_array($decoded))throw new \RuntimeException('O provedor de IA retornou uma resposta inválida.');
  return $decoded;
 }
}
