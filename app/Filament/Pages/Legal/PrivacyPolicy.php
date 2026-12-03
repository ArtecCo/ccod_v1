<?php

namespace App\\Filament\\Pages\\Legal;

class PrivacyPolicy extends LegalDocumentPage
{
    protected static string $legalSlug = 'privacy-policy';
    protected static string $legalTitle = 'Privacy Policy';

    protected static ?string $navigationLabel = 'Privacy Policy';
    protected static ?string $title = 'Privacy Policy';
    protected static ?string $slug = 'legal/privacy-policy';
    protected static string|\\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|\\UnitEnum|null $navigationGroup = 'Legal';
    protected static ?int $navigationSort = 20;
}
