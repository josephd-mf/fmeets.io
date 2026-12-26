<?php

namespace App\Services;

use App\Models\Event;
use App\Models\OrganisationChannel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EventService
{
    public const QUERYABLE_FIELDS = [
        'id',
        'description',
        'event_start',
        'event_end',
        'user_id',
        'post_code',
        'created_at',
        'organisation_id'
    ];

    /**
     * @return Collection<int, Event>
     */
    public function clashingOn(string $date, ?int $excludeId = null): Collection
    {
        $day = CarbonImmutable::parse($date)->toDateString();

        return Event::query()
            ->whereDate('event_start', $day)
            ->when($excludeId !== null, fn ($query) => $query->where('id', '!=', $excludeId))
            ->orderBy('event_start')
            ->orderBy('id')
            ->get();
    }

    /**
     * Create a new event using the supplied attributes.
     *
     * @param array<string, mixed> $data Event attributes to be stored.
     * @return Event The newly created event model.
     */
    public function create(array $data): Event
    {
        $validated = Validator::make($data, [
            'source' => ['required', 'string'],
            'external_id' => ['required_unless:source,web', 'nullable', 'string', 'max:100'],
            'organisation_id' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        if ($validated['source'] === 'web') {
            $user = Auth::user();
            abort_if($user === null, 401, 'Unauthenticated.');
            $data['user_id'] = $user->getAuthIdentifier();
        } else {
            unset($data['user_id']);

            $channel = $this->findActiveChannel($validated['source'], $validated['external_id']);

            if (isset($validated['organisation_id'])
                && (int) $validated['organisation_id'] !== (int) $channel->organisation_id) {
                throw ValidationException::withMessages([
                    'organisation_id' => 'The organisation ID does not match the channel.',
                ]);
            }

            $data['organisation_id'] = $channel->organisation_id;
        }

        unset($data['source'], $data['external_id']);

        return Event::create($data);
    }

    /**
     * @return Collection<int, Event>
     */
    public function recentForChannel(string $externalId): Collection
    {
        $validated = Validator::make([
            'external_id' => $externalId,
        ], [
            'external_id' => ['required', 'string', 'max:100'],
        ])->validate();

        $channel = $this->findActiveChannelByExternalId($validated['external_id']);

        return Event::query()
            ->where('organisation_id', $channel->organisation_id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'description', 'event_start', 'event_end']);
    }

    private function findActiveChannelByExternalId(string $externalId): OrganisationChannel
    {
        $channels = OrganisationChannel::query()
            ->where('external_id', $externalId)
            ->get()
            ->filter(fn (OrganisationChannel $channel): bool => $channel->external_id === $externalId);

        if ($channels->isEmpty()) {
            throw ValidationException::withMessages([
                'external_id' => 'The external ID does not match a registered channel.',
            ]);
        }

        if ($channels->count() > 1) {
            throw ValidationException::withMessages([
                'external_id' => 'The external ID is linked to multiple channels.',
            ]);
        }

        $channel = $channels->first();
        abort_if(! $this->isActiveAndVerified($channel), 401, 'The channel is inactive or unverified.');

        return $channel;
    }

    private function findActiveChannel(string $platform, string $externalId): OrganisationChannel
    {
        $channel = OrganisationChannel::query()
            ->where('platform', $platform)
            ->where('external_id', $externalId)
            ->first();

        if ($channel === null || $channel->platform !== $platform || $channel->external_id !== $externalId) {
            throw ValidationException::withMessages([
                'external_id' => 'The external ID does not match a channel registered for this source.',
            ]);
        }

        abort_if(! $this->isActiveAndVerified($channel), 401, 'The channel is inactive or unverified.');

        return $channel;
    }

    private function isActiveAndVerified(OrganisationChannel $channel): bool
    {
        return $channel->is_active && Validator::make(
            ['verified_at' => $channel->getRawOriginal('verified_at')],
            ['verified_at' => ['required', 'date']]
        )->passes();
    }

    /**
     * Get an event by its ID.
     *
     * @param int $id Event ID.
     * @return Event The event model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function show(int $id): Event
    {
        return Event::findOrFail($id);
    }

    /**
     * Update an event using the supplied attributes.
     *
     * @param int $id Event ID.
     * @param array<string, mixed> $data Event attributes to update.
     * @return Event The updated event model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function update(int $id, array $data): Event
    {
        $event = Event::findOrFail($id);
        $this->checkChannelForEvent($event, $data);

        unset($data['source'], $data['external_id'], $data['organisation_id']);
        $event->update($data);

        return $event;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function checkChannelForEvent(Event $event, array $data): void
    {
        $validated = Validator::make($data, [
            'source' => ['required', 'string', 'max:100'],
            'external_id' => ['required', 'string', 'max:100'],
            'organisation_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ])->validate();

        $channel = $this->findActiveChannel($validated['source'], $validated['external_id']);
        abort_if((int) $event->organisation_id !== (int) $channel->organisation_id, 403, 'The event does not belong to this channel.');

        if (isset($validated['organisation_id'])
            && (int) $validated['organisation_id'] !== (int) $channel->organisation_id) {
            throw ValidationException::withMessages([
                'organisation_id' => 'The organisation ID does not match the channel.',
            ]);
        }
    }

    /**
     * Delete an event by its ID.
     *
     * @param int $id Event ID.
     * @param array<string, mixed> $data Channel details.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function delete(int $id, array $data): void
    {
        $event = Event::findOrFail($id);
        $this->checkChannelForEvent($event, $data);
        $event->delete();
    }

    /**
     * Query events with optional field filters, sorting, and pagination.
     *
     * @param array<string, mixed> $filters Exact event fields, or external_id to resolve a channel's organisation.
     * @param string|null $sortBy Field used to sort events.
     * @param string $sortDirection Sort direction ('asc' or 'desc').
     * @param int $perPage Number of events per page, from 1 to 100.
     * @param int $page Page of results to return.
     * @return array<string, mixed> Paginated event results without links.
     */
    public function query(
        array $filters = [],
        ?string $sortBy = null,
        string $sortDirection = 'asc',
        int $perPage = 15,
        int $page = 1
    ): array {
        if (array_key_exists('external_id', $filters)) {
            $validated = Validator::make($filters, [
                'external_id' => ['required', 'string', 'max:100'],
                'organisation_id' => ['sometimes', 'required', 'integer', 'min:1'],
            ])->validate();

            $channel = $this->findActiveChannelByExternalId($validated['external_id']);

            if (isset($validated['organisation_id'])
                && (int) $validated['organisation_id'] !== (int) $channel->organisation_id) {
                throw ValidationException::withMessages([
                    'organisation_id' => 'The organisation ID does not match the channel.',
                ]);
            }

            $filters['organisation_id'] = $channel->organisation_id;
            unset($filters['external_id']);
        }

        $allowedFields = self::QUERYABLE_FIELDS;
        $query = Event::query();

        foreach ($filters as $field => $value) {
            if (
                !in_array($field, $allowedFields, true)
                || $value === null
                || $value === ''
            ) {
                continue;
            }

            $query->where($field, $value);
        }

        $sortDirection = strtolower($sortDirection) === 'desc'
            ? 'desc'
            : 'asc';

        $sortBy = $sortBy !== null
            && in_array($sortBy, $allowedFields, true)
            ? $sortBy
            : 'id';

        $perPage = max(1, min($perPage, 100));
        $page = max(1, $page);

        $query->orderBy($sortBy, $sortDirection);

        if ($sortBy !== 'id') {
            $query->orderBy('id');
        }

        $results = $query->paginate($perPage, ['*'], 'page', $page)->toArray();

        unset(
            $results['first_page_url'],
            $results['last_page_url'],
            $results['links'],
            $results['next_page_url'],
            $results['path'],
            $results['prev_page_url']
        );

        return $results;
    }
}