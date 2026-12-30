<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A file attached to a stage note (missing document received, university request, etc.).
 * Stored on the private disk; downloaded only through an authorized route (staff only).
 */
#[Fillable(['application_stage_note_id', 'file_name', 'file_path', 'file_size', 'mime_type', 'uploaded_by_id'])]
class ApplicationNoteFile extends Model
{
    const MIMES = 'pdf,jpg,jpeg,png,doc,docx';

    const MAX_KB = 10240;

    public function note()
    {
        return $this->belongsTo(ApplicationStageNote::class, 'application_stage_note_id');
    }

    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    public function sizeLabel(): string
    {
        $kb = $this->file_size / 1024;

        return $kb >= 1024 ? number_format($kb / 1024, 1).' MB' : number_format(max($kb, 1)).' KB';
    }
}
