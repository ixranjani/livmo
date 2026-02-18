<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ParkingLog extends Model
{
    use HasFactory;

    protected $table = 'parking_log';

    protected $primaryKey = 'id';

    public $timestamps = false; 
    // Because you are using datetime not default Laravel timestamps format

    protected $fillable = [
        'ref_no',
        'vehicle_id',
        'in_time',
        'out_time',
        'total_minutes',
        'total_hours',
        'slab_id',
        'amount',
        'in_type',
        'monthly_pass_id',
        'vehicle_type',
        'created_at',
        'updated_at',
        'created_by',
        'status',
        'close_status'
    ];

    protected $casts = [
        'in_time' => 'datetime',
        'out_time' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'amount' => 'float',
        'status' => 'integer',
        'close_status' => 'boolean',
        'in_type' => 'integer',
        'vehicle_id' => 'integer',
        'monthly_pass_id' => 'integer',
        'created_by' => 'integer',
    ];

  public function vehicleMaster()
{
    return $this->belongsTo(VehicleMaster::class, 'vehicle_id', 'id'); 
    // vehicle_id in parking_log maps to id in vehicle_master
}
public function monthlyPass()
{
    return $this->belongsTo(MonthlyPass::class, 'monthly_pass_id');
}
}
