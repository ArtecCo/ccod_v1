<?php

namespace App\Filament\Auth;

use Filament\Auth\MultiFactor\MultiFactorChallenge;
use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Text;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class Login extends BaseLogin
{
    protected function getMultiFactorChallenge(): MultiFactorChallenge
    {
        return app(ConditionalMultiFactorChallenge::class);
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return new HtmlString(
                e(__('filament-panels::auth/pages/login.multi_factor.subheading')) .
                ' Enter the 6-digit code from the authenticator app.'
            );
        }

        return parent::getSubheading();
    }

    public function content(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        $panel = Filament::getCurrentPanel()->getId();

        return $schema
            ->components([
                RenderHook::make(PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE),
                $this->getFormContentComponent(),
                Text::make(new HtmlString('<div class="mt-3 text-center"><a class="fi-link text-sm" href="'.e(route('password-management.forgot.'.$panel)).'">Forgot password?</a></div>'))
                    ->visible(fn (): bool => blank($this->userUndertakingMultiFactorAuthentication)),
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
