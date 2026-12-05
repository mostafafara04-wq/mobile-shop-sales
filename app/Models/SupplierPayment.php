<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_id',
        'purchase_id',
        'amount',
        'payment_date',
    ];

    // الدفع مرتبط بمورد
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    // الدفع مرتبط بفاتورة
    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }
}
