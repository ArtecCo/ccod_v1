<?php

namespace App\Filament\Auth;

use Filament\Auth\MultiFactor\App\AppAuthentication;
use Illuminate\Contracts\Auth\Authenticatable;

class BoschAppAuthentication extends AppAuthentication
{
    public function getChallengeFormComponents(Authenticatable $user): array
    {
        $components = parent::getChallengeFormComponents($user);

        if (isset($components[0])) {
            $components[0]
                ->aboveContent(
                    \\Filament\\Schemas\\Components\\Text::make(__('filament-panels::auth/multi-factor/app/provider.login_form.code.label'))
                        ->weight('semibold'),
                )
                ->label(null)
                ->columnSpanFull();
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
