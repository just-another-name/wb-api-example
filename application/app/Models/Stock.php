<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_key',
        'payload',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    protected $hidden = [
        'id',
        'external_key',
        'payload',
        'updated_at',
        'created_at',
    ];

    public function toArray(): array
    {
        return $this->payload ?? [];
    }
}
