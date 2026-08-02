<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'specialty', 'qualification', 'license_number', 'experience_years',
        'consultation_fee', 'bio', 'languages', 'rating', 'review_count', 'next_available_at',
        'is_available', 'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'languages' => 'array',
            'consultation_fee' => 'decimal:2',
            'rating' => 'decimal:1',
            'next_available_at' => 'datetime',
            'is_available' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
