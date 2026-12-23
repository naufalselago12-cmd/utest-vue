<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TestModule extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'default_duration_minutes',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_duration_minutes' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function sessionModules(): HasMany
    {
        return $this->hasMany(TestSessionModule::class);
    }
}
