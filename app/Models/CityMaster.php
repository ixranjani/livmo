<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CityMaster extends Model
{
    use HasFactory;

    protected $table = 'city_master';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'city_code',
        'city_name',
        'created_by',
        'created_at',
        'status',
    ];
}
