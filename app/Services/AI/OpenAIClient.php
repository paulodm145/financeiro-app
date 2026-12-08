<?php
namespace App\Services\AI;
use App\Core\Env;
final class OpenAIClient
{
 public function testConnection(string $apiKey,?string $model=null):void
 {
  $response=$this->request('GET','/models',$apiKey);
  if($model!==null){$available=false;foreach(($response['data']??[]) as $item){if(($item['id']??'')===$model){$available=true;break;}}if(!$available)throw new \\RuntimeException('O modelo configurado não está disponível para esta chave de API.');}
 }
 public function respond(string $apiKey,string $model,array $input,array $format,int $maxOutputTokens=300):array
 {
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
 private function request(string $method,string $path,string $apiKey,?array $payload=null):array
 {
  if(!function_exists('curl_init'))throw new \RuntimeException('A extensão cURL do PHP é necessária para a integração OpenAI.');
  $url='https://api.openai.com/v1'.$path;$handle=curl_init($url);
  $headers=['Authorization: Bearer '.$apiKey,'Accept: application/json'];
  if($payload!==null)$headers[]='Content-Type: application/json';
  $options=[
   CURLOPT_RETURNTRANSFER=>true,CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,
   CURLOPT_CONNECTTIMEOUT=>max(1,(int)Env::get('HTTP_CONNECT_TIMEOUT','10')),
   CURLOPT_TIMEOUT=>max(5,(int)Env::get('OPENAI_HTTP_TIMEOUT',Env::get('HTTP_TIMEOUT','35'))),
   CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,
   CURLOPT_USERAGENT=>trim((string)Env::get('APP_NAME','Financeiro')).'/OpenAI-Integration'
  ];
  if($payload!==null){$json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);if($json===false)throw new \RuntimeException('Não foi possível preparar a solicitação da IA.');$options[CURLOPT_POSTFIELDS]=$json;}
  curl_setopt_array($handle,$options);$body=curl_exec($handle);$status=(int)curl_getinfo($handle,CURLINFO_HTTP_CODE);$error=curl_error($handle);curl_close($handle);
  if($body===false)throw new \RuntimeException($error!==''?'Falha de comunicação com a OpenAI.':'A solicitação à OpenAI falhou.');
  $decoded=json_decode((string)$body,true);
  if($status<200||$status>=300){
   if($status===401)throw new \RuntimeException('A chave da API OpenAI foi recusada.');
   if($status===429)throw new \RuntimeException('Limite de uso da OpenAI atingido. Aguarde e tente novamente.');
   if($status>=500)throw new \RuntimeException('A OpenAI está temporariamente indisponível.');
   throw new \RuntimeException('A OpenAI recusou a solicitação. Verifique o modelo e os parâmetros.');
  }
  if(!is_array($decoded))throw new \RuntimeException('A OpenAI retornou uma resposta inválida.');
  return $decoded;
 }
}
