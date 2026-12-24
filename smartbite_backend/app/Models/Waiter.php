<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Extra details of a waiter account: full-time or part-time.
class Waiter extends Model
{
    protected $table = 'Waiter';

    protected $primaryKey = 'User_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'User_ID',
        'EmploymentType',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'Waiter_User_ID', 'User_ID');
    }
}
