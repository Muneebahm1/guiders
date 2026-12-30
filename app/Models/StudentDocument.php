<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A document on a student record (passport, transcripts…), uploaded by the partner or staff.
 * Stored on the private disk; downloaded only by staff with access and the student's partner.
 */
#[Fillable(['student_id', 'uploaded_by_id', 'document_type', 'file_name', 'file_path', 'file_size', 'mime_type'])]
class StudentDocument extends Model
{
    const TYPES = ['Passport', 'CNIC', 'Transcript', 'Degree / Certificate', 'IELTS / PTE', 'CV', 'Photo', 'Other'];

    const MIMES = 'pdf,jpg,jpeg,png,doc,docx';

    const MAX_KB = 10240;

    public function student()
    {
        return $this->belongsTo(Student::class);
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
