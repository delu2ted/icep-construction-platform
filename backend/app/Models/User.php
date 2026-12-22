<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $fillable = [
        'name',
        'profession',
        'profession_other',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function companyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_memberships')
            ->withPivot([
                'id',
                'membership_status',
                'invited_by',
                'invited_at',
                'joined_at',
            ])
            ->withTimestamps();
    }

    public function activeCompanyMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class)
            ->where('membership_status', 'active');
    }

    public function activeCompanies(): BelongsToMany
    {
        return $this->belongsToMany(
            Company::class,
            'company_memberships'
        )
            ->withPivot([
                'id',
                'membership_status',
                'invited_by',
                'invited_at',
                'joined_at',
            ])
            ->wherePivot('membership_status', 'active')
            ->withTimestamps();
    }

    public function createdProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'created_by');
    }

    public function projectMemberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(
            Project::class,
            'project_memberships'
        )
            ->withPivot([
                'id',
                'company_id',
                'company_membership_id',
                'membership_status',
                'invited_by',
                'invited_at',
                'joined_at',
            ])
            ->withTimestamps();
    }

    public function submittedProjectInitiations(): HasMany
    {
        return $this->hasMany(ProjectInitiation::class, 'submitted_by');
    }

    public function assignedProjectInitiations(): HasMany
    {
        return $this->hasMany(ProjectInitiation::class, 'assigned_to');
    }
    
    public function submittedProjectInitiationGroups(): HasMany
    {
        return $this->hasMany(ProjectInitiationGroup::class, 'submitted_by');
    }

    
}