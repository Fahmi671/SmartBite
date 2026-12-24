<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A modifier chosen for an item in an order, with its price at that time.
class OrderItemModifier extends Model
{
    protected $table = 'OrderItemModifier';

    protected $primaryKey = 'OrderItemModifier_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'OrderItemModifier_ID',
        'OrderItem_ID',
        'Modifier_ID',
        'PriceDifference',
    ];

    protected function casts(): array
    {
        return [
            'PriceDifference' => 'decimal:2',
        ];
    }

    public function orderItem()
    {
        return $this->belongsTo(OrderItem::class, 'OrderItem_ID', 'OrderItem_ID');
    }

    public function modifier()
    {
        return $this->belongsTo(Modifier::class, 'Modifier_ID', 'Modifier_ID');
    }
}
