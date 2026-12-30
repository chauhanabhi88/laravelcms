<?php

namespace Modules\Language\Livewire;

use Filament\Support\Components\Attributes\Unexposed;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Modules\CmsPanel\Livewire\ModuleScreen;
use Modules\Language\Repositories\TranslationRepository;
use Nwidart\Modules\Facades\Module;

/**
 * The texts in the language files of a module, to edit in place. There is no table behind it.
 */
class TranslationsTable extends ModuleScreen implements HasTable
{
    use InteractsWithTable;

    protected static string $routePrefix = 'admin.translation';

    protected static string $repository = TranslationRepository::class;

    #[Locked]
    public ?string $module = null;

    public static function modelLabel(): string
    {
        return trans('language::language.titles.translation');
    }

    #[Unexposed]
    public function mount(?string $module = null): void
    {
        $this->module = $module;

        $this->authorizeAccess();
    }

    #[Unexposed]
    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    #[Unexposed]
    public function table(Table $table): Table
    {
        return $table
            ->records(fn (array $filters, ?string $search, int $page, int|string $recordsPerPage): LengthAwarePaginator => $this->paginateTexts(
                $this->texts($filters['module']['value'] ?? null, (string) $search),
                $page,
                (int) $recordsPerPage,
            ))
            ->columns([
                TextColumn::make('label')
                    ->label(trans('language::language.labels.label'))
                    ->wrap(),
                ...array_map($this->textInput(...), array_keys(getLanguageOptions())),
            ])
            ->filters([
                SelectFilter::make('module')
                    ->label(trans('language::language.titles.module'))
                    ->options($this->modules())
                    ->default($this->module)
                    ->searchable(),
            ], layout: FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->searchable()
            ->paginationPageOptions([50, 100])
            ->defaultPaginationPageOption(50)
            ->emptyStateHeading(trans('core::core.messages.no_records'));
    }

    #[Unexposed]
    public function render(): View
    {
        return view('cmspanel::livewire.module-table');
    }

    protected function authorizeAccess(): void
    {
        abort_unless(static::allows('index'), 403);
    }

    private function textInput(string $locale): TextInputColumn
    {
        return TextInputColumn::make($locale)
            ->label($locale)
            ->updateStateUsing(function (array $record, ?string $state) use ($locale): ?string {
                $result = $this->runClassic('update', ['locale' => $locale, 'key' => $record['label'], 'value' => $state]);

                if (! $result->successful) {
                    $this->notify($result);

                    return $record[$locale];
                }

                return $state;
            });
    }

    /**
     * @return array<string, string>
     */
    private function modules(): array
    {
        return Arr::except(static::repository()->getModulesName(), ['']);
    }

    /**
     * @return Collection<string, array<string, string|null>> by label, for example "blog::blog_post.titles.title"
     */
    private function texts(?string $alias, string $search): Collection
    {
        $module = array_key_exists((string) $alias, $this->modules()) ? Module::find($alias) : null;
        $locales = array_keys(getLanguageOptions());
        $texts = [];

        if ($module === null) {
            return new Collection;
        }

        foreach ($locales as $locale) {
            foreach (glob($module->getPath()."/resources/lang/{$locale}/*.php") as $file) {
                foreach (Arr::dot(require $file) as $key => $text) {
                    // An empty group is left as an array.
                    if (is_scalar($text)) {
                        $label = "{$alias}::".basename($file, '.php').".{$key}";
                        $texts[$label] ??= ['label' => $label, ...array_fill_keys($locales, null)];
                        $texts[$label][$locale] = (string) $text;
                    }
                }
            }
        }

        return collect($texts)->when($search !== '', fn (Collection $texts): Collection => $texts->filter(
            fn (array $text): bool => Str::contains(implode("\n", $text), $search, ignoreCase: true),
        ));
    }

    /**
     * @param  Collection<string, array<string, string|null>>  $texts
     */
    private function paginateTexts(Collection $texts, int $page, int $perPage): LengthAwarePaginator
    {
        return new LengthAwarePaginator($texts->forPage($page, $perPage), $texts->count(), $perPage, $page);
    }
}
