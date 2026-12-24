<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

// Links a menu item to a modifier it offers.
class MenuItemModifier extends Pivot
{
    protected $table = 'MenuItemModifier';

    protected $primaryKey = 'MenuItemModifier_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'MenuItemModifier_ID',
        'MenuItem_ID',
        'Modifier_ID',
    ];

    public function menuItem()
    {
        return $this->belongsTo(MenuItem::class, 'MenuItem_ID', 'MenuItem_ID');
    }

    public function modifier()
    {
        return $this->belongsTo(Modifier::class, 'Modifier_ID', 'Modifier_ID');
    }
}
