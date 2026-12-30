<?php

namespace Modules\Cron\Livewire;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\Cron\Repositories\CronRepository;
use Nwidart\Modules\Facades\Module;

class CronForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.cron';

    protected static string $repository = CronRepository::class;

    protected static ?string $inputKey = 'cron';

    public static function modelLabel(): string
    {
        return trans('cron::cron.titles.cron');
    }

    protected function fields(): array
    {
        return [
            TextInput::make('title')
                ->label(trans('cron::cron.labels.title'))
                ->required()
                ->maxLength(255),
            Select::make('module')
                ->label(trans('cron::cron.labels.module_name'))
                ->options(fn (): array => collect(Module::toCollection()->toArray())->pluck('name', 'alias')->all())
                ->searchable()
                ->required()
                ->visible($this->isNew()),
            // It is the name of the command class, which is written once.
            TextInput::make('command')
                ->label(trans('cron::cron.labels.command'))
                ->required()
                ->maxLength(255)
                ->readOnly(! $this->isNew()),
            Textarea::make('description')
                ->label(trans('cron::cron.labels.description'))
                ->required()
                ->rows(3)
                ->columnSpanFull(),
            TextInput::make('cron_expression')
                ->label(trans('cron::cron.labels.cron_expression'))
                ->maxLength(255),
            StatusToggle::make('status')->label(trans('cron::cron.labels.status')),
        ];
    }

    protected function input(array $data): array
    {
        if (! $this->isNew()) {
            $data['command'] = $this->getRecord()->command;
        }

        return parent::input($data);
    }
}
