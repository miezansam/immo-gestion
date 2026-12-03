<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Règle commune : un gestionnaire n'accède qu'aux données de son propre portefeuille.
 */
abstract class GestionnaireResourcePolicy
{
    protected function owns(User $user, Model $model): bool
    {
        return (int) $model->getAttribute('gestionnaire_id') === (int) $user->id;
    }

    public function view(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }
}
