<?php
namespace App\Services\Finance;
final class BankStatementParser
{
 public function parse(string $content,string $format):array
 {
  if($content==='')return ['rows'=>[],'error'=>'O arquivo está vazio.'];
  $content=$this->utf8($content);
  if($format==='ofx')return $this->parseOfx($content);
  if($format==='csv')return $this->parseCsv($content);
  return ['rows'=>[],'error'=>'Formato não suportado.'];
 }
 private function parseCsv(string $content):array
 {
  $firstLine=strtok($content,"\r\n")?:$content;
  $delimiters=[';'=>substr_count($firstLine,';'),','=>substr_count($firstLine,','),"\t"=>substr_count($firstLine,"\t")];
  arsort($delimiters);$delimiter=(string)array_key_first($delimiters);
  $stream=fopen('php://temp','r+');fwrite($stream,$content);rewind($stream);
  $headers=fgetcsv($stream,0,$delimiter,'"','\\');if(!is_array($headers)||count($headers)<2){fclose($stream);return ['rows'=>[],'error'=>'Não foi possível identificar o cabeçalho do CSV.'];}
  $map=[];foreach($headers as $index=>$header){$normalized=$this->normalizeHeader((string)$header);$field=$this->headerField($normalized);if($field!==null&&!isset($map[$field]))$map[$field]=$index;}
  foreach(['date','description','amount'] as $required){if(!isset($map[$required])){fclose($stream);return ['rows'=>[],'error'=>'O CSV precisa ter colunas de data, descrição e valor.'];}}
  $rows=[];$line=1;
  while(($values=fgetcsv($stream,0,$delimiter,'"','\\'))!==false){$line++;if($values===[null]||$values===[])continue;$raw=[];foreach($headers as $i=>$header)$raw[(string)$header]=$values[$i]??'';$date=$this->parseDate((string)($values[$map['date']]??''));$description=trim((string)($values[$map['description']]??''));$money=$this->parseMoney((string)($values[$map['amount']]??''));$external=isset($map['external_id'])?trim((string)($values[$map['external_id']]??'')):'';$normalized=$this->normalizedRow($line,$date,$description,$money,$external,$raw);$kind=isset($map['kind'])?$this->normalizeHeader((string)($values[$map['kind']]??'')):'';if(in_array($kind,['transfer','xfer','transferencia','transferencias'],true)){$normalized['status']='invalid';$normalized['error_message']='Transferência deve ser cadastrada entre contas próprias, manualmente.';}$rows[]=$normalized;}
  fclose($stream);return ['rows'=>$rows,'error'=>null];
 }
 private function parseOfx(string $content):array
 {
  preg_match_all('/<STMTTRN\b[^>]*>(.*?)(?=<STMTTRN\b|<\/BANKTRANLIST>|<\/STMTRS>)/is',$content,$matches);
  if(empty($matches[1]))return ['rows'=>[],'error'=>'Nenhuma transação STMTTRN foi encontrada no OFX.'];
  $rows=[];$line=0;
  foreach($matches[1] as $block){$line++;$date=$this->parseDate($this->tag($block,'DTPOSTED'));$description=trim($this->tag($block,'NAME'))?:trim($this->tag($block,'MEMO'));$money=$this->parseMoney($this->tag($block,'TRNAMT'));$external=trim($this->tag($block,'FITID'));$raw=['TRNTYPE'=>$this->tag($block,'TRNTYPE'),'DTPOSTED'=>$this->tag($block,'DTPOSTED'),'TRNAMT'=>$this->tag($block,'TRNAMT'),'FITID'=>$external,'NAME'=>$this->tag($block,'NAME'),'MEMO'=>$this->tag($block,'MEMO')];$normalized=$this->normalizedRow($line,$date,$description,$money,$external,$raw);if(in_array(strtoupper($raw['TRNTYPE']),['XFER','TRANSFER','TRANSFERENCIA'],true)){$normalized['status']='invalid';$normalized['error_message']='Transferência deve ser cadastrada entre contas próprias, manualmente.';}$rows[]=$normalized;}
  return ['rows'=>$rows,'error'=>null];
 }
 private function normalizedRow(int $line,?string $date,string $description,?array $money,string $external,array $raw):array
 {
  $error=null;if($date===null)$error='Data inválida.';elseif($description==='')$error='Descrição vazia.';elseif(mb_strlen($description)>180)$error='Descrição maior que 180 caracteres.';elseif($money===null)$error='Valor inválido.';elseif(preg_match('/^0(?:\.0{1,4})?$/',$money['amount'])===1)$error='Valor não pode ser zero.';elseif(mb_strlen($external)>180)$error='Identificador externo muito longo.';
  return ['row_number'=>$line,'status'=>$error===null?'ready':'invalid','error_message'=>$error,'transaction_type'=>$money===null?null:($money['negative']?'expense':'income'),'occurred_on'=>$date,'amount'=>$money['amount']??null,'description'=>$description===''?null:$description,'external_id'=>$external===''?null:$external,'raw_data'=>$raw];
 }
 private function parseDate(string $value):?string
 {
  $value=trim($value);if(preg_match('/^(\d{4}-\d{2}-\d{2})/',$value,$iso))$value=$iso[1];if(preg_match('/^(\d{4})(\d{2})(\d{2})/',$value,$m))$value=$m[1].'-'.$m[2].'-'.$m[3];
  foreach(['!Y-m-d','!d/m/Y','!d-m-Y','!Y/m/d'] as $format){$date=\DateTimeImmutable::createFromFormat($format,$value);if($date&&$date->format(substr($format,1))===$value)return $date->format('Y-m-d');}
  return null;
 }
 private function parseMoney(string $value):?array
 {
  $value=trim($value);if($value==='')return null;$negative=str_contains($value,'-')||preg_match('/^\(.*\)$/',$value)===1;
  $value=str_replace(['R$','r$',' ','(',')',"'"],'',$value);$value=preg_replace('/[^0-9,.]/','',$value);
  if($value==='')return null;
  if(substr_count($value,'.')>1&&!str_contains($value,',')){if(preg_match('/^\d{1,3}(?:\.\d{3})+$/',$value)!==1)return null;$value=str_replace('.','',$value);}
  if(substr_count($value,',')>1&&!str_contains($value,'.')){if(preg_match('/^\d{1,3}(?:,\d{3})+$/',$value)!==1)return null;$value=str_replace(',','',$value);}
  if(str_contains($value,',')&&str_contains($value,'.')){if(strrpos($value,',')>strrpos($value,'.')){$value=str_replace('.','',$value);$value=str_replace(',','.',$value);}else{$value=str_replace(',','',$value);}}
  elseif(str_contains($value,','))$value=str_replace(',','.',$value);
  if(!preg_match('/^\d{1,15}(?:\.\d{1,4})?$/',$value))return null;
  $value=ltrim($value,'0');if($value===''||$value[0]==='.')$value='0'.$value;
  return ['amount'=>$value,'negative'=>$negative];
 }
 private function tag(string $block,string $tag):string
 {
  if(preg_match('/<'.preg_quote($tag,'/').'>\s*([^<\r\n]*)/i',$block,$match))return html_entity_decode(trim($match[1]),ENT_QUOTES|ENT_XML1,'UTF-8');return '';
 }
 private function normalizeHeader(string $header):string
 {
  $header=preg_replace('/^\\xEF\\xBB\\xBF/','',$header);$header=mb_strtolower(trim($header));$ascii=iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$header);$header=$ascii!==false?$ascii:$header;return preg_replace('/[^a-z0-9]+/','_',$header)??$header;
 }
 private function headerField(string $header):?string
 {
  $aliases=[
   'date'=>['date','data','dtposted','data_lancamento','data_de_lancamento','lancamento','data_movimento','data_transacao','data_da_transacao','dt_lancamento','data_contabil'],
   'description'=>['description','descricao','historico','history','memo','name','estabelecimento','detalhe','descricao_historico','favorecido','descricao_da_transacao'],
   'amount'=>['amount','valor','value','valor_lancamento','valor_da_transacao','montante','valor_r','valor_rs','valor_operacao','valor_da_operacao'],
   'external_id'=>['external_id','fitid','transaction_id','id_transacao','id_lancamento','codigo_transacao'],
   'kind'=>['type','tipo','transaction_type','tipo_transacao','natureza']
  ];
  foreach($aliases as $field=>$names)if(in_array($header,$names,true))return $field;return null;
 }
 private function utf8(string $content):string
 {
  if(mb_check_encoding($content,'UTF-8'))return $content;
  return mb_convert_encoding($content,'UTF-8','Windows-1252, ISO-8859-1');
 }
}
