<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Repair extends Model
{
    protected $fillable = [
        'customer_id',
        'device',
        'issue',
        'tech_id',
        'price',
        'status'
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(RepairItem::class);
    }
  

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}

