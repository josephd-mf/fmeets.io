<?php

namespace App\Services;

use App\Models\Organisation;
use App\Models\OrganisationChannel;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class OrganisationService
{

    public const QUERYABLE_FIELDS = [
        'id',
        'name',
        'town_city',
        'post_code',
        'created_at',
    ];

/**
 * Create a new organisation using the supplied attributes.
 *
 * @param array<string, mixed> $data Organisation attributes to be stored.
 * @return Organisation The newly created organisation model.
 *
 * @throws \Throwable
 */
    
   public function create(array $data):Organisation { 
        return Organisation::create($data);
   }

   /**
    * Get an organisation by its ID.
    *
    * @param int $id Organisation ID.
    * @return Organisation The organisation model.
    *
    * @throws \Throwable
    */
   public function show(int $id): Organisation {
       return Organisation::findOrFail($id);
   }

   /**
    * Get the channels linked to an organisation.
    *
    * @return Collection<int, OrganisationChannel>
    *
    * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
    */
   public function getChannels(int $id): Collection {
       return Organisation::findOrFail($id)->channels()->get();
   }

   /**
    * Update an organisation using the supplied attributes.
    *
    * @param int $id Organisation ID.
    * @param array<string, mixed> $data Organisation attributes to update.
    * @return Organisation The updated organisation model.
    *
    * @throws \Throwable
    */
   public function update(int $id, array $data): Organisation {
       $organisation = Organisation::findOrFail($id);
       $organisation->update($data);
       return $organisation;
   }

   /**
    * Delete an organisation by its ID.
    *
    * @param int $id Organisation ID.
    *
    * @throws \Throwable
    */
   public function delete(int $id): void {
       $organisation = DB::transaction(function () use ($id): Organisation {
           $organisation = Organisation::whereKey($id)->lockForUpdate()->firstOrFail();
           if (! $organisation->delete()) {
               throw new \RuntimeException('Organisation could not be deleted.');
           }
           return $organisation;
       });
       if ($organisation->logo_path && ! Storage::disk('public')->delete($organisation->logo_path)) {
           throw new \RuntimeException('Organisation deleted, but its logo could not be removed from storage.');
       }
   }
   
    
    /**
     * Query organisations with optional filters, sorting, and pagination.
     *
     * @param array<string, mixed> $filters Field/value pairs used to filter organisations.
     * @param string|null $sortBy Field by which to sort organisations.
     * @param string $sortDirection Sort direction ('asc' or 'desc').
     * @param int $perPage Number of organisations per page.
     * @param int $page Page of results to return.
     * @return array<string, mixed> Paginated organisation results without links.
     *
     * @throws \Throwable
     */
    public function query(
        array $filters = [],
        ?string $sortBy = null,
        string $sortDirection = 'asc',
        int $perPage = 15,
        int $page = 1
    ): array {

        $allowedFields = self::QUERYABLE_FIELDS;

        $query = Organisation::query();

        foreach ($filters as $field => $value) {

            if (
                !in_array($field, $allowedFields, true) ||
                $value === null ||
                $value === ''
            ) {
                continue;
            }

            $query->where($field, $value);
        }

        $sortDirection = strtolower($sortDirection) === 'desc'
            ? 'desc'
            : 'asc';

        $sortBy = $sortBy !== null &&
            in_array($sortBy, $allowedFields, true)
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


