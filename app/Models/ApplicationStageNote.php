<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A staff-only note, attached to a stage change or added on its own (field = null).
 * Can carry missing documents, remarks and files. Visible only to admin, processing team and counselors.
 */
#[Fillable(['application_id', 'user_id', 'field', 'value', 'note', 'missing_documents', 'remarks'])]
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

    public function files()
    {
        return $this->hasMany(ApplicationNoteFile::class);
    }

    public function fieldLabel(): string
    {
        return match ($this->field) {
            'app_stage' => 'Application',
            'visa_stage' => 'Visa',
            'travel_status' => 'Travel',
            'tuition_status' => 'Tuition Fee',
            'ministry_status' => 'Ministry Docs',
            null => 'Note only',
            default => $this->field,
        };
    }
}
