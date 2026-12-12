<?php

namespace Modules\Communities\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Communities\Http\Requests\StoreCommunityRequest;
use Modules\Communities\Http\Requests\UpdateCommunityRequest;
use Modules\Communities\Models\Community;
use Modules\Communities\Services\CommunityService;

class CommunitiesController extends Controller
{
    public function __construct(
        private readonly CommunityService $communityService
    ) {}

    public function index(): View
    {
        $communities = Community::query()
            ->where('is_active', true)
            ->with('creator')
            ->latest()
            ->paginate(12);

        return view('communities::index', compact('communities'));
    }

    public function create(): View
    {
        return view('communities::create');
    }

    public function store(StoreCommunityRequest $request): RedirectResponse
    {
        $community = $this->communityService->create(
            $request->validated(),
            (int) $request->user()->id
        );

        return redirect()
            ->route('communities.show', $community)
            ->with('success', 'Community created successfully.');
    }

    public function show(Community $community): View
{
    Gate::authorize('view', $community);

    $community->load([
        'creator',
        'memberships.user',
    ]);

    $currentMembership = $community->memberships
        ->firstWhere('user_id', auth()->id());

    $pendingMemberships = $community->memberships
        ->where(
            'status',
            \Modules\Communities\Enums\MembershipStatus::PENDING
        );

    return view('communities::show', compact(
        'community',
        'currentMembership',
        'pendingMemberships'
    ));
}

    public function edit(Community $community): View
    {
        Gate::authorize('update', $community);

        return view('communities::edit', compact('community'));
    }

    public function update(
        UpdateCommunityRequest $request,
        Community $community
    ): RedirectResponse {
        $community->update($request->validated());

        return redirect()
            ->route('communities.show', $community)
            ->with('success', 'Community updated successfully.');
    }

    public function destroy(Community $community): RedirectResponse
    {
        Gate::authorize('delete', $community);

        $community->delete();

        return redirect()
            ->route('communities.index')
            ->with('success', 'Community deleted successfully.');
    }
}
