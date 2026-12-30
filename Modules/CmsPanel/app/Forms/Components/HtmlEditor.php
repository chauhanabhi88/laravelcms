<?php

namespace Modules\CmsPanel\Forms\Components;

use Filament\Forms\Components\Field;

/**
 * The Summernote editor of the classic forms.
 *
 * Page, blog and mail bodies hold free HTML and ##placeholders##. Filament's own rich editor
 * drops the tags it does not know, so an unrelated edit would damage them.
 *
 * The page has to load Summernote, as the classic create and edit pages do.
 */
class HtmlEditor extends Field
{
    protected string $view = 'cmspanel::forms.html-editor';
}
