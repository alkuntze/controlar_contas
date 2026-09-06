<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TitheSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'person_id',
        'tithe_percent',
        'offering_percent',
        'active',
        'effective_from',
    ];

    protected function casts(): array
    {
        return [
            'tithe_percent' => 'decimal:2',
            'offering_percent' => 'decimal:2',
            'active' => 'boolean',
            'effective_from' => 'date',
        ];
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}
