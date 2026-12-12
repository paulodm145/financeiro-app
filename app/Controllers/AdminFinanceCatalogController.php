<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\FinanceCatalogService;
final class AdminFinanceCatalogController {
 private FinanceCatalogService $service;
 public function __construct(){$this->service=new FinanceCatalogService(null,Auth::tenantId());}
 public function index():void{View::render('admin/finance-catalogs',['title'=>'Cadastros financeiros | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$this->service->data());}
 public function store():void{$action=(string)($_POST['action']??'');if($action==='rename')$r=$this->service->rename((string)($_POST['resource']??''),(string)($_POST['uuid']??''),(string)($_POST['name']??''));else if($action==='deactivate')$r=$this->service->deactivate((string)($_POST['resource']??''),(string)($_POST['uuid']??''));else $r=$this->service->create($action,$_POST);if($r->isOk())Flash::success($action==='deactivate'?'Cadastro desativado.':'Cadastro salvo com sucesso.');else Flash::error((string)$r->message());Redirect::to('/admin/cadastros');}
}