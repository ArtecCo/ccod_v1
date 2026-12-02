<?php

namespace App\Filament\Auth;

use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    protected function getMultiFactorChallenge(): MultiFactorChallenge
    {
        return app(ConditionalMultiFactorChallenge::class);
    }

    protected function getPasswordFormComponent(): Component
    {
        $panel = Filament::getCurrentPanel()->getId();

        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/login.form.password.label'))
            ->hint(new HtmlString('<a class="fi-link" href="'.e(route('password-management.forgot', ['panel' => $panel])).'">Forgot password?</a>'))
            ->password()
            ->revealable(Filament::arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required();
    }
}
