<?php

namespace App\Services;

use App\Models\User;

class UserService
{
    public const QUERYABLE_FIELDS = [
        'id',
        'name',
        'email',
        'role',
        'email_verified_at',
        'created_at',
    ];

    /**
     * Create a new user using the supplied attributes.
     *
     * @param array<string, mixed> $data User attributes to be stored.
     * @return User The newly created user model.
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * Get a user by their ID.
     *
     * @param int $id User ID.
     * @return User The user model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function show(int $id): User
    {
        return User::findOrFail($id);
    }

    /**
     * Update a user using the supplied attributes.
     *
     * @param int $id User ID.
     * @param array<string, mixed> $data User attributes to update.
     * @return User The updated user model.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function update(int $id, array $data): User
    {
        $user = User::findOrFail($id);
        $user->update($data);

        return $user;
    }

    /**
     * Delete a user by their ID.
     *
     * @param int $id User ID.
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function delete(int $id): void
    {
        $user = User::findOrFail($id);
        $user->delete();
    }

    /**
     * Query users with optional field filters, sorting, and pagination.
     *
     * @param array<string, mixed> $filters Exact field/value pairs used to filter users.
     * @param string|null $sortBy Field used to sort users.
     * @param string $sortDirection Sort direction ('asc' or 'desc').
     * @param int $perPage Number of users per page, from 1 to 100.
     * @param int $page Page of results to return.
     * @return array<string, mixed> Paginated user results including each user's role, without links.
     */
    public function query(
        array $filters = [],
        ?string $sortBy = null,
        string $sortDirection = 'asc',
        int $perPage = 15,
        int $page = 1
    ): array {
        $allowedFields = self::QUERYABLE_FIELDS;
        $query = User::query();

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