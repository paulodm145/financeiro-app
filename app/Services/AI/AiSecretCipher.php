<?php
namespace App\Services\AI;
use App\Core\Env;
final class AiSecretCipher
{
 private ?string $configuredKey;
 public function __construct(?string $keyBase64=null){$this->configuredKey=$keyBase64;}
 public function encrypt(string $plainText):string
 {
  if($plainText==='')throw new \InvalidArgumentException('A chave da API não pode ser vazia.');
  $nonce=random_bytes(12);$tag='';
  $cipher=openssl_encrypt($plainText,'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,$nonce,$tag,'',16);
  if($cipher===false)throw new \RuntimeException('Não foi possível criptografar o segredo.');
  return base64_encode($nonce.$tag.$cipher);
 }
 public function decrypt(string $encoded):string
 {
  $payload=base64_decode($encoded,true);if($payload===false||strlen($payload)<29)throw new \RuntimeException('Segredo criptografado inválido.');
  $nonce=substr($payload,0,12);$tag=substr($payload,12,16);$cipher=substr($payload,28);
  $plain=openssl_decrypt($cipher,'aes-256-gcm',$this->key(),OPENSSL_RAW_DATA,$nonce,$tag,'');
  if($plain===false)throw new \RuntimeException('Não foi possível descriptografar o segredo. Verifique OPENAI_ENCRYPTION_KEY.');
  return $plain;
 }
 private function key():string
 {
  $configured=$this->configuredKey??Env::get('OPENAI_ENCRYPTION_KEY','');
  $decoded=base64_decode(trim((string)$configured),true);
  if($decoded===false||strlen($decoded)!==32)throw new \RuntimeException('Configure OPENAI_ENCRYPTION_KEY como Base64 de 32 bytes no ambiente.');
  return $decoded;
 }
}
