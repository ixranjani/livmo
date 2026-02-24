<?php

namespace App\Models;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class Provider extends Authenticatable
{
    use HasFactory, HasApiTokens;

    protected $table = 'providers';
    protected $primaryKey = 'id';

    protected $fillable = [
        'provider_name',
        'phone_number',
        'email',
        'password',
        'gender',
        'qualification',
        'experience_years',
        'profile_image',
        'account_status',
        'created_by',
        'created_at',
        'otp',
        'otp_expires_at',
        'is_verified'
    ];
     protected $hidden = [
        'password',
        'otp'
    ];

    protected $casts = [
        'otp_expires_at' => 'datetime'
    ];

    // Relationships
    public function clinics()
    {
        return $this->hasMany(Clinic::class, 'provider_id');
    }

    public function branches()
    {
        return $this->hasMany(ProviderBranch::class, 'provider_id');
    }

    public function services()
    {
        return $this->hasMany(ProviderService::class, 'provider_id');
    }

    public function providerdocuments()
    {
         return $this->hasMany(ProviderDocuments::class, 'provider_id');
    }
}