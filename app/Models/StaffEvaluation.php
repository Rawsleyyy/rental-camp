<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffEvaluation extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'discipline_score' => 'integer',
            'service_score' => 'integer',
            'accuracy_score' => 'integer',
            'overall_rating' => 'float',
        ];
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function getGradeLabelAttribute(): string
    {
        $rating = (float) $this->overall_rating;

        if ($rating >= 4.5) {
            return 'Sangat Baik';
        }
        if ($rating >= 3.5) {
            return 'Baik';
        }
        if ($rating >= 2.5) {
            return 'Cukup';
        }

        return 'Perlu Peningkatan';
    }
}
