<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable , Billable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'age',
        'gender',
        'phone',
        'has_disease',
        'disease_name',
        'specialist_code',
        'bio',
        'image',
        'wallet',
        'points'
    ];

    public function getAgeAttribute($value)
    {
        if (!$value) return null;
        return Carbon::parse($value)->age;
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];
    public function diseases()
    {
        return $this->belongsToMany(Disease::class);
    }
    public function services()
    {
        return $this->belongsToMany(Service::class);
    }
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
    public function workTimes()
    {
        return $this->hasMany(WorkTime::class, 'specialist_id');
    }
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

}
