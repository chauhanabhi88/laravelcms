<?php

use Illuminate\Testing\TestResponse;
use Modules\Cron\Models\Cron;
use Tests\TestCase;

uses(TestCase::class);

/*
| CronController@update can rewrite the PHP file of the command when the description changes. No
| module is called "CronEditTest", so these tests can never reach the file of a real command.
*/

beforeEach(function () {
    migrateModules('Modules/Cron/database/migrations', 'Modules/Language/database/migrations');
    // These are about the classic pages, which stay available behind the switch.
    config(['cron.use_filament' => false]);
    actingAsModuleAdmin(['admin.cron.index', 'admin.cron.edit']);

    $this->cron = Cron::forceCreate([
        'title' => 'Sample job', 'description' => 'Runs the sample', 'command' => 'cronedittest:sample-job', 'cron_expression' => '* * * * *', 'status' => 1,
    ]);
});

/**
 * What the browser would submit for the edit form: its URL and its fields as rendered.
 *
 * @return array{action: string, fields: array<string, mixed>}
 */
function cronEditForm(TestResponse $response): array
{
    $document = new DOMDocument;
    @$document->loadHTML($response->getContent());
    $xpath = new DOMXPath($document);

    $pairs = [];
    // The parser nests the run history form in this one, so take only the fields this form owns.
    foreach ($xpath->query('//*[self::input or self::textarea][@name][ancestor::form[1]/@id="main_form"]') as $field) {
        if ($field->getAttribute('type') === 'checkbox' && ! $field->hasAttribute('checked')) {
            continue;
        }
        $value = match (true) {
            $field->nodeName === 'textarea' => $field->textContent,
            $field->getAttribute('type') === 'checkbox' && ! $field->hasAttribute('value') => 'on',
            default => $field->getAttribute('value'),
        };
        $pairs[] = urlencode($field->getAttribute('name')).'='.urlencode($value);
    }
    parse_str(implode('&', $pairs), $fields);

    return ['action' => $xpath->evaluate('string(//form[@id="main_form"]/@action)'), 'fields' => $fields];
}

it('saves a cron through the form on its edit page', function () {
    $form = cronEditForm($this->get(route('admin.cron.edit', $this->cron->id))->assertOk());

    expect($form['fields']['_method'])->toBe('PUT')
        ->and($form['fields']['cron'])->toBe([
            'title' => 'Sample job', 'command' => 'cronedittest:sample-job', 'description' => 'Runs the sample', 'cron_expression' => '* * * * *', 'status' => 'on',
        ]);

    $changes = ['title' => 'Nightly job', 'description' => "Matches yesterday's report (Settings > Cron)", 'cron_expression' => '30 2 * * *'];
    $this->post($form['action'], array_replace_recursive($form['fields'], ['cron' => $changes]))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('success', trans('cron::cron.messages.updated_success'))
        ->assertRedirect(route('admin.cron.index'));

    expect($this->cron->fresh()->only(['title', 'description', 'command', 'cron_expression', 'status']))
        ->toEqual($changes + ['command' => 'cronedittest:sample-job', 'status' => 1]);
});

it('reports a cron that no longer exists', function () {
    $this->put(route('admin.cron.update', 999999), ['cron' => ['title' => 'Gone', 'description' => 'Gone', 'command' => 'cronedittest:gone']])
        ->assertSessionHas('error', trans('cron::cron.messages.data_invalid'));
});
