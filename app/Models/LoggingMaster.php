<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoggingMaster extends Model
{
    use HasFactory;

    protected $table = 'logging_master';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'type',
        'message',
        'created_at',
        'status',
    ];

    /**
     * Get the user that owns the log
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
