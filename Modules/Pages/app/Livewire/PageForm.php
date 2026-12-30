<?php

namespace Modules\Pages\Livewire;

use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;
use Modules\CmsPanel\Forms\Components\HtmlEditor;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Pages\Repositories\PagesRepository;

/**
 * The page editor: the content on the left, publishing and the search engine listing beside it.
 * Only the layout differs from the classic form; the fields and their names are the same, so the
 * classic store and update actions still receive the same input.
 */
class PageForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.page';

    protected static string $repository = PagesRepository::class;

    public static function modelLabel(): string
    {
        return trans('pages::pages.titles.pages');
    }

    /**
     * Opens the saved page on the website, as the list's preview does.
     */
    public function viewPageAction(): Action
    {
        return Action::make('viewPage')
            ->label(trans('pages::pages.labels.view_page'))
            ->icon(Heroicon::ArrowTopRightOnSquare)
            ->color('gray')
            ->visible(fn (): bool => ! $this->isNew())
            ->url(fn (): ?string => $this->isNew() ? null : $this->pageUrl((string) $this->getRecord()?->slug), shouldOpenInNewTab: true);
    }

    public function extraActions(): array
    {
        return [$this->viewPageAction];
    }

    protected function fields(): array
    {
        return [
            Grid::make(['default' => 1, 'lg' => 3])
                ->schema([
                    Group::make([$this->contentSection()])->columnSpan(['lg' => 2]),
                    Group::make([$this->publishingSection(), $this->searchListingSection()])->columnSpan(['lg' => 1]),
                ])
                ->columnSpanFull(),
        ];
    }

    private function contentSection(): Section
    {
        return Section::make(trans('pages::pages.labels.content'))
            ->schema([
                $this->translatable(fn (string $locale): array => [
                    $this->slugSource(TextInput::make('title'), $locale)
                        ->label(trans('pages::pages.labels.title'))
                        ->required()
                        ->maxLength(255),
                    HtmlEditor::make('body')
                        ->label(trans('pages::pages.labels.body'))
                        ->required(),
                ], 'content_languages'),
                TextInput::make('slug')
                    ->label(trans('pages::pages.labels.slug'))
                    ->prefix($this->pageUrl(''))
                    ->helperText(trans('pages::pages.labels.slug_help'))
                    ->required()
                    ->maxLength(255),
            ]);
    }

    private function publishingSection(): Section
    {
        return Section::make(trans('pages::pages.labels.publishing'))
            ->schema([
                StatusToggle::make('status')->label(trans('pages::pages.labels.status')),
            ]);
    }

    private function searchListingSection(): Section
    {
        return Section::make(trans('pages::pages.labels.search_listing'))
            ->description(trans('pages::pages.labels.search_listing_help'))
            ->schema([
                $this->translatable(fn (string $locale): array => [
                    TextInput::make('meta_title')
                        ->label(trans('pages::pages.labels.meta_title'))
                        ->helperText(trans('pages::pages.labels.meta_title_help'))
                        ->required()
                        ->maxLength(255),
                    Textarea::make('meta_description')
                        ->label(trans('pages::pages.labels.meta_description'))
                        ->helperText(trans('pages::pages.labels.meta_description_help'))
                        ->maxLength(255)
                        ->rows(4),
                ], 'listing_languages'),
            ]);
    }

    /**
     * The address of a page on the website, the same way the page list builds it.
     */
    private function pageUrl(string $slug): string
    {
        return url((config('core.translation_front') ? app()->getLocale().'/' : '').$slug).($slug === '' ? '/' : '');
    }
}
