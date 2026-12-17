<?php

namespace App\Services;

use App\Models\Event;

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
    ];

    /**
     * Create a new event using the supplied attributes.
     *
     * @param array<string, mixed> $data Event attributes to be stored.
     * @return Event The newly created event model.
     */
    public function create(array $data): Event
    {
        return Event::create($data);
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
        $event->update($data);

        return $event;
    }

    /**
     * Delete an event by its ID.
     *
     * @param int $id Event ID.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function delete(int $id): void
    {
        $event = Event::findOrFail($id);
        $event->delete();
    }

    /**
     * Query events with optional field filters, sorting, and pagination.
     *
     * @param array<string, mixed> $filters Exact field/value pairs used to filter events.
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