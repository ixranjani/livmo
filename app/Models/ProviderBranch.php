<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderBranch extends Model
{
    use HasFactory;

    protected $table = 'provider_branches';

    protected $fillable = [
        'provider_id',
        'branch_name',
        'address',    
        'contact_number',
        'latitude',
        'longitude',
        'opening_time',
        'closing_time'
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
}