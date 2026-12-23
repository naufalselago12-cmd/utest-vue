<?php

namespace App\Models;

use App\Enums\ModuleStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttemptModuleState extends Model
{
    protected $fillable = [
        'test_attempt_id',
        'test_session_module_id',
        'status',
        'started_at',
        'ends_at',
        'submitted_at',
        'answers',
        'score',
        'passed',
        'result_summary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ModuleStatus::class,
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'submitted_at' => 'datetime',
            'answers' => 'array',
            'score' => 'decimal:2',
            'passed' => 'boolean',
            'result_summary' => 'array',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(TestAttempt::class, 'test_attempt_id');
    }

    public function sessionModule(): BelongsTo
    {
        return $this->belongsTo(TestSessionModule::class, 'test_session_module_id');
    }

    public function remainingSeconds(): int
    {
        if ($this->ends_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->ends_at, false));
    }

    public function isExpired(): bool
    {
        return $this->ends_at !== null && now()->gte($this->ends_at);
    }
}
