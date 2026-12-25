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

    public function recent(Request $request)
    {
        $validated = $request->validate([
            'external_id' => ['required', 'string', 'max:100'],
        ]);

        return response()->json($this->eventService->recentForChannel(
            $validated['external_id']
        ));
    }

    public function clash(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'string', 'date'],
            'exclude_id' => ['sometimes', 'required', 'integer', 'min:1'],
        ]);

        return response()->json($this->eventService->clashingOn(
            $validated['date'],
            isset($validated['exclude_id']) ? (int) $validated['exclude_id'] : null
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

    /**
     * Remove the specified event.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id Event ID.
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy(Request $request, int $id)
    {
        $this->eventService->delete($id, $request->all());
        return response()->json(null, 204);
    }

    /**
     * Store a newly created event.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        return response()->json($this->eventService->create($request->all()));
    }

    /**
     * Update the specified event.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id Event ID.
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, int $id)
    {
        return response()->json($this->eventService->update($id, $request->all()));
    }


}