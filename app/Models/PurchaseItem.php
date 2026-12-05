<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    protected $fillable = [
        'purchase_id',
        'product_id',
        'quantity',
        'unit_price',
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function getLineTotalAttribute(): string
    {
        $price = (string) $this->unit_price;
        [$units, $fraction] = array_pad(explode('.', $price, 2), 2, '');
        $unitPriceCents = ((int) $units * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
        $lineTotalCents = $unitPriceCents * (int) $this->quantity;

        return intdiv($lineTotalCents, 100) . '.'
            . str_pad((string) ($lineTotalCents % 100), 2, '0', STR_PAD_LEFT);
    }
}
