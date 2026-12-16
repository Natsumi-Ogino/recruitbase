<?php

namespace App\Models;

use Database\Factories\ApplicantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'name_kana', 'email', 'phone', 'university', 'faculty', 'job_position_id', 'application_date', 'status_id', 'interview_date', 'notes'])]
class Applicant extends Model
{
    /** @use HasFactory<ApplicantFactory> */
    use HasFactory, SoftDeletes;

    /** @return BelongsTo<JobPosition, $this> */
    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
    }

    /** @return BelongsTo<Status, $this> */
    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'application_date' => 'date',
            'interview_date' => 'date',
            'lock_version' => 'integer',
        ];
    }
}
