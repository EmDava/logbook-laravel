<?php

namespace App\Models;

// 1. TAMBAHKAN IMPORT INI DI ATAS
use Laravel\Sanctum\HasApiTokens; 
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany; 
use Illuminate\Database\Eloquent\Relations\BelongsTo; 

class User extends Authenticatable
{
    use HasApiTokens, Notifiable; 

    protected $table = 'users';

    public $timestamps = true;

    protected $fillable = [
        'name', 'gelar', 'username', 'email', 'password',
        'access_level', 'profile_picture', 'position',
        'technician', 'signature', 'country',
        'phone_number', 'address', 'city', 'state', 'zip_code', 'joined'
    ];

    protected $casts = [
        'joined' => 'datetime',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class, 'position', 'no');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'author_id');
    }
	
	public function recentDevices() {
        return $this->hasMany(RecentDevice::class)->latest('last_login');
    }
}