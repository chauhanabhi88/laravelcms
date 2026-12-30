<?php

namespace Modules\Attribute\Livewire;

use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Modules\Attribute\Repositories\AttributeOptionRepository;
use Modules\Attribute\Repositories\AttributeRepository;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;

class AttributeForm extends ModuleForm
{
    private const string FOLDER = 'attribute';

    /**
     * Input types an admin defines options for.
     */
    private const array TYPES_WITH_OPTIONS = ['select', 'checkbox', 'multiselect', 'radio'];

    protected static string $routePrefix = 'admin.attribute';

    protected static string $repository = AttributeRepository::class;

    public static function modelLabel(): string
    {
        return trans('attribute::attribute.titles.attribute');
    }

    protected function fields(): array
    {
        $hasOptions = fn (Get $get): bool => in_array($get('input_type'), self::TYPES_WITH_OPTIONS, true);

        return [
            $this->translatable(fn (string $locale): array => [
                TextInput::make('name')
                    ->label(trans('attribute::attribute.labels.name'))
                    ->required()
                    ->maxLength(255),
            ]),
            TextInput::make('code')
                ->label(trans('attribute::attribute.labels.code'))
                ->required()
                ->maxLength(255),
            Select::make('input_type')
                ->label(trans('attribute::attribute.labels.input_type'))
                ->options(static::repository()->getInputTypeOptions())
                ->required()
                ->disabled(! $this->isNew())
                ->live(),
            Select::make('is_required')
                ->label(trans('attribute::attribute.labels.is_required'))
                ->options(static::repository()->getYesNoOptions())
                ->required(),
            StatusToggle::make('custom_value')
                ->label(trans('attribute::attribute.labels.custom'))
                ->live()
                ->visible($hasOptions),
            Repeater::make('options')
                ->label(trans('attribute::attribute.titles.attribute_info'))
                ->hiddenLabel()
                ->schema($this->optionFields())
                ->columns(2)
                ->defaultItems(0)
                ->reorderable(false)
                ->visible($hasOptions)
                ->columnSpanFull(),
        ];
    }

    protected function formData(Model $record): array
    {
        $options = app(AttributeOptionRepository::class)->getByAttributes(['attribute_id' => $record->id]);

        return [
            ...parent::formData($record),
            'options' => $options->map(fn (Model $option): array => [
                ...parent::formData($option),
                'image' => $this->storedImage($option->image, self::FOLDER),
            ])->all(),
        ];
    }

    /**
     * The classic form posts a list of options for a new attribute, and later the changed, the new
     * and the deleted ones apart.
     */
    protected function input(array $data): array
    {
        $options = $this->optionInput(Arr::pull($data, 'options') ?? []);

        if ($this->isNew()) {
            return [...$data, 'option' => $options];
        }

        [$old, $new] = Arr::partition($options, fn (array $option): bool => filled($option['id'] ?? null));

        $stored = app(AttributeOptionRepository::class)->getByAttributes(['attribute_id' => $this->recordId])->modelKeys();
        $deleted = array_diff($stored, array_column($old, 'id'));

        return [
            ...$data,
            'option' => ['old' => $old, 'new' => $new],
            'delete_ids' => $deleted === [] ? null : implode(',', $deleted),
        ];
    }

    protected function errorField(string $key): string
    {
        return Str::replaceMatches('/^option\.(old\.|new\.)?/', 'options.', $key);
    }

    /**
     * @return list<mixed>
     */
    private function optionFields(): array
    {
        return [
            Hidden::make('id'),
            $this->translatable(fn (string $locale): array => [
                TextInput::make('name')
                    ->label(trans('attribute::attribute.titles.name'))
                    ->required()
                    ->maxLength(255),
            ]),
            TextInput::make('custom_option')
                ->label(trans('attribute::attribute.titles.custom_option'))
                ->required()
                ->distinct()
                ->maxLength(255)
                ->visible(fn (Get $get): bool => (bool) $get('../../custom_value')),
            $this->sortOrderField()
                ->label(trans('attribute::attribute.titles.sort_order'))
                ->required(),
            // An option without an image is not stored.
            $this->imageField('image', 'attribute')
                ->label(trans('attribute::attribute.titles.image'))
                ->required(fn (Get $get): bool => blank($get('id'))),
            StatusToggle::make('default')
                ->label(trans('attribute::attribute.titles.default'))
                ->fixIndistinctState(),
        ];
    }

    /**
     * Keyed like the rows of the form, so that an error of the form request finds its row.
     *
     * @param  list<array<string, mixed>>  $options
     * @return array<string, array<string, mixed>>
     */
    private function optionInput(array $options): array
    {
        $rows = array_slice(array_keys($this->data['options'] ?? []), 0, count($options));

        return array_map(function (array $option): array {
            if (is_string($option['image'] ?? null)) {
                unset($option['image']);
            }

            return [
                ...$option,
                'custom_option' => $option['custom_option'] ?? null,
                'default' => config(($option['default'] ?? false) ? 'core.yes' : 'core.no'),
            ];
        }, array_combine($rows, $options));
    }
}
