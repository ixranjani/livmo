<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleTypeMaster extends Model
{
    use HasFactory;

    protected $table = 'vehicle_type_master';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'created_by',
        'created_at',
        'status',
    ];
}
