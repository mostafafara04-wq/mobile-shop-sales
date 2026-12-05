<?php

namespace App\Traits;

use App\Models\Payment;
use App\Models\Sale;
use App\Models\Expense;
use App\Models\SupplierPayment;

trait CashboxTrait
{
    protected function getCashboxBalance()
    {
       $sales = Sale::sum('paid_amount');
        $expenses = Expense::sum('amount');
        $supplierPayments = SupplierPayment::sum('amount');

        return  $sales - $expenses - $supplierPayments;
    }
}
