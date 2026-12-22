<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectInitiationGroup extends Model
{
    use HasUuids;

    protected $fillable = [
        'submitted_by',
        'client_name',
        'client_email',
        'client_phone',
        'project_type',
        'project_description',
        'location',
        'country_code',
        'tracking_token_hash',
        'tracking_token_expires_at',
        'tracking_token_revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'tracking_token_expires_at' => 'datetime',
            'tracking_token_revoked_at' => 'datetime',
        ];
    }

    /**
     * User who submitted the original request.
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * Company-specific initiation records belonging to this request.
     */
    public function initiations(): HasMany
    {
        return $this->hasMany(ProjectInitiation::class, 'submission_group_id');
    }

    /**
     * Determine whether guest tracking access is valid.
     */
    public function hasValidTrackingAccess(): bool
    {
        return $this->tracking_token_hash !== null
            && $this->tracking_token_revoked_at === null
            && $this->tracking_token_expires_at !== null
            && $this->tracking_token_expires_at->isFuture();
    }
}