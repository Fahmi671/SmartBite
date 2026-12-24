<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// An extra choice for a menu item that can change its price.
class Modifier extends Model
{
    protected $table = 'Modifier';

    protected $primaryKey = 'Modifier_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Modifier_ID',
        'ModifierName',
        'PriceChange',
    ];

    protected function casts(): array
    {
        return [
            'PriceChange' => 'decimal:2',
        ];
    }

    public function menuItems()
    {
        return $this->belongsToMany(
            MenuItem::class,
            'MenuItemModifier',
            'Modifier_ID',
            'MenuItem_ID'
        )->using(MenuItemModifier::class);
    }

    public function orderItemModifiers()
    {
        return $this->hasMany(OrderItemModifier::class, 'Modifier_ID', 'Modifier_ID');
    }
}
