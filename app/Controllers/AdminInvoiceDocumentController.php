<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\ErrorPage;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\InvoiceDocumentService;
final class AdminInvoiceDocumentController
{
 private InvoiceDocumentService $service;
 public function __construct(){ $u=Auth::user();$this->service=new InvoiceDocumentService((int)Auth::tenantId(),isset($u['id'])?(int)$u['id']:null); }
 private function render(array $data):void{View::render('admin/invoice-documents',['title'=>'Faturas PDF | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$data);}
 public function index():void{$this->render($this->service->indexData());}
 public function upload():void{
  $file=$_FILES['invoice']??null;$r=$this->service->upload((string)($_POST['card_uuid']??''),is_array($file)?$file:null);
  if(!$r->isOk()){Flash::error($r->message()?:'Não foi possível enviar o PDF.');Redirect::to('/admin/faturas-pdf');return;}
  Redirect::to('/admin/faturas-pdf/'.$r->data()['uuid']);
 }
 public function show(string $uuid):void{
  try{$p=$this->service->preview($uuid);}catch(\RuntimeException $e){Flash::error('Não foi possível extrair o PDF.');Redirect::to('/admin/faturas-pdf');return;}
  if($p===null){ErrorPage::notFound();return;}$this->render($this->service->indexData()+['preview'=>$p]);
 }
 public function download(string $uuid):void{
  $f=$this->service->download($uuid);if(!$f||!$f->exists()){ErrorPage::notFound();return;}
  header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="fatura.pdf"');header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
  $out=fopen('php://output','wb');$f->disk->writeTo($f->path,$out);fclose($out);
 }
}
