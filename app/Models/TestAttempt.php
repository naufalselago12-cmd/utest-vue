<?php

namespace App\Models;

use App\Enums\AttemptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TestAttempt extends Model
{
    protected $fillable = [
        'test_session_id',
        'participant_id',
        'session_invitation_id',
        'attempt_token',
        'status',
        'consented_at',
        'started_at',
        'submitted_at',
        'webcam_photos',
        'ip_address',
        'user_agent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttemptStatus::class,
            'consented_at' => 'datetime',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'webcam_photos' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'test_session_id');
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class);
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(SessionInvitation::class, 'session_invitation_id');
    }

    public function moduleStates(): HasMany
    {
        return $this->hasMany(AttemptModuleState::class);
    }

    public static function generateAttemptToken(): string
    {
        do {
            $token = Str::random(64);
        } while (self::where('attempt_token', $token)->exists());

        return $token;
    }
}
