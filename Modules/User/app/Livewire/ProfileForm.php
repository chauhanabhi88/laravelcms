<?php

namespace Modules\User\Livewire;

/**
 * The account of the signed-in admin.
 */
class ProfileForm extends UserForm
{
    protected static array $routes = [
        'edit' => 'admin.user.editProfile',
        'update' => 'admin.user.updateProfile',
    ];

    protected function authorizeAccess(): void
    {
        $this->recordId = auth()->id();

        parent::authorizeAccess();
    }
}
