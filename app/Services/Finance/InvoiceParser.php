<?php
namespace App\Services\Finance;
interface InvoiceParser { public function parse(string $text): array; }
