<?php

namespace App\Filament\Auth;

use Filament\Auth\MultiFactor\App\AppAuthentication;

class BoschAppAuthentication extends AppAuthentication
{
    public function getChallengeFormComponents(\\Illuminate\\Contracts\\Auth\\Authenticatable $user): array
    {
        $components = parent::getChallengeFormComponents($user);

        // The verification instructions are displayed above the challenge form
        // on the login page, so avoid repeating them as the input label.
        if (isset($components[0])) {
            $components[0]->label(null);
        }

        return $components;
    }

    public function getActions(): array
    {
        $actions = parent::getActions();

        foreach ($actions as $action) {
            if ($action->getName() !== 'setUpAppAuthentication') {
                continue;
            }

            // Preserve Filament's native setup action and modal, but render
            // its entry point as a prominent primary button.
            $action
                ->button()
                ->color('primary')
                ->size('md');
        }

        return $actions;
    }
}
