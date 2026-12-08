<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\ReconciliationService;
final class AdminReconciliationController
{
 private ReconciliationService $service;
 public function __construct(){$user=Auth::user();$this->service=new ReconciliationService(null,Auth::tenantId(),isset($user['id'])?(int)$user['id']:null);}
 public function index():void{View::render('admin/reconciliation',['title'=>'Conciliação | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$this->service->data());}
 public function review(string $uuid):void{$action=(string)($_POST['action']??'');$result=$this->service->review($uuid,$action,$_POST);if($result->isOk())Flash::success($action==='ignore'?'Lançamento ignorado na revisão.':($action==='transfer'?'Transferência conciliada.':'Lançamento classificado e conciliado.'));else Flash::error((string)$result->message());Redirect::to('/admin/conciliacao');}
}
