<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// One saved prediction for one ingredient.
class DemandPrediction extends Model
{
    protected $table = 'DemandPrediction';

    protected $primaryKey = 'Prediction_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Prediction_ID',
        'Ingredient_ID',
        'PredictionDate',
        'TargetDate',
        'PredictedQuantity',
        'RecommendedPurchaseAmount',
    ];

    protected function casts(): array
    {
        return [
            'PredictionDate' => 'date',
            'TargetDate' => 'date',
            'PredictedQuantity' => 'decimal:2',
            'RecommendedPurchaseAmount' => 'decimal:2',
        ];
    }

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class, 'Ingredient_ID', 'Ingredient_ID');
    }
}
