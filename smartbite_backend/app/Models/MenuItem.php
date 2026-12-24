<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A food or drink on the menu.
class MenuItem extends Model
{
    protected $table = 'MenuItem';

    protected $primaryKey = 'MenuItem_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'MenuItem_ID',
        'Manager_User_ID',
        'Category_ID',
        'ItemName',
        'Price',
        'IsAvailable',
    ];

    protected function casts(): array
    {
        return [
            'Price' => 'decimal:2',
            'IsAvailable' => 'boolean',
        ];
    }

    public function manager()
    {
        return $this->belongsTo(Manager::class, 'Manager_User_ID', 'User_ID');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'Category_ID', 'Category_ID');
    }

    public function modifiers()
    {
        return $this->belongsToMany(
            Modifier::class,
            'MenuItemModifier',
            'MenuItem_ID',
            'Modifier_ID'
        )->using(MenuItemModifier::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'MenuItem_ID', 'MenuItem_ID');
    }
}
