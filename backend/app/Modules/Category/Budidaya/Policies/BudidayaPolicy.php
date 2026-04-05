<?php

namespace App\Modules\Category\Budidaya\Policies;

use App\Core\Models\User;
use App\Modules\Category\Budidaya\Models\ProductionCycle;
use Illuminate\Auth\Access\Response;

class BudidayaPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // Filtered by tenant scope in controller
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ProductionCycle $productionCycle): bool
    {
        return $user->tenant_id === $productionCycle->tenant_id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true; // Assuming any user in tenant can create, or add role check
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ProductionCycle $productionCycle): bool
    {
        return $user->tenant_id === $productionCycle->tenant_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProductionCycle $productionCycle): bool
    {
        return $user->tenant_id === $productionCycle->tenant_id;
    }
}
