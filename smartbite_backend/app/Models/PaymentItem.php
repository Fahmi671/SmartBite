<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentItem extends Model
{
    protected $table = 'PaymentItem';

    protected $primaryKey = 'PaymentItem_ID';

    public $timestamps = false;

    protected $fillable = ['Payment_ID', 'OrderItem_ID', 'QuantityPaid'];

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'OrderItem_ID', 'OrderItem_ID');
    }
}
