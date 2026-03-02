<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminVisibilityMaster extends Model
{
    use HasFactory;

    protected $table = 'visibility_master';

    protected $primaryKey = 'id';

    public $timestamps = false;

   protected $fillable = [
        'provider_id',
        'program_name',
        'cost',
        'from_datetime',
        'to_datetime',
        'upload_type',
        'uploadfile',
        'created_at',
        'status',
        'created_by'
    ];
   
    public function provider()
    {
        return $this->belongsTo(Provider::class, 'provider_id', 'id');
    }
}
