<?php

namespace App\\Filament\\Auth;

use Filament\\Auth\\MultiFactor\\App\\AppAuthentication;

class BoschAppAuthentication extends AppAuthentication
{
    public function getActions(): array
    {
        $actions = parent::getActions();

        foreach ($actions as $action) {
            if ($action->getName() !== 'setUpAppAuthentication') {
                continue;
            }

            // Keep Filament's native setup action and modal, but render the
            // entry point as a prominent primary button instead of a text link.
            $action
                ->button()
                ->color('primary')
                ->size('md');
        }

        return $actions;
    }
}
