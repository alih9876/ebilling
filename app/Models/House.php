<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class House extends Model
{
    use HasFactory;

    protected $fillable = [
        'house_number',
        'colony',
        'type',
        'block',
        'number',
        'created_at',
        'updated_at'
    ];


    public function meterReadings()
    {
        return $this->hasMany(MeterReading::class, 'house_id');
    }

}
