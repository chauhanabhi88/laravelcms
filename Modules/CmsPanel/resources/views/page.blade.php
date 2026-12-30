{{-- Rendered by BackendController::filamentPage(). Blade keeps $component for itself inside a component. --}}
@extends('theme::layouts.backend.master')

@section('title')
{{ $title }}
@endsection

@section('content-header')
<div class="page-title-header row d-none d-sm-flex">
    <div class="page-header col-sm-12 d-flex pb-4 pt-2">
        <div class="col-sm-12">
            <h4 class="page-title">{{ $title }}</h4>
        </div>
    </div>
</div>
@stop

@section('content')
@foreach ([$screen => $parameters, ...$related] as $class => $classParameters)
    @php($isForm = is_subclass_of($class, \Modules\CmsPanel\Livewire\ModuleForm::class))
    <div @class(['card' => $isForm, 'mb-4'])>
        <div @class(['card-body' => $isForm])>
            <x-cmspanel::filament>
                @livewire($class, $classParameters)
            </x-cmspanel::filament>
        </div>
    </div>
@endforeach
@stop
