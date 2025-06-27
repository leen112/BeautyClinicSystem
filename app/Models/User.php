<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class User extends Authenticatable
{
    use HasFactory, HasApiTokens, Notifiable;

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
