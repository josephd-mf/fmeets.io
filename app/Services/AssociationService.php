
<?php

namespace App\Services;

use App\Models\Association;
use App\Models\Organisation;
use App\Models\OrganisationChannel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AssociationService
{
    /**
     * Create an association invitation for an organisation.
     *
     * Generates a secure one-time code, stores only a SHA-256 hash of the
     * code, and sets the invitation expiry to 30 minutes after creation.
     *
     * @param array<string, mixed> $data Additional association attributes.
     * @param Organisation $organisation Organisation receiving the association.
     * @param User $user User who created the association.
     * @return array{code: string, expires_at: \Illuminate\Support\Carbon} The plain-text code and its expiry time.
     *
     * @throws \Throwable
     */
    public function createAssociation(
        array $data,
        Organisation $organisation,
        User $user
    ): array {

        $code = strtoupper(bin2hex(random_bytes(4)));

        $data['organisation_id'] = $organisation->id;
        $data['created_by'] = $user->id;
        $data['code_hash'] = hash('sha256', $code);
        $data['expires_at'] = now()->addMinutes(30);

        $association = Association::create($data);

        return [
            'code' => $code,
            'expires_at' => $association->expires_at,
        ];
    }

    /**
     * Redeem an association code and link an external channel.
     *
     * The association is reloaded with a row lock to prevent concurrent
     * redemptions. The code must match, must not have been used, and must
     * not be expired. A successful redemption records the channel, its
     * verification time, and the external user who linked it.
     *
     * @param string $code Plain-text association code to validate.
     * @param string $platform External platform name.
     * @param string $external_id External identifier for the channel.
     * @param User $user User redeeming the association.
     * @param Association $association Association record to redeem.
     * @return bool True when the channel was linked successfully, or false for
     *              an invalid, used, or expired code.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \Throwable
     */
    public function redeemAssociation(
        string $code,
        string $platform,
        string $external_id,
        User $user,
        Association $association
    ): bool {

        return DB::transaction(function () use (
            $code,
            $platform,
            $external_id,
            $user,
            $association
        ) {

            $association = Association::where('id', $association->id)
                ->lockForUpdate()
                ->firstOrFail();

            $codeHash = hash('sha256', $code);

            if (
                !hash_equals($association->code_hash, $codeHash) ||
                $association->used_at !== null ||
                $association->expires_at->isPast()
            ) {
                return false;
            }

            $association->used_at = now();
            $association->save();

            $associationChannel = new OrganisationChannel();

            $associationChannel->organisation_id = $association->organisation_id;
            $associationChannel->platform = $platform;
            $associationChannel->external_id = $external_id;
            $associationChannel->linked_by_external_user_id = $user->id;
            $associationChannel->verified_at = now();

            $associationChannel->save();

            return true;
        });
    }
}
