<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /** A freelancer can only touch their own projects. */
    private function owns(User $user, Project $project): bool
    {
        return $user->id === $project->user_id;
    }

    public function viewAny(User $user): bool
    {
        return $user->role === 'freelancer';
    }

    public function create(User $user): bool
    {
        return $user->role === 'freelancer';
    }

    public function view(User $user, Project $project): bool
    {
        return $this->owns($user, $project);
    }

    public function update(User $user, Project $project): bool
    {
        return $this->owns($user, $project);
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->owns($user, $project);
    }
}
