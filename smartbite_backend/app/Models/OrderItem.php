<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One menu item in an order, with its quantity and subtotal.
class OrderItem extends Model
{
    protected $table = 'OrderItem';

    protected $primaryKey = 'OrderItem_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'OrderItem_ID',
        'Order_ID',
        'MenuItem_ID',
        'Quantity',
        'Subtotal',
        'Remark',
    ];

    protected function casts(): array
    {
        return [
            'Subtotal' => 'decimal:2',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'Order_ID', 'Order_ID');
    }

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'MenuItem_ID', 'MenuItem_ID');
    }

    public function orderItemModifiers()
    {
        return $this->hasMany(OrderItemModifier::class, 'OrderItem_ID', 'OrderItem_ID');
    }
}
