<?php

namespace App\Policies;

use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SavedSearchPolicy
{
    /**
     * Only the owner may delete a saved search. Anyone else gets a 404 rather
     * than a 403, so the response does not confirm the record exists.
     */
    public function delete(User $user, SavedSearch $savedSearch): Response
    {
        return $user->id === $savedSearch->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
