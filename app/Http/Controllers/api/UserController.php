<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function index(Request $request)
    {
        return response()->json($this->userService->query(
            filters: $request->except(['sort_by', 'sort_direction', 'per_page', 'page']),
            sortBy: $request->query('sort_by'),
            sortDirection: $request->query('sort_direction', 'asc'),
            perPage: (int) $request->query('per_page', 15),
            page: (int) $request->query('page', 1)
        ));
    }

    /**
     * Display the specified user.
     *
     * @param int $id User ID.
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id)
    {
        return response()->json($this->userService->show($id));
    }

    public function store(Request $request)
    {
        return response()->json($this->userService->create($request->all()));
    }

    public function update(Request $request, int $id)
    {
        return response()->json($this->userService->update($id, $request->all()));
    }

    public function destroy(int $id)
    {
        $this->userService->delete($id);

        return response()->json(null, 204);
    }
}
