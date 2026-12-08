<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\ErrorPage;use App\Core\InstallState;use App\Core\View;use App\Helpers\FileName;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\BankImportService;
final class AdminBankImportController
{
 private BankImportService $service;
 public function __construct(){$user=Auth::user();$this->service=new BankImportService(null,Auth::tenantId(),isset($user['id'])?(int)$user['id']:null);}
 public function index():void{View::render('admin/bank-imports',['title'=>'Importar extratos | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$this->service->indexData());}
 public function preview():void
 {
  $file=$_FILES['statement']??null;
  if(!is_array($file)||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!isset($file['tmp_name'])||!is_uploaded_file((string)$file['tmp_name'])){Flash::error('Selecione um arquivo CSV ou OFX válido.');Redirect::to('/admin/importacoes');return;}
  $size=(int)filesize((string)$file['tmp_name']);if($size<1||$size>10*1024*1024){Flash::error('O arquivo deve ter até 10 MB.');Redirect::to('/admin/importacoes');return;}
  $filename=FileName::clean((string)($file['name']??''));$format=strtolower(pathinfo($filename,PATHINFO_EXTENSION));
  if(!in_array($format,['csv','ofx'],true)){Flash::error('Formato não suportado. Envie CSV ou OFX.');Redirect::to('/admin/importacoes');return;}
  $mime=(new \finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
  if(!in_array($mime,['text/plain','text/csv','application/csv','application/vnd.ms-excel','application/x-ofx','application/octet-stream'],true)){Flash::error('O conteúdo do arquivo não parece ser um extrato CSV/OFX.');Redirect::to('/admin/importacoes');return;}
  $content=file_get_contents((string)$file['tmp_name']);if($content===false){Flash::error('Não foi possível ler o arquivo enviado.');Redirect::to('/admin/importacoes');return;}
  $result=$this->service->preview((string)($_POST['account_uuid']??''),$filename,$format,$content,$size);
  if(!$result->isOk()){Flash::error((string)$result->message());Redirect::to('/admin/importacoes');return;}
  $data=$result->data();Flash::success('Prévia criada. Revise as linhas antes de confirmar a importação.');Redirect::to('/admin/importacoes/'.rawurlencode((string)$data['uuid']));
 }
 public function show(string $uuid):void
 {
  $batch=$this->service->show($uuid);if($batch===null){ErrorPage::notFound();return;}
  View::render('admin/bank-import-preview',['title'=>'Prévia da importação | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount(),'batch'=>$batch]);
 }
 public function confirm(string $uuid):void
 {
  $result=$this->service->confirm($uuid);if($result->isOk())Flash::success((int)$result->data()['imported'].' lançamento(s) importado(s).');else Flash::error((string)$result->message());Redirect::to('/admin/importacoes/'.$uuid);
 }
}
