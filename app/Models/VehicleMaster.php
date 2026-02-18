<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleMaster extends Model
{
    use HasFactory;

    protected $table = 'vehicle_master';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'distributor_id',
        'user_id',
        'qr_id',
        'vehicle_type_id',
        'vehicle_no',
        'created_by',
        'created_at',
        'status',
    ];

    /**
     * Get the user that owns the vehicle
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    /**
     * Get the QR code associated with the vehicle
     */
    public function qr()
    {
        return $this->belongsTo(QrMaster::class, 'qr_id', 'id');
    }

    /**
     * Get the vehicle type
     */
    public function vehicle_type()
    {
        return $this->belongsTo(VehicleTypeMaster::class, 'vehicle_type_id', 'id');
    }
    
    /**
     * Get the distributor
     */
    public function distributor()
    {
        return $this->belongsTo(User::class, 'distributor_id');
    }
}
