<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One stock entry: Opening, Restock or Closing.
class StockHistoryLog extends Model
{
    protected $table = 'StockHistoryLog';

    protected $primaryKey = 'StockLog_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'StockLog_ID',
        'Ingredient_ID',
        'LogDate',
        'LogTime',
        'LogType',
        'Quantity',
    ];

    protected function casts(): array
    {
        return [
            'LogDate' => 'date',
            'Quantity' => 'decimal:2',
        ];
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'Ingredient_ID', 'Ingredient_ID');
    }
}
