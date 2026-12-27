<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organisation;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $now = CarbonImmutable::now();
        $events = Event::query()
            ->join('organisations', 'organisations.id', '=', 'events.organisation_id')
            ->where('events.event_end', '>=', $now)
            ->where('events.event_start', '<', $now->addWeek())
            ->orderBy('events.event_start')
            ->orderBy('events.id')
            ->get([
                'events.id', 'events.description', 'events.event_start', 'events.event_end',
                'organisations.id as organisation_id', 'organisations.name as organisation_name',
                'organisations.logo_path',
                'organisations.address_1', 'organisations.address_2',
                'organisations.town_city', 'organisations.post_code',
            ])
            ->map(function (Event $event): array {
                return [
                    'id' => $event->id,
                    'organisationId' => $event->organisation_id,
                    'organisation' => $event->organisation_name,
                    'logoUrl' => Organisation::logoUrl($event->logo_path),
                    'description' => $event->description,
                    'start' => CarbonImmutable::parse($event->event_start)->format('D, j M Y H:i'),
                    'end' => CarbonImmutable::parse($event->event_end)->format('D, j M Y H:i'),
                    'address' => collect([$event->address_1, $event->address_2, $event->town_city, $event->post_code])
                        ->filter(fn ($part) => filled($part))->implode(', '),
                ];
            });

        return view('home', [
            'events' => $events,
            'mapsKey' => config('services.google_maps.browser_key'),
            'timezone' => config('app.timezone'),
        ]);
    }

    public function organisations(Request $request): JsonResponse
    {
        $validated = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $organisations = Organisation::query()
            ->where('name', 'like', '%'.$validated['q'].'%')
            ->orderBy('name')
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'name', 'town_city', 'logo_path'])
            ->map(fn (Organisation $organisation) => [
                'id' => $organisation->id,
                'name' => $organisation->name,
                'town_city' => $organisation->town_city,
                'logo_url' => Organisation::logoUrl($organisation->logo_path),
            ]);

        return response()->json($organisations);
    }
}
