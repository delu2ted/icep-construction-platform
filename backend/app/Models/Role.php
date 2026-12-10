<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'company_id',
        'project_id',
        'name',
        'slug',
        'description',
        'scope',
        'is_system',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'role_permissions'
        )->withTimestamps();
    }

    public function companyMemberships(): BelongsToMany
    {
        return $this->belongsToMany(
            CompanyMembership::class,
            'company_membership_roles',
            'role_id',
            'company_membership_id'
        )
            ->withPivot('company_id')
            ->withTimestamps();
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function projectMemberships(): BelongsToMany
    {
        return $this->belongsToMany(
            ProjectMembership::class,
            'project_membership_roles',
            'role_id',
            'project_membership_id'
        )
            ->withPivot([
                'project_id',
                'company_id',
            ])
            ->withTimestamps();
    }
}