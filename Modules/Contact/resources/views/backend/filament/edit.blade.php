@extends('theme::layouts.backend.master')

@section('title')
{{ trans("contact::contact.titles.edit_contact") }} {{ wordWrapper($contact->name, true) }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-12">
            <h4 class="page-title">{{ trans("contact::contact.titles.edit_contact") }} {{ wordWrapper($contact->name, true) }}</h4>
        </div>
    </div>
</div>
@stop

@section('content')
<div class="card">
    <div class="card-body">
        <x-cmspanel::filament>
            @livewire(\Modules\Contact\Livewire\ContactForm::class, ['recordId' => $contact->id])
        </x-cmspanel::filament>
    </div>
</div>
@stop
