<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\CreditCardInvoiceService;
final class AdminCreditCardInvoiceController
{
 private CreditCardInvoiceService $service;
 public function __construct(){$user=Auth::user();$this->service=new CreditCardInvoiceService(null,Auth::tenantId(),isset($user['id'])?(int)$user['id']:null);}
 public function index():void{View::render('admin/credit-card-invoices',['title'=>'Faturas de cartão | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$this->service->data());}
 public function close(string $uuid):void{$r=$this->service->close($uuid);if($r->isOk())Flash::success('Fatura fechada.');else Flash::error((string)$r->message());Redirect::to('/admin/faturas');}
 public function pay(string $uuid):void{$r=$this->service->pay($uuid,$_POST);if($r->isOk())Flash::success('Pagamento registrado.');else Flash::error((string)$r->message());Redirect::to('/admin/faturas');}
}
