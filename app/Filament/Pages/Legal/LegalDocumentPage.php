<?php

namespace App\\Filament\\Pages\\Legal;

use App\\Models\\LegalPage;
use Filament\\Facades\\Filament;
use Filament\\Forms\\Concerns\\InteractsWithForms;
use Filament\\Forms\\Contracts\\HasForms;
use Filament\\Notifications\\Notification;
use Filament\\Pages\\Page;
use Filament\\Schemas\\Components\\Section;
use Filament\\Schemas\\Schema;
use Illuminate\\Support\\Str;
use Kisame76\\FilamentAdvancedRichEditor\\Forms\\Components\\AdvancedRichEditor;

abstract class LegalDocumentPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $legalSlug;
    protected static string $legalTitle;

    protected string $view = 'filament.pages.legal.document';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'developer'
            && auth()->guard('developers')->user()?->is_active === true;
    }

    public function mount(): void
    {
        $page = LegalPage::query()->firstOrCreate(
            ['slug' => static::$legalSlug],
            ['title' => static::$legalTitle, 'content' => ''],
        );

        $this->form->fill(['content' => $page->content]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(static::$legalTitle)
                    ->description('Maintain the official '.Str::lower(static::$legalTitle).' content. Changes are saved for future display locations.')
                    ->schema([
                        AdvancedRichEditor::make('content')
                            ->label('Content')
                            ->inlineLabel(false)
                            ->required()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('legal-pages')
                            ->fileAttachmentsVisibility('public')
                            ->extraAttributes(['class' => 'documentation-rich-editor'])
                            ->preventFileAttachmentPathTampering()
                            ->imageFloat()
                            ->fontSize()
                            ->fontSizeOptions(min: 12, max: 36, step: 2, default: 17)
                            ->previewStylesheets([asset('css/documentation-preview.css')])
                            ->previewWrapperClass('ccod-documentation-preview')
                            ->columnSpanFull()
                            ->minHeight('24rem')
                            ->stickyToolbar()
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'link'],
                                ['h2', 'h3', 'fontSize'],
                                ['alignStart', 'alignCenter', 'alignEnd'],
                                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                                ['table', 'attachFiles'],
                                ['undo', 'redo'],
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $state = $this->form->getState();

        LegalPage::query()->updateOrCreate(
            ['slug' => static::$legalSlug],
            [
                'title' => static::$legalTitle,
                'content' => $state['content'],
                'updated_by' => auth()->guard('developers')->id(),
            ],
        );

        Notification::make()
            ->title(static::$legalTitle.' saved')
            ->success()
            ->send();
    }
}
