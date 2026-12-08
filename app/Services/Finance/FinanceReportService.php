<?php
namespace App\Services\Finance;
use App\Database\Database;
use App\Repositories\FinanceReportRepository;
use App\Repositories\FinancialTransactionRepository;
final class FinanceReportService
{
 private FinanceReportRepository $repo;private FinancialTransactionRepository $transactions;private Database $db;private int $tenant;
 public function __construct(?FinanceReportRepository $repo=null,?int $tenant=null)
 {
  $this->repo=$repo??new FinanceReportRepository();
  $this->transactions=new FinancialTransactionRepository($this->repo->database());
  $this->db=$this->repo->database();
  $this->tenant=$tenant??0;
 }
 public function data(string $month,string $currency):array
 {
  $period=$this->period($month);$currencies=$this->tenant>0?$this->repo->currencies($this->tenant):[];
  $available=array_map(static fn(array $row):string=>(string)$row['currency'],$currencies);
  if(!$available)$available=['BRL'];
  $currency=strtoupper(trim($currency));
  if(preg_match('/^[A-Z]{3}$/',$currency)!==1||!in_array($currency,$available,true))$currency=in_array('BRL',$available,true)?'BRL':$available[0];
  if($this->tenant<1)return ['month'=>$period['month'],'currency'=>$currency,'currencies'=>$available,'summary'=>['income'=>0,'expense'=>0,'net'=>0],'categories'=>[],'trend'=>[],'transactions'=>[],'balances'=>[]];
  $summary=$this->repo->summary($this->tenant,$period['start'],$period['end'],$currency);
  $trendStart=$period['date']->modify('-11 months')->format('Y-m-01');
  $trendRows=$this->repo->trend($this->tenant,$trendStart,$period['end'],$currency);
  $trendMap=[];foreach($trendRows as $row)$trendMap[$row['month']]=$row;
  $trend=[];$cursor=new \DateTimeImmutable($trendStart);
  for($i=0;$i<12;$i++){$key=$cursor->format('Y-m');$trend[]=$trendMap[$key]??['month'=>$key,'income'=>'0.0000','expense'=>'0.0000'];$cursor=$cursor->modify('+1 month');}
  $balances=array_values(array_filter($this->transactions->summary($this->tenant),static fn(array $row):bool=>$row['currency']===$currency));
  return [
   'month'=>$period['month'],'currency'=>$currency,'currencies'=>$available,'summary'=>$summary,
   'categories'=>$this->repo->categories($this->tenant,$period['start'],$period['end'],$currency),
   'trend'=>$trend,'transactions'=>$this->repo->transactions($this->tenant,$period['start'],$period['end'],$currency),
   'balances'=>$balances,'period_start'=>$period['start'],'period_end'=>$period['end']
  ];
 }
 private function period(string $month):array
 {
  if(preg_match('/^\d{4}-(0[1-9]|1[0-2])$/',$month)!==1)$month=date('Y-m');
  $date=\DateTimeImmutable::createFromFormat('!Y-m-d',$month.'-01');
  if(!$date)$date=new \DateTimeImmutable('first day of this month');
  return ['month'=>$date->format('Y-m'),'date'=>$date,'start'=>$date->format('Y-m-01'),'end'=>$date->modify('last day of this month')->format('Y-m-d')];
 }
}
