@extends('theme::layouts.backend.master')

@section('title')
{{ trans("contact::contact.titles.contact_list") }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-12">
            <h4 class="page-title">{{ trans("contact::contact.titles.contacts") }}</h4>
        </div>
    </div>
</div>
@stop

@section('content')
<x-cmspanel::filament>
    @livewire(\Modules\Contact\Livewire\ContactsTable::class)
</x-cmspanel::filament>
@stop
