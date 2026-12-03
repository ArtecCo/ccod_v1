<?php

namespace App\\Filament\\Pages\\Legal;

class Licenses extends LegalDocumentPage
{
    protected static string $legalSlug = 'licenses';
    protected static string $legalTitle = 'Licenses';

    protected static ?string $navigationLabel = 'Licenses';
    protected static ?string $title = 'Licenses';
    protected static ?string $slug = 'legal/licenses';
    protected static string|\\BackedEnum|null $navigationIcon = 'heroicon-o-scale';
    protected static string|\\UnitEnum|null $navigationGroup = 'Legal';
    protected static ?int $navigationSort = 10;
}
