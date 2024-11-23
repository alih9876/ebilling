<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HouseSqlServer extends Model
{
    protected $connection = 'sqlsrv'; // Specify the SQL Server connection
    protected $table = 'House'; // Match the table name in your SQL Server database
    protected $primaryKey = 'HouseID'; // Set the primary key if it's not `id`

    protected $fillable = [
        'FullHouseNumber',
        'Colony',
        'Type',
        'Block',
        'Number',
        'AllottedTo',
        'Status',
        'MeterCondition',
        'AddedOn',
        'AllottedOn',
        'VacatedOn',
    ];
}
