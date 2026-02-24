<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceMaster extends Model
{
    use HasFactory;

    protected $table = 'service_master';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'service_name',
        'description',
        'created_at',
        'status',
        'created_by'
    ];
   
  public function providers()
    {
        return $this->hasMany(ProviderService::class, 'service_id');
    }
}
