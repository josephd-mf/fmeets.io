<?php

namespace App\Http\Controllers\web;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organisation;
use App\Services\AssociationService;
use App\Services\EventService;
use App\Services\OrganisationService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganisationDashboardController extends Controller
{
    public function create(): View
    {
        return view('dashboard.organisation-form', ['organisation' => null]);
    }

    public function store(Request $request, OrganisationService $service): RedirectResponse
    {
        $data = $this->validateOrganisation($request);
        unset($data['logo']);
        $logoPath = $this->storeLogo($request);
        try {
            $organisation = DB::transaction(function () use ($data, $request, $service, $logoPath): Organisation {
                $organisation = $service->create($data);
                $organisation->forceFill(['created_by' => $request->user()->id, 'logo_path' => $logoPath])->save();
                $organisation->users()->attach($request->user()->id);

                return $organisation;
            });
        } catch (\Throwable $exception) {
            $this->discardLogo($logoPath);
            throw $exception;
        }

        return redirect()->route('dashboard.organisations.show', $organisation)->with('status', 'Organisation created.');
    }

    public function show(Request $request, Organisation $organisation): View
    {
        $this->ensureOwner($request, $organisation);

        return view('dashboard.organisation', [
            'organisation' => $organisation,
            'channels' => $organisation->channels()->orderByDesc('created_at')->get(),
            'events' => Event::where('organisation_id', $organisation->id)->orderBy('event_start')->get(),
            'timezone' => config('app.timezone'),
        ]);
    }

    public function edit(Request $request, Organisation $organisation): View
    {
        $this->ensureOwner($request, $organisation);

        return view('dashboard.organisation-form', ['organisation' => $organisation]);
    }

    public function update(Request $request, Organisation $organisation, OrganisationService $service): RedirectResponse
    {
        $this->ensureOwner($request, $organisation);
        $data = $this->validateOrganisation($request);
        unset($data['logo']);
        $logoPath = $this->storeLogo($request);
        try {
            $previousLogo = DB::transaction(function () use ($organisation, $request, $service, $data, $logoPath): ?string {
                $locked = Organisation::whereKey($organisation->id)->lockForUpdate()->firstOrFail();
                $this->ensureOwner($request, $locked);
                $service->update($locked->id, $data);
                if ($logoPath === null) {
                    return null;
                }

                $previousLogo = $locked->logo_path;
                $locked->forceFill(['logo_path' => $logoPath])->save();

                return $previousLogo;
            });
        } catch (\Throwable $exception) {
            $this->discardLogo($logoPath);
            throw $exception;
        }

        $status = $this->discardLogo($previousLogo)
            ? 'Organisation updated.'
            : 'Organisation updated, but the previous logo could not be removed. Contact an administrator.';

        return redirect()->route('dashboard.organisations.show', $organisation)->with('status', $status);
    }

    public function confirmRemoval(Request $request, Organisation $organisation): View
    {
        $this->ensureOwner($request, $organisation);

        return view('dashboard.organisation-remove', ['organisation' => $organisation]);
    }

    public function destroy(Request $request, Organisation $organisation, OrganisationService $service): RedirectResponse
    {
        $this->ensureOwner($request, $organisation);
        $service->delete($organisation->id);

        return redirect()->route('dashboard')->with('status', 'Organisation and its events removed.');
    }

    public function association(Request $request, Organisation $organisation, AssociationService $service): RedirectResponse
    {
        $this->ensureOwner($request, $organisation);
        $association = $service->createAssociation([], $organisation, $request->user());

        return redirect()->route('dashboard.organisations.show', $organisation)->with('association', [
            'code' => $association['code'],
            'expires_at' => $association['expires_at']->format('D, j M Y H:i T'),
        ]);
    }

    public function unlinkChannel(Request $request, Organisation $organisation, int $channel): RedirectResponse
    {
        $this->ensureOwner($request, $organisation);
        $deleted = $organisation->channels()->whereKey($channel)->delete();
        abort_unless($deleted === 1, 404);

        return redirect()->route('dashboard.organisations.show', $organisation)->with('status', 'Channel unlinked.');
    }

    public function event(Request $request, Organisation $organisation, EventService $service): RedirectResponse
    {
        $this->ensureOwner($request, $organisation);
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'event_start' => ['required', 'date_format:Y-m-d\TH:i'],
            'event_end' => ['required', 'date_format:Y-m-d\TH:i', 'after:event_start'],
        ]);
        foreach (['event_start', 'event_end'] as $field) {
            $data[$field] = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $data[$field], config('app.timezone'))
                ->format('Y-m-d H:i:s');
        }
        $service->create($data + ['source' => 'web', 'organisation_id' => $organisation->id]);

        return redirect()->route('dashboard.organisations.show', $organisation)->with('status', 'Event created.');
    }

    private function ensureOwner(Request $request, Organisation $organisation): void
    {
        abort_unless($organisation->created_by !== null && (int) $organisation->created_by === (int) $request->user()->id, 404);
    }

    private function validateOrganisation(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address_1' => ['nullable', 'string', 'max:255'],
            'address_2' => ['nullable', 'string', 'max:255'],
            'town_city' => ['required', 'string', 'max:255'],
            'post_code' => ['required', 'string', 'max:255'],
            'admin_email' => ['nullable', 'email', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096',
                Rule::dimensions()->minWidth(32)->minHeight(32)->maxWidth(2048)->maxHeight(2048)],
        ]);
    }

    private function storeLogo(Request $request): ?string
    {
        if (! $request->hasFile('logo')) {
            return null;
        }

        $path = $request->file('logo')->store('organisation-logos', 'public');
        if ($path === false) {
            throw new \RuntimeException('The organisation logo could not be stored.');
        }

        return $path;
    }

    private function discardLogo(?string $path): bool
    {
        if ($path === null || Storage::disk('public')->delete($path)) {
            return true;
        }

        report(new \RuntimeException('An organisation logo could not be removed from storage.'));

        return false;
    }
}
