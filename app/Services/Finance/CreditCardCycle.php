<?php
namespace App\Services\Finance;
final class CreditCardCycle
{
 public static function forDate(string $date,int $closingDay,int $dueDay):array
 {
  $purchase=new \DateTimeImmutable($date);
  $month=$purchase->modify('first day of this month');
  if((int)$purchase->format('j')>$closingDay)$month=$month->modify('+1 month');
  $closing=self::dayInMonth($month,$closingDay);
  $previousMonth=$closing->modify('first day of this month')->modify('-1 month');
  $previousClosing=self::dayInMonth($previousMonth,$closingDay);
  $periodStart=$previousClosing->modify('+1 day');
  $dueMonth=$dueDay<=$closingDay?$closing->modify('first day of next month'):$closing->modify('first day of this month');
  $due=self::dayInMonth($dueMonth,$dueDay);
  return ['period_start'=>$periodStart->format('Y-m-d'),'period_end'=>$closing->format('Y-m-d'),'closing_on'=>$closing->format('Y-m-d'),'due_on'=>$due->format('Y-m-d')];
 }
 private static function dayInMonth(\DateTimeImmutable $month,int $day):\DateTimeImmutable
 {
  $last=(int)$month->modify('last day of this month')->format('j');
  return $month->setDate((int)$month->format('Y'),(int)$month->format('n'),min($day,$last));
 }
}
