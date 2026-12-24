<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A customer's order: Open, Paid or Cancelled.
class Order extends Model
{
    protected $table = 'Order';

    protected $primaryKey = 'Order_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Order_ID',
        'Waiter_User_ID',
        'OrderType',
        'TableNumber',
        'OrderStatus',
        'TotalAmount',
        'SpecialRemark',
        'OrderDate',
        'OrderTime',
    ];

    protected function casts(): array
    {
        return [
            'TotalAmount' => 'decimal:2',
            'OrderDate' => 'date',
        ];
    }

    public function waiter()
    {
        return $this->belongsTo(Waiter::class, 'Waiter_User_ID', 'User_ID');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'Order_ID', 'Order_ID');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'Order_ID', 'Order_ID');
    }
}
