<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\FinancialTransactionService;
final class AdminFinancialTransactionController
{
 private FinancialTransactionService $service;
 public function __construct(){$user=Auth::user();$this->service=new FinancialTransactionService(null,Auth::tenantId(),isset($user['id'])?(int)$user['id']:null);}
 public function index():void{$filters=['type'=>trim((string)($_GET['type']??'')),'from'=>trim((string)($_GET['from']??'')),'to'=>trim((string)($_GET['to']??''))];View::render('admin/financial-transactions',['title'=>'Lançamentos | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount(),'filters'=>$filters]+$this->service->data($filters));}
 public function store():void{$r=$this->service->create($_POST);if($r->isOk())Flash::success('Lançamento registrado.');else Flash::error((string)$r->message());Redirect::to('/admin/lancamentos');}
 public function edit(string $uuid):void{$r=$this->service->edit($uuid,$_POST);if($r->isOk())Flash::success('Lançamento atualizado.');else Flash::error((string)$r->message());Redirect::to('/admin/lancamentos');}
 public function confirm(string $uuid):void{$r=$this->service->confirm($uuid);if($r->isOk())Flash::success('Lançamento confirmado.');else Flash::error((string)$r->message());Redirect::to('/admin/lancamentos');}
 public function cancel(string $uuid):void{$r=$this->service->cancel($uuid);if($r->isOk())Flash::success('Lançamento cancelado.');else Flash::error((string)$r->message());Redirect::to('/admin/lancamentos');}
}
