<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One record of a wasted ingredient and the reason.
class WasteLog extends Model
{
    protected $table = 'WasteLog';

    protected $primaryKey = 'WasteLog_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'WasteLog_ID',
        'KitchenStaff_User_ID',
        'Ingredient_ID',
        'QuantityWaste',
        'Reason',
        'LogDate',
    ];

    protected function casts(): array
    {
        return [
            'QuantityWaste' => 'decimal:3',
            'LogDate' => 'date',
        ];
    }

    public function kitchenStaff()
    {
        return $this->belongsTo(KitchenStaff::class, 'KitchenStaff_User_ID', 'User_ID');
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'Ingredient_ID', 'Ingredient_ID');
    }
}
