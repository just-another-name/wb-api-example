<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Income extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_key',
        'date',
        'payload',
    ];

    protected $casts = [
        'payload' => 'array',
        'date' => 'date',
    ];

    protected $hidden = [
        'id',
        'external_key',
        'payload',
        'date',
        'updated_at',
        'created_at',
    ];

    public function toArray(): array
    {
        return $this->payload ?? [];
    }
}
