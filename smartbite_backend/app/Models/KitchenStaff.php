<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Extra details of a kitchen staff account: the station.
class KitchenStaff extends Model
{
    protected $table = 'KitchenStaff';

    protected $primaryKey = 'User_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'User_ID',
        'StationType',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }

    public function wasteLogs()
    {
        return $this->hasMany(WasteLog::class, 'KitchenStaff_User_ID', 'User_ID');
    }
}
