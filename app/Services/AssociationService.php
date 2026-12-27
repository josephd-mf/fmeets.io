<?php

namespace App\Services;

use App\Models\Association;
use App\Models\Organisation;
use App\Models\OrganisationChannel;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
     * @return array{association_id: int, code: string, expires_at: \Illuminate\Support\Carbon} The association ID, plain-text code, and expiry time.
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
            'association_id' => $association->id,
            'code' => $code,
            'expires_at' => $association->expires_at,
        ];
    }

    /**
     * Redeem an association code and link an external channel.
     *
     * The association is looked up by the code's hash and loaded with a
     * row lock to prevent concurrent redemptions. The code must not have
     * been used or expired. A successful redemption records the channel,
     * its verification time, and the association creator's ID.
     *
     * @param string $code Plain-text association code to validate.
     * @param string $platform External platform name.
     * @param string $external_id External identifier for the channel.
     * @return OrganisationChannel|false The linked channel, or false for an
     *                                   invalid, used, or expired code.
     *
     * @throws \Throwable
     */
    public function redeemAssociation(
        string $code,
        string $platform,
        string $external_id
    ): OrganisationChannel|false {

        try {
            return DB::transaction(function () use (
                $code,
                $platform,
                $external_id
            ) {

                $codeHash = hash('sha256', $code);

                $association = Association::where('code_hash', $codeHash)
                    ->lockForUpdate()
                    ->first();

                if (
                    $association === null ||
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
                $associationChannel->linked_by_external_user_id = $association->created_by;
                $associationChannel->verified_at = now();

                $associationChannel->save();

                return $associationChannel;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (! OrganisationChannel::where('external_id', $external_id)->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'external_id' => 'The external ID is already linked to a channel.',
            ]);
        }
    }

    public function unlinkAssociation(string $externalId): bool
    {
        return DB::transaction(function () use ($externalId): bool {
            $channels = OrganisationChannel::where('external_id', $externalId)
                ->lockForUpdate()
                ->get()
                ->filter(fn (OrganisationChannel $channel): bool => $channel->external_id === $externalId);

            abort_if($channels->count() > 1, 409, 'The external ID is linked to multiple channels.');
            $channel = $channels->first();
            if ($channel === null) {
                return false;
            }

            if (! $channel->delete()) {
                throw new \RuntimeException('The channel could not be unlinked.');
            }

            return true;
        });
    }
}
