<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StateMaster extends Model
{
    use HasFactory;

    protected $table = 'state_master';

    protected $primaryKey = 'state_code';

    public $timestamps = false;

    protected $fillable = [
        
        'state_name',
        'created_by',
        'created_at',
        'status',
    ];
}
