<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// The QR code image that customers scan to pay.
class QrPayment extends Model
{
    protected $table = 'QRPayment';

    protected $primaryKey = 'QR_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'QR_ID',
        'Manager_User_ID',
        'QRImage',
    ];

    public function manager()
    {
        return $this->belongsTo(Manager::class, 'Manager_User_ID', 'User_ID');
    }
}
