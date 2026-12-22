<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name',
        'legal_name',
        'slug',
        'registration_number',
        'country_code',
        'default_currency',
        'timezone',
        'contact_email',
        'phone',
        'website',
        'status',
        'created_by',
        'accepts_client_project_requests',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_memberships')
            ->withPivot([
                'id',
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

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function projectInitiations(): HasMany
    {
        return $this->hasMany(ProjectInitiation::class);
    }
        
    protected function casts(): array
    {
        return [
            'accepts_client_project_requests' => 'boolean',
        ];
    }
}