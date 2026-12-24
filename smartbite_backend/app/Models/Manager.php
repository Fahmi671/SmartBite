<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Extra details of a manager account: owner or not.
class Manager extends Model
{
    protected $table = 'Manager';

    protected $primaryKey = 'User_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'User_ID',
        'IsOwner',
    ];

    protected function casts(): array
    {
        return [
            'IsOwner' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'User_ID', 'User_ID');
    }

    public function qrPayments()
    {
        return $this->hasMany(QrPayment::class, 'Manager_User_ID', 'User_ID');
    }

    public function menuItems()
    {
        return $this->hasMany(MenuItem::class, 'Manager_User_ID', 'User_ID');
    }
}
