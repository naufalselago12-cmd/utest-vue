<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestSessionModule extends Model
{
    protected $fillable = [
        'test_session_id',
        'test_module_id',
        'sort_order',
        'duration_minutes',
        'min_score',
        'config',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'duration_minutes' => 'integer',
            'min_score' => 'decimal:2',
            'config' => 'array',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TestSession::class, 'test_session_id');
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(TestModule::class, 'test_module_id');
    }

    public function attemptStates(): HasMany
    {
        return $this->hasMany(AttemptModuleState::class);
    }
}
