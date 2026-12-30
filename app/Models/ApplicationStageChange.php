<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One automatic stage-change record, written by Application::booted() on every update.
 */
#[Fillable(['application_id', 'user_id', 'field', 'old_value', 'new_value'])]
class ApplicationStageChange extends Model
{
    const UPDATED_AT = null;

    public function application()
    {
        return $this->belongsTo(Application::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fieldLabel(): string
    {
        return Application::STAGE_FIELDS[$this->field] ?? $this->field;
    }
}
