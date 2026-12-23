<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participant extends Model
{
    protected $fillable = [
        'email',
        'phone',
        'nama',
        'tgl_lahir',
        'jk',
        'alamat',
        'pendidikan',
        'posisi_dilamar',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
        ];
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function hasCompleteProfile(): bool
    {
        return trim($this->nama) !== ''
            && trim((string) $this->phone) !== ''
            && $this->tgl_lahir !== null
            && trim((string) $this->jk) !== '';
    }
}
