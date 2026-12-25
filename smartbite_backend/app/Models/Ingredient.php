<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// An ingredient in the kitchen, with its unit and minimum trigger.
class Ingredient extends Model
{
    protected $table = 'Ingredient';

    protected $primaryKey = 'Ingredient_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Ingredient_ID',
        'Category_ID',
        'IngredientName',
        'UnitOfMeasure',
        'MinimumTrigger',
    ];

    protected function casts(): array
    {
        return [
            'MinimumTrigger' => 'decimal:3',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'Category_ID', 'Category_ID');
    }

    public function stockHistoryLogs()
    {
        return $this->hasMany(StockHistoryLog::class, 'Ingredient_ID', 'Ingredient_ID');
    }

    public function wasteLogs()
    {
        return $this->hasMany(WasteLog::class, 'Ingredient_ID', 'Ingredient_ID');
    }

    public function demandPredictions()
    {
        return $this->hasMany(DemandPrediction::class, 'Ingredient_ID', 'Ingredient_ID');
    }
}
