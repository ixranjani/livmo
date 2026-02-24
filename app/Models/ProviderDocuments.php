<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProviderDocuments extends Model
{
    use HasFactory;

    protected $table = 'provider_documents';
    public $timestamps = false;

    protected $fillable = [
        'provider_id',
        'document_type',
        'document_file',
        'reject_reason',
        'status'
    ];

    public function provider()
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
}