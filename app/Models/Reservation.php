<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Reservation extends Model
{
    use HasFactory;
    protected $fillable = [
        'user_id',
        'service_id',
        'specialist_id',
        'date',
        'time',
        'status',
        'cancellation_status',  // new line added (lanaZ)
        'payment_method',
        'total_price',
    ];

    // lanaZ
        protected $casts = [
        'date' => 'date',
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function review()
    {
        return $this->hasOne(Review::class);
    }

    // lanaZ
    public function specialist()
    {
        return $this->belongsTo(User::class, 'specialist_id');
    }
}
