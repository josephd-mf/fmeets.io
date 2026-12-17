<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Services\OrganisationService;
use Illuminate\Http\Request;

class OrganisationController extends Controller
{
    protected OrganisationService $organisationService;

    public function __construct(OrganisationService $organisationService)
    {
        $this->organisationService = $organisationService;
    }

    public function index(Request $request)
    {
        return response()->json($this->organisationService->query(
            filters: $request->except(['sort_by', 'sort_direction', 'per_page', 'page']),
            sortBy: $request->query('sort_by'),
            sortDirection: $request->query('sort_direction', 'asc'),
            perPage: (int) $request->query('per_page', 15),
            page: (int) $request->query('page', 1)
        ));
    }

    /**
     * Display the specified organisation.
     *
     * @param int $id Organisation ID.
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id)
    {
        return response()->json($this->organisationService->show($id));
    }

    public function store(Request $request)
    {
        return response()->json($this->organisationService->create($request->all()));
    }

    public function update(Request $request, int $id)
    {
        return response()->json($this->organisationService->update($id, $request->all()));
    }

    public function destroy(int $id)
    {
        $this->organisationService->delete($id);

        return response()->json(null, 204);
    }
}
