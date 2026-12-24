<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A kitchen ticket waiting to be printed, or already printed.
class PrintJob extends Model
{
    protected $table = 'PrintJob';

    protected $primaryKey = 'Print_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Print_ID',
        'Order_ID',
        'JobType',
        'Title',
        'Subtitle',
        'ItemsJson',
        'Printed',
        'CreatedAt',
        'PrintedAt',
    ];

    protected function casts(): array
    {
        return [
            'Printed' => 'boolean',
            'CreatedAt' => 'datetime',
            'PrintedAt' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'Order_ID', 'Order_ID');
    }
}
