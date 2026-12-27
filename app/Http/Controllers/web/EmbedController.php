<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organisation;
use Illuminate\View\View;

class EmbedController extends Controller
{
    public function show(Organisation $organisation): View
    {
        return view('embed.organisation', [
            'organisation' => $organisation,
            'events' => Event::where('organisation_id', $organisation->id)
                ->where('event_end', '>=', now())
                ->orderBy('event_start')->orderBy('id')->get(),
            'timezone' => config('app.timezone'),
        ]);
    }
}
