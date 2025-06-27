<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorkTime extends Model
{
    use HasFactory;

    protected $fillable = [
        'specialist_id',
        'day_of_week',
        'from_time',
        'to_time',
    ];

    public function specialist()
    {
        return $this->belongsTo(User::class, 'specialist_id');
    }
}
