<?php

namespace Modules\Mail\Livewire;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Modules\CmsPanel\Forms\Components\HtmlEditor;
use Modules\CmsPanel\Forms\Components\StatusToggle;
use Modules\CmsPanel\Livewire\ModuleForm;
use Modules\CmsPanel\Support\ClassicResult;
use Modules\Mail\Repositories\MailRepository;

class MailTemplateForm extends ModuleForm
{
    protected static string $routePrefix = 'admin.mail';

    protected static string $repository = MailRepository::class;

    protected static ?string $inputKey = 'mail';

    private bool $opensPreview = false;

    public static function modelLabel(): string
    {
        return trans('mail::mail.titles.mail');
    }

    public function previewAction(): Action
    {
        return Action::make('preview')
            ->label(trans('mail::mail.buttons.save&preview'))
            ->color('gray')
            ->visible(fn (): bool => ! $this->isNew() && static::allows('preview'))
            ->action(function (): void {
                $this->opensPreview = true;
                $this->submit(['snp' => 1]);
            });
    }

    public function extraActions(): array
    {
        return [$this->previewAction];
    }

    protected function fields(): array
    {
        $name = TextInput::make('name')
            ->label(trans('mail::mail.labels.name'))
            ->required()
            ->maxLength(255);

        return [
            // The slug tells the code which template to send, so it does not follow a later rename.
            $this->isNew() ? $this->slugSource($name) : $name,
            TextInput::make('slug')
                ->label(trans('mail::mail.labels.slug'))
                ->required()
                ->maxLength(255),
            TextInput::make('subject')
                ->label(trans('mail::mail.labels.subject'))
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            HtmlEditor::make('body')
                ->label(trans('mail::mail.labels.body'))
                ->required()
                ->columnSpanFull(),
            Section::make(trans('mail::mail.labels.placeholders_title'))
                ->description(trans('mail::mail.labels.placeholders_help'))
                ->schema([
                    Text::make($this->placeholders('mail.template_placeholders.'.$this->getRecord()?->slug) ?: trans('mail::mail.labels.placeholders_none')),
                    Text::make(trans('mail::mail.labels.placeholders_global').': '.$this->placeholders('mail.global_placeholders')),
                ])
                ->hidden($this->isNew())
                ->columnSpanFull(),
            TextInput::make('cc')
                ->label(trans('mail::mail.labels.cc'))
                ->maxLength(255),
            TextInput::make('bcc')
                ->label(trans('mail::mail.labels.bcc'))
                ->maxLength(255),
            StatusToggle::make('status')->label(trans('mail::mail.labels.status')),
        ];
    }

    protected function afterContinue(ClassicResult $result): void
    {
        parent::afterContinue($result);

        if ($this->opensPreview) {
            $this->js('window.open('.json_encode(static::routeUrl('preview', $this->getRecord())).', "_blank")');
        }
    }

    private function placeholders(string $key): string
    {
        return implode(' ', array_map(fn (string $name): string => "##{$name}##", config($key, [])));
    }
}
