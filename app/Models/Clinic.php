<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Clinic extends Model
{
    use HasFactory;

    protected $table = 'clinics';

    protected $fillable = [
        'provider_id',
        'clinic_name',
        'clinic_contact_number',
        'clinic_email',
        'address',
        'city',
        'state',
        'pincode',
        'latitude',
        'longitude',
        'opening_time',
        'closing_time'
    ];

    // Relationships
    public function provider()
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
}