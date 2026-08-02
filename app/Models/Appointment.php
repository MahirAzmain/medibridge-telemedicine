<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id', 'patient_id', 'doctor_id', 'scheduled_at', 'duration_minutes', 'status',
        'symptoms', 'consultation_fee', 'platform_fee', 'total_amount', 'meeting_room',
        'meeting_provider', 'meeting_url', 'google_event_id', 'meeting_enabled_at', 'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'meeting_enabled_at' => 'datetime',
            'completed_at' => 'datetime',
            'consultation_fee' => 'decimal:2',
            'platform_fee' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function isParticipant(User $user): bool
    {
        return in_array($user->id, [$this->patient_id, $this->doctor_id], true);
    }

    public function isPaid(): bool
    {
        return $this->payment?->status === 'paid';
    }
}
