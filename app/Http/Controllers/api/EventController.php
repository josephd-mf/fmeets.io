<?php
namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Services\EventService;
use Illuminate\Http\Request;

class EventController extends Controller
{
    protected EventService $eventService;

    public function __construct(EventService $eventService)
    {
        $this->eventService = $eventService;
    }

    public function index(Request $request)
    {
        return response()->json($this->eventService->query(
            filters: $request->except(['sort_by', 'sort_direction', 'per_page', 'page']),
            sortBy: $request->query('sort_by'),
            sortDirection: $request->query('sort_direction', 'asc'),
            perPage: (int) $request->query('per_page', 15),
            page: (int) $request->query('page', 1)
        ));
    }

    /**
     * Display the specified event.
     *
     * @param int $id Event ID.
     * @return \Illuminate\Http\JsonResponse
     */
    public function show(int $id)
    {
        return response()->json($this->eventService->show($id));
    }
}