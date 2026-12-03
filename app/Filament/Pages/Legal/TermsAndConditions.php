<?php

namespace App\\Filament\\Pages\\Legal;

class TermsAndConditions extends LegalDocumentPage
{
    protected static string $legalSlug = 'terms-and-conditions';
    protected static string $legalTitle = 'Terms & Conditions';

    protected static ?string $navigationLabel = 'Terms & Conditions';
    protected static ?string $title = 'Terms & Conditions';
    protected static ?string $slug = 'legal/terms-and-conditions';
    protected static string|\\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';
    protected static string|\\UnitEnum|null $navigationGroup = 'Legal';
    protected static ?int $navigationSort = 30;
}
