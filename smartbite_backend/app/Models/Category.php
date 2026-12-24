<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A group of menu items or ingredients. CategoryType says which.
class Category extends Model
{
    protected $table = 'Category';

    protected $primaryKey = 'Category_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Category_ID',
        'CategoryType',
        'CategoryName',
    ];

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class, 'Category_ID', 'Category_ID');
    }

    public function ingredients()
    {
        return $this->hasMany(Ingredient::class, 'Category_ID', 'Category_ID');
    }
}
