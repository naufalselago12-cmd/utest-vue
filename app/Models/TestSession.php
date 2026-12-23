<?php

namespace App\Models;

use App\Enums\AccessMethod;
use App\Enums\TestSessionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TestSession extends Model
{
    protected $fillable = [
        'title',
        'description',
        'access_method',
        'access_code',
        'quota',
        'starts_at',
        'ends_at',
        'status',
        'rules',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_method' => AccessMethod::class,
            'status' => TestSessionStatus::class,
            'quota' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'rules' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'id_user');
    }

    public function sessionModules(): HasMany
    {
        return $this->hasMany(TestSessionModule::class)->orderBy('sort_order');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SessionInvitation::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function isOpenNow(): bool
    {
        if ($this->status !== TestSessionStatus::Active && $this->status !== TestSessionStatus::Scheduled) {
            return false;
        }

        $now = now();

        if ($this->status === TestSessionStatus::Scheduled && $this->starts_at !== null && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at !== null && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }

    public function remainingQuota(): ?int
    {
        if ($this->access_method !== AccessMethod::Code || $this->quota === null) {
            return null;
        }

        $used = $this->attempts()->count();

        return max(0, $this->quota - $used);
    }

    public static function generateAccessCode(string $prefix = 'PSI'): string
    {
        do {
            $code = strtoupper($prefix.'-'.Str::random(4).'-'.Str::random(4));
        } while (self::where('access_code', $code)->exists());

        return $code;
    }
}
