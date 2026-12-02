<?php

namespace App\Filament\Auth;

use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\RenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    protected function getMultiFactorChallenge(): MultiFactorChallenge
    {
        return app(ConditionalMultiFactorChallenge::class);
    }

    public function content(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        $panel = Filament::getCurrentPanel()->getId();
        $isVerifyingIdentity = filled($this->userUndertakingMultiFactorAuthentication);

        $message = $isVerifyingIdentity
            ? new HtmlString('<p class="mt-3 text-center text-sm text-gray-500 dark:text-gray-400">Enter the 6-digit code from your authenticator app.</p>')
            : new HtmlString('<div class="mt-3 text-center"><a class="fi-link text-sm" href="'.e(route('password-management.forgot.'.$panel)).'">Forgot password?</a></div>');

        return $schema
            ->components([
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE),
                $this->getFormContentComponent(),
                $message,
                $this->getMultiFactorChallengeFormContentComponent(),
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_AFTER),
            ]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('filament-panels::auth/pages/login.form.password.label'))
            ->password()
            ->revealable(Filament::arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required();
    }
}
