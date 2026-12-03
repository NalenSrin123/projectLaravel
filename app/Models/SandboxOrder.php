<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SandboxOrder extends Model
{
    protected $guarded = [];
    public $incrementing = false;
    protected $keyType = 'string';
    protected $casts = ['amount_minor' => 'integer', 'quantity' => 'integer', 'paid_at' => 'datetime'];

    public function items()
    {
        return $this->hasMany(SandboxOrderItem::class, 'sandbox_order_id');
    }
}
