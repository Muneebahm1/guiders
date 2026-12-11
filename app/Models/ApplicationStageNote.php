<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A staff-only note attached to a stage change. Visible only to admin, processing team and counselors.
 */
#[Fillable(['application_id', 'user_id', 'field', 'value', 'note'])]
class ApplicationStageNote extends Model
{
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
        return match ($this->field) {
            'app_stage' => 'Application',
            'visa_stage' => 'Visa',
            'travel_status' => 'Travel',
            default => $this->field,
        };
    }
}
