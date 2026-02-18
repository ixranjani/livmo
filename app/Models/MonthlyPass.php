<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyPass extends Model
{
    use HasFactory;

    protected $table = 'monthly_passes';

    protected $primaryKey = 'id';

    public $timestamps = false;
        protected $fillable = [
            'rfid_uid',
            'vehicle_id',
            'valid_from',
            'valid_to',
            'status',
            'created_at',
        ];

    /**
     * Get the user that owns the vehicle
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }


    public function vehicle()
    {
        return $this->belongsTo(VehicleMaster::class, 'vehicle_id', 'id');
    }
    
   
}
