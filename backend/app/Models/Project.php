<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;


class Project extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id',
        'created_by',
        'name',
        'code',
        'description',
        'project_type',
        'client_name',
        'location',
        'country_code',
        'currency',
        'status',
        'start_date',
        'expected_end_date',
        'actual_end_date',
        'archived_at',
        'archived_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'expected_end_date' => 'date',
            'actual_end_date' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMembership::class);
    }

    public function users()
    {
        return $this->belongsToMany(
            User::class,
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

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function sourceInitiation(): HasOne
    {
        return $this->hasOne(
            ProjectInitiation::class,
            'converted_project_id'
        );
    }
}