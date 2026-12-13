<?php

namespace App\Http\Controllers;

use App\Actions\Systems\CreateSystem;
use App\Enums\IncidentStatus;
use App\Http\Requests\Systems\DestroySystemRequest;
use App\Http\Requests\Systems\StoreSystemRequest;
use App\Http\Requests\Systems\UpdateSystemRequest;
use App\Models\Incident;
use App\Models\System;
use App\Models\User;
use App\Queries\IncidentDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SystemController extends Controller
{
    /**
     * List every system, or only those the user is a member of (`?filter=mine`).
     */
    public function index(Request $request): Response
    {
        $user = $this->user($request);
        $mine = $request->query('filter') === 'mine';
        $isMember = fn ($query) => $query->whereKey($user->getKey());

        return Inertia::render('systems/index', [
            'systems' => System::query()
                ->when($mine, fn ($query) => $query->whereHas('members', $isMember))
                ->withCount('members')
                ->withExists(['members as is_member' => $isMember])
                ->orderBy('name')
                ->get(['id', 'name', 'description']),
            'filter' => $mine ? 'mine' : 'all',
        ]);
    }

    /**
     * Show the form to create a system.
     */
    public function create(): Response
    {
        return Inertia::render('systems/create');
    }

    /**
     * Create a system; its creator becomes its first member.
     */
    public function store(StoreSystemRequest $request, CreateSystem $createSystem): RedirectResponse
    {
        /** @var array{name: string, description?: string|null} $attributes */
        $attributes = $request->validated();

        $system = $createSystem->handle($this->user($request), $attributes);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('System created.')]);

        return to_route('systems.show', $system);
    }

    /**
     * Show a system, its members, its open incident and its incident history.
     */
    public function show(Request $request, System $system, IncidentDetails $incidentDetails): Response
    {
        $openIncident = $system->openIncident()->first();

        return Inertia::render('systems/show', [
            'system' => $system->only(['id', 'name', 'description']),
            'members' => $system->members()->orderBy('name')->get(['users.id', 'users.name', 'users.email'])
                ->map(fn (User $member) => $member->only(['id', 'name', 'email'])),
            'canManage' => Gate::forUser($this->user($request))->allows('update', $system),
            'openIncident' => $openIncident === null ? null : $incidentDetails->get($openIncident),
            'pastIncidents' => $system->incidents()
                ->where('status', IncidentStatus::Resolved)
                ->latest('resolved_at')
                ->latest('id')
                ->get(['id', 'title', 'created_at', 'resolved_at'])
                ->map(fn (Incident $incident) => [
                    'id' => $incident->id,
                    'title' => $incident->title,
                    'created_at' => $incident->created_at?->toIso8601String(),
                    'resolved_at' => $incident->resolved_at?->toIso8601String(),
                ]),
        ]);
    }

    /**
     * Show the form to edit a system.
     */
    public function edit(System $system): Response
    {
        Gate::authorize('update', $system);

        return Inertia::render('systems/edit', [
            'system' => $system->only(['id', 'name', 'description']),
        ]);
    }

    /**
     * Update a system's name and description.
     */
    public function update(UpdateSystemRequest $request, System $system): RedirectResponse
    {
        $system->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('System updated.')]);

        return to_route('systems.show', $system);
    }

    /**
     * Remove a system. Its memberships go with it; nobody is notified.
     */
    public function destroy(DestroySystemRequest $request, System $system): RedirectResponse
    {
        $system->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('System removed.')]);

        return to_route('systems.index');
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
