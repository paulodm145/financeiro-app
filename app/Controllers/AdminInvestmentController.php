<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Http\Flash;use App\Http\Redirect;use App\Services\Finance\InvestmentService;
final class AdminInvestmentController
{
 private InvestmentService $service;
 public function __construct(){$user=Auth::user();$this->service=new InvestmentService(null,Auth::tenantId(),isset($user['id'])?(int)$user['id']:null);}
 public function index():void{View::render('admin/investments',['title'=>'Investimentos | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$this->service->data());}
 public function createAsset():void{$result=$this->service->createAsset($_POST);if($result->isOk())Flash::success('Ativo cadastrado.');else Flash::error((string)$result->message());Redirect::to('/admin/investimentos');}
 public function createPosition():void{$result=$this->service->createPosition($_POST);if($result->isOk())Flash::success('Posição cadastrada e avaliação registrada.');else Flash::error((string)$result->message());Redirect::to('/admin/investimentos');}
 public function updatePosition(string $uuid):void{$result=$this->service->updatePosition($uuid,$_POST);if($result->isOk())Flash::success('Avaliação atualizada e histórico registrado.');else Flash::error((string)$result->message());Redirect::to('/admin/investimentos');}
}
