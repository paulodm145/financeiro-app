<?php
namespace App\Controllers;
use App\Core\Auth;use App\Core\InstallState;use App\Core\View;use App\Services\Finance\FinanceReportService;
final class AdminFinanceReportController
{
 public function index():void
 {
  $data=(new FinanceReportService(null,Auth::tenantId()))->data((string)($_GET['month']??''),(string)($_GET['currency']??'BRL'));
  View::render('admin/finance-reports',['title'=>'Relatórios financeiros | Financeiro','user'=>Auth::user(),'tenant'=>Auth::tenant(),'pendingCount'=>(new InstallState(dirname(__DIR__,2)))->pendingCount()]+$data);
 }
}
