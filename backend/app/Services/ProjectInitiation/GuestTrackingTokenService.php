<?php

namespace App\Services\ProjectInitiation;

use App\Models\ProjectInitiationGroup;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GuestTrackingTokenService
{
    /**
     * Generate a secure tracking token and associate it with a request group.
     *
     * The plaintext token is returned once for secure delivery.
     * Only its SHA-256 hash is stored in the database.
     */
    public function generate(ProjectInitiationGroup $group): string
    {
        $token = bin2hex(random_bytes(32));

        $group->forceFill([
            'tracking_token_hash' => hash('sha256', $token),
            'tracking_token_expires_at' => now()->addDays(30),
            'tracking_token_revoked_at' => null,
        ])->save();

        return $token;
    }

    /**
     * Validate a guest tracking token.
     */
    public function validate(string $token): ?ProjectInitiationGroup
    {
        if (! preg_match('/\A[a-f0-9]{64}\z/i', $token)) {
            return null;
        }

        $tokenHash = hash('sha256', $token);

        $group = ProjectInitiationGroup::query()
            ->where('tracking_token_hash', $tokenHash)
            ->first();

        if (! $group || ! $group->hasValidTrackingAccess()) {
            return null;
        }

        return $group;
    }

    /**
     * Revoke guest tracking access.
     */
    public function revoke(ProjectInitiationGroup $group): void
    {
        $group->forceFill([
            'tracking_token_revoked_at' => now(),
        ])->save();
    }

    /**
     * Renew guest tracking access with a new token.
     */
    public function renew(ProjectInitiationGroup $group): string
    {
        return $this->generate($group);
    }
}