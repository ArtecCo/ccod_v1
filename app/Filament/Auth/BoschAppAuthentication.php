<?php

namespace App\Filament\Auth;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Schemas\Components\Text;
use Illuminate\Contracts\Auth\Authenticatable;

class BoschAppAuthentication extends AppAuthentication
{
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        return [
            Text::make('Enter the 6-digit code from your authenticator app.')
                ->color('gray'),
            ...parent::getChallengeFormComponents($user),
        ];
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
