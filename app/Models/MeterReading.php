<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MeterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'image',
        'house_id',
        'month',
        'year',
        'status',
        'ocr_reading',
        'meter_type',
        'reading_date_time',
        'synced',
        'synced_on'
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
