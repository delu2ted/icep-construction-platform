<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProjectMembership extends Model
{
    use HasUuids;

    protected $fillable = [
        'project_id',
        'company_id',
        'user_id',
        'company_membership_id',
        'membership_status',
        'invited_by',
        'invited_at',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function companyMembership(): BelongsTo
    {
        return $this->belongsTo(CompanyMembership::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'project_membership_roles',
            'project_membership_id',
            'role_id'
        )
            ->withPivot([
                'project_id',
                'company_id',
            ])
            ->withTimestamps();
    }
}