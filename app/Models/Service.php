<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = ['name', 'price', 'image', 'description','is_offer','points_price','duration_minutes'];

    public function specialists()
    {
        return $this->belongsToMany(User::class)->where('role', 'specialist');
    }
    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}
