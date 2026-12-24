<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One payment for an order. A split bill has more than one.
class Payment extends Model
{
    protected $table = 'Payment';

    protected $primaryKey = 'Payment_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Payment_ID',
        'Order_ID',
        'PaymentMethod',
        'AmountPaid',
        'ChangeGiven',
        'PaymentDate',
        'PaymentTime',
        'ReceiptEmailAddress',
    ];

    protected function casts(): array
    {
        return [
            'AmountPaid' => 'decimal:2',
            'ChangeGiven' => 'decimal:2',
            'PaymentDate' => 'date',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'Order_ID', 'Order_ID');
    }

    public function itemAllocations()
    {
        return $this->hasMany(PaymentItem::class, 'Payment_ID', 'Payment_ID');
    }
}
