<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// A staff account. Every manager, waiter and kitchen staff has one.
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasApiTokens, Notifiable;

    protected $table = 'User';

    protected $primaryKey = 'User_ID';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    // Mass assignable attributes.
    protected $fillable = [
        'User_ID',
        'User_FullName',
        'User_PhoneNumber',
        'User_Password',
        'User_Role',
        'User_Status',
    ];

    // Hidden from serialization.
    protected $hidden = [
        'User_Password',
    ];

    // Attribute casts.
    protected function casts(): array
    {
        return [
            'User_Password' => 'hashed',
        ];
    }

    /**
     * The password column used by the auth guard is User_Password, not the default "password".
     */
    public function getAuthPasswordName(): string
    {
        return 'User_Password';
    }

    public function manager()
    {
        return $this->hasOne(Manager::class, 'User_ID', 'User_ID');
    }

    public function waiter()
    {
        return $this->hasOne(Waiter::class, 'User_ID', 'User_ID');
    }

    public function kitchenStaff()
    {
        return $this->hasOne(KitchenStaff::class, 'User_ID', 'User_ID');
    }
}
