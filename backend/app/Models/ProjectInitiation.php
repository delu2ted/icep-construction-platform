<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;



class ProjectInitiation extends Model
{
    use HasFactory, HasUuids;

    public const METHOD_ONLINE = 'online';
    public const METHOD_IN_PERSON = 'in_person';
    public const METHOD_COMPANY_INITIATED = 'company_initiated';

    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_MORE_INFORMATION_REQUIRED = 'more_information_required';
    public const STATUS_APPOINTMENT_PROPOSED = 'appointment_proposed';
    public const STATUS_APPOINTMENT_CONFIRMED = 'appointment_confirmed';
    public const STATUS_CONSULTATION_COMPLETED = 'consultation_completed';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_WITHDRAWN = 'withdrawn';
    public const STATUS_CONVERTED = 'converted';

    protected $fillable = [
        'reference_number',
        'initiation_method',
        'submitted_by',
        'company_id',
        'assigned_to',
        'client_name',
        'client_email',
        'client_phone',
        'project_type',
        'project_description',
        'location',
        'country_code',
        'status',
        'review_notes',
        'converted_project_id',
        'reviewed_at',
        'converted_at',
        'submission_group_id',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function convertedProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'converted_project_id');
    }

    public function submissionGroup(): BelongsTo
    {
        return $this->belongsTo(ProjectInitiationGroup::class, 'submission_group_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    
}
