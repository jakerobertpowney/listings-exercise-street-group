<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSavedSearchRequest;
use App\Http\Resources\SavedSearchResource;
use App\Models\SavedSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SavedSearchController extends Controller
{
    /**
     * List the current user's saved searches, newest first.
     */
    public function index(Request $request): Response
    {
        $savedSearches = $request->user()
            ->savedSearches()
            ->latest()
            ->orderByDesc('id')
            ->get();

        return Inertia::render('SavedSearches/Index', [
            'savedSearches' => SavedSearchResource::collection($savedSearches),
        ]);
    }

    public function store(StoreSavedSearchRequest $request): RedirectResponse
    {
        $request->user()->savedSearches()->create($request->validated());

        return to_route('saved-searches.index');
    }

    public function destroy(Request $request, SavedSearch $savedSearch): RedirectResponse
    {
        // The auth stub sets the user on the request rather than on the auth
        // guard, so the gate is told which user to check explicitly.
        Gate::forUser($request->user())->authorize('delete', $savedSearch);

        $savedSearch->delete();

        return to_route('saved-searches.index');
    }
}
