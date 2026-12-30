<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'user_id', 'week_start', 'data', 'comment', 'submitted_at'])]
class WeeklyReport extends Model
{
    const TYPES = ['processing' => 'Processing Team', 'counselor' => 'Counselor'];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'data' => 'array',
            'submitted_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
